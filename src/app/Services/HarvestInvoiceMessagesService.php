<?php

namespace App\Services;

use App\Models\HarvestInvoice;
use App\Models\HarvestInvoiceMessage;
use App\Traits\HarvestAuthTrait;
use Illuminate\Support\Facades\Http;
use Exception;
use Illuminate\Support\Facades\DB;

class HarvestInvoiceMessagesService
{
    use HarvestAuthTrait;

    protected string $baseUrl = 'https://api.harvestapp.com/v2';

    public function findByUuid($user, string $uuid)
    {
        return HarvestInvoiceMessage::where('company_uuid', $user->company_uuid)
            ->where('uuid', $uuid)
            ->firstOrFail();
    }

    /**
     * Get all messages for an invoice
     */
    public function listMessages(array $data, $user)
    {
        $invoice = $this->getInvoice($data['invoice_uuid'], $user);
        $account = $this->getAccount($data['account_uuid'], $user);
        $token = $this->getHarvestAccessToken($account);

        $response = Http::withHeaders([
            'Authorization'      => 'Bearer ' . $token,
            'Harvest-Account-ID' => $account->harvest_account_id,
            'User-Agent'         => config('app.name') . ' (' . config('app.admin_email') . ')',
        ])->get("{$this->baseUrl}/invoices/{$invoice->harvest_invoice_id}/messages");

        if ($response->failed()) {
            throw new Exception('Failed to fetch invoice messages: ' . $response->body());
        }

        return $response->json();
    }

    /**
     * Mark Draft Invoice as Sent
     */
    public function markAsSent(HarvestInvoice $invoice, $user, array $recipients = [])
    {
        return $this->changeInvoiceStatus($invoice, $user, 'send', $recipients);
    }

    /**
     * Mark Open Invoice as Closed (Paid / Written Off)
     */
    public function closeInvoice(HarvestInvoice $invoice, $user)
    {
        return $this->changeInvoiceStatus($invoice, $user, 'close');
    }

    /**
     * Re-open a Closed Invoice
     */
    public function reopenInvoice(HarvestInvoice $invoice, $user)
    {
        return $this->changeInvoiceStatus($invoice, $user, 'reopen');
    }

    /**
     * Mark Open Invoice as Draft
     */
    public function markAsDraft(HarvestInvoice $invoice, $user)
    {
        return $this->changeInvoiceStatus($invoice, $user, 'draft');
    }

    /**
     * Private helper for status changes
     */
    private function changeInvoiceStatus(HarvestInvoice $invoice, $user, string $action, array $recipients = [])
    {
        $account = $this->getAccount($invoice->account_uuid, $user);
        $token = $this->getHarvestAccessToken($account);

        return DB::transaction(function () use ($invoice, $account, $token, $action, $recipients) {

            $eventType = match ($action) {
                'send'   => 'send',
                'close'  => 'close',
                'reopen' => 're-open',      // Harvest uses "re-open" (with hyphen)
                'draft'  => 'draft',
                default  => throw new Exception("Invalid invoice action: {$action}"),
            };

            $payload = [
                'event_type' => $eventType,
            ];

            // Handle recipients (only for 'send')
            if ($action === 'send') {
                if (!empty($recipients)) {
                    $payload['recipients'] = $recipients;
                }
                // else {
                //     // Fallback to client's email if no recipients provided
                //     if ($invoice->client_email) {
                //         $payload['recipients'] = [
                //             ['email' => $invoice->client_email]
                //         ];
                //     } else {
                //         throw new Exception('No recipient email provided for sending invoice.');
                //     }
                // }
            }

            $response = Http::withHeaders([
                'Authorization'      => 'Bearer ' . $token,
                'Harvest-Account-ID' => $account->harvest_account_id,
                'User-Agent'         => config('app.name') . ' (' . config('app.admin_email') . ')',
            ])->post("{$this->baseUrl}/invoices/{$invoice->harvest_invoice_id}/messages", $payload);

            if ($response->failed()) {
                throw new Exception("Failed to {$action} invoice: " . $response->body());
            }

            $harvestData = $response->json();

            // Update local record
            $invoice->update([
                'status'   => $harvestData['invoice']['state'] ?? $invoice->status, // Harvest uses 'state'
                'raw_data' => $harvestData,
            ]);

            return $invoice->fresh();
        });
    }
}
