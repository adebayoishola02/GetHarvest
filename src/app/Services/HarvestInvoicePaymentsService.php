<?php

namespace App\Services;

use App\Models\HarvestInvoicePayment;
use App\Traits\HarvestAuthTrait;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Str;
use Carbon\Carbon;
use Exception;
use Illuminate\Support\Facades\DB;
use Ramsey\Uuid\Uuid;

class HarvestInvoicePaymentsService
{
    use HarvestAuthTrait;

    protected string $baseUrl = 'https://api.harvestapp.com/v2';

    public function findByUuid($user, string $uuid)
    {
        return HarvestInvoicePayment::where('company_uuid', $user->company_uuid)
            ->where('uuid', $uuid)
            ->firstOrFail();
    }

    public function listPayments(array $data, $user)
    {

        $account = $this->getAccount($data['account_uuid'], $user);
        $token = $this->getHarvestAccessToken($account);
        $invoice = $this->getInvoice($data['invoice_uuid'], $user);

        $filter = [
            'page'       => $data['page'] ?? 1,
            'per_page'   => $data['per_page'] ?? 100,
        ];

        $response = Http::withHeaders([
            'Authorization'      => 'Bearer ' . $token,
            'Harvest-Account-ID' => $account->harvest_account_id,
            'User-Agent'         => config('app.name') . ' (' . config('app.admin_email') . ')',
        ])->get("{$this->baseUrl}/invoices/{$invoice->harvest_invoice_id}/payments", array_filter($filter));

        if ($response->failed()) {
            throw new Exception('Failed to fetch payments: ' . $response->body());
        }

        return $response->json();
    }

    public function createPayment(array $data, $user)
    {
        $account = $this->getAccount($data['account_uuid'], $user);
        $token = $this->getHarvestAccessToken($account);
        $invoice = $this->getInvoice($data['invoice_uuid'], $user);

        $payload = [
            'amount'     => $data['amount'],
            'paid_at'    => Carbon::parse($data['paid_at'])->format('Y-m-d'),
            'notes'      => $data['notes'] ?? null,
        ];

        return DB::transaction(function () use ($payload, $data, $user, $account, $invoice, $token) {

            $response = Http::withHeaders([
                'Authorization'      => 'Bearer ' . $token,
                'Harvest-Account-ID' => $account->harvest_account_id,
                'User-Agent'         => config('app.name') . ' (' . config('app.admin_email') . ')',
            ])->post("{$this->baseUrl}/invoices/{$invoice->harvest_invoice_id}/payments", $payload);

            if ($response->failed()) {
                throw new Exception('Failed to record payment on Harvest: ' . $response->body());
            }

            $harvestData = $response->json();

            // Handle payment_gateway - store only the name
            $paymentGateway = 'manual'; // default fallback

            if (isset($harvestData['payment_gateway']) && is_array($harvestData['payment_gateway'])) {
                $paymentGateway = $harvestData['payment_gateway']['name'] ?? 'manual';
            } elseif (is_string($harvestData['payment_gateway'] ?? null)) {
                $paymentGateway = $harvestData['payment_gateway'];
            }

            return HarvestInvoicePayment::create([
                'uuid'                => Uuid::uuid4()->toString(),
                'company_uuid'        => $user->company_uuid,
                'created_by_uuid'     => $user->uuid,
                'account_uuid'        => $data['account_uuid'],
                'harvest_payment_id'  => $harvestData['id'],
                'harvest_invoice_id'  => $invoice->harvest_invoice_id,
                'harvest_client_id'   => $harvestData['client_id'] ?? $invoice->harvest_client_id ?? null,
                'amount'              => $harvestData['amount'],
                'paid_at'             => $harvestData['paid_at'] ?? $harvestData['paid_date'] ?? null,
                'payment_gateway'     => $paymentGateway,
                'notes'               => $harvestData['notes'] ?? null,
                'raw_data'            => $harvestData,
            ]);
        });
    }

    /**
     * Delete Invoice Payment from Harvest and locally (with Transaction)
     */
    public function deletePayment(HarvestInvoicePayment $localPayment, $user)
    {
        $account = $this->getAccount($localPayment->account_uuid, $user);
        $token = $this->getHarvestAccessToken($account);

        return DB::transaction(function () use ($localPayment, $account, $token) {

            // 1. Delete from Harvest - Correct Endpoint
            $response = Http::withHeaders([
                'Authorization'      => 'Bearer ' . $token,
                'Harvest-Account-ID' => $account->harvest_account_id,
                'User-Agent'         => config('app.name') . ' (' . config('app.admin_email') . ')',
            ])->delete("{$this->baseUrl}/invoices/{$localPayment->harvest_invoice_id}/payments/{$localPayment->harvest_payment_id}");

            // Allow 404 (already deleted) but throw other errors
            if ($response->failed() && $response->status() !== 404) {
                throw new Exception('Failed to delete payment on Harvest: ' . $response->body());
            }

            // 2. Delete locally
            $localPayment->delete();

            return true;
        });
    }
}
