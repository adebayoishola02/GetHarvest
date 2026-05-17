<?php

namespace App\Services;

use App\Models\HarvestInvoice;
use App\Traits\HarvestAuthTrait;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Str;
use Carbon\Carbon;
use Exception;
use Illuminate\Support\Facades\DB;
use Ramsey\Uuid\Uuid;

class HarvestInvoicesService
{
    use HarvestAuthTrait;

    protected string $baseUrl = 'https://api.harvestapp.com/v2';

    public function findByUuid($user, string $uuid)
    {
        return HarvestInvoice::where('company_uuid', $user->company_uuid)
            ->where('uuid', $uuid)
            ->firstOrFail();
    }

    public function listInvoices(array $data, $user)
    {
        $account = $this->getAccount($data['account_uuid'], $user);
        $token = $this->getHarvestAccessToken($account);

        $filter = array_filter([
            'client_id' => $data['client_id'] ?? null,
            'state'    => $data['status'] ?? null,
            'from'      => $data['from'] ?? null,
            'to'        => $data['to'] ?? null,
            'page'      => $data['page'] ?? 1,
            'per_page'  => $data['per_page'] ?? 100,
        ]);

        $response = Http::withHeaders([
            'Authorization'      => 'Bearer ' . $token,
            'Harvest-Account-ID' => $account->harvest_account_id,
            'User-Agent'         => config('app.name') . ' (' . config('app.admin_email') . ')',
        ])->get("{$this->baseUrl}/invoices", $filter);

        if ($response->failed()) {
            throw new Exception('Failed to fetch invoices: ' . $response->body());
        }

        return $response->json();
    }

    public function createInvoice(array $data, $user)
    {
        $client = $this->getClient($data['client_uuid'], $user);
        $account = $this->getAccount($data['account_uuid'], $user);
        $token = $this->getHarvestAccessToken($account);

        $payload = [
            'client_id'  => $client->harvest_client_id,
            'subject'    => $data['subject'] ?? null,
            'issue_date' => Carbon::parse($data['issue_date'])->format('Y-m-d'),
            'due_date'   => $data['due_date'] ? Carbon::parse($data['due_date'])->format('Y-m-d') : null,
            'notes'      => $data['notes'] ?? null,
        ];

        // Add line items if provided
        if (!empty($data['line_items']) && is_array($data['line_items'])) {
            $payload['line_items'] = $data['line_items'];
        }

        return DB::transaction(function () use ($payload, $data, $user, $account, $token) {

            $response = Http::withHeaders([
                'Authorization'      => 'Bearer ' . $token,
                'Harvest-Account-ID' => $account->harvest_account_id,
                'User-Agent'         => config('app.name') . ' (' . config('app.admin_email') . ')',
            ])->post("{$this->baseUrl}/invoices", $payload);

            if ($response->failed()) {
                throw new Exception('Failed to create invoice: ' . $response->body());
            }

            $harvestData = $response->json();

            return HarvestInvoice::create([
                'uuid'               => Uuid::uuid4()->toString(),
                'company_uuid'       => $user->company_uuid,
                'created_by_uuid'    => $user->uuid,
                'account_uuid'       => $data['account_uuid'],
                'harvest_invoice_id' => $harvestData['id'],
                'harvest_client_id'  => $harvestData['client']['id'],
                'invoice_number'     => $harvestData['invoice_number'] ?? null,
                'subject'            => $harvestData['subject'],
                'status'             => $harvestData['state'] ?? 'draft',
                'issue_date'         => $harvestData['issue_date'],
                'due_date'           => $harvestData['due_date'] ?? null,
                'amount'             => $harvestData['amount'],
                'tax_amount'         => $harvestData['tax_amount'] ?? 0,
                'total_amount'       => $harvestData['amount'],
                'currency'           => $harvestData['currency'],
                'notes'              => $harvestData['notes'] ?? null,
                'raw_data'           => $harvestData,
            ]);
        });
    }

    public function getInvoice($user, HarvestInvoice $localInvoice)
    {
        $account = $this->getAccount($localInvoice->account_uuid, $user);
        $token = $this->getHarvestAccessToken($account);

        $response = Http::withHeaders([
            'Authorization'      => 'Bearer ' . $token,
            'Harvest-Account-ID' => $account->harvest_account_id,
            'User-Agent'         => config('app.name') . ' (' . config('app.admin_email') . ')',
        ])->get("{$this->baseUrl}/invoices/{$localInvoice->harvest_invoice_id}");

        if ($response->failed()) {
            throw new Exception('Failed to fetch invoice: ' . $response->body());
        }

        $harvestData = $response->json();

        $localInvoice->update([
            'status'       => $harvestData['state'],
            'amount'       => $harvestData['amount'],
            'tax_amount'   => $harvestData['tax_amount'] ?? 0,
            'total_amount' => $harvestData['amount'],
            'notes'        => $harvestData['notes'] ?? null,
            'raw_data'     => $harvestData,
        ]);

        return $localInvoice;
    }

    public function updateInvoice(array $data, HarvestInvoice $localInvoice, $user)
    {
        $account = $this->getAccount($localInvoice->account_uuid, $user);
        $token = $this->getHarvestAccessToken($account);

        $payload = array_filter([
            'subject'  => $data['subject'] ?? null,
            'due_date' => $data['due_date'] ? Carbon::parse($data['due_date'])->format('Y-m-d') : null,
            'notes'    => $data['notes'] ?? null,
        ]);

        // Add line items if provided (replaces all line items)
        if (!empty($data['line_items']) && is_array($data['line_items'])) {
            $payload['line_items'] = $data['line_items'];
        }

        return DB::transaction(function () use ($payload, $data, $localInvoice, $account, $token) {

            $response = Http::withHeaders([
                'Authorization'      => 'Bearer ' . $token,
                'Harvest-Account-ID' => $account->harvest_account_id,
                'User-Agent'         => config('app.name') . ' (' . config('app.admin_email') . ')',
            ])->patch("{$this->baseUrl}/invoices/{$localInvoice->harvest_invoice_id}", $payload);

            if ($response->failed()) {
                throw new Exception('Failed to update invoice: ' . $response->body());
            }

            $harvestData = $response->json();

            $localInvoice->update([
                'subject'  => $harvestData['subject'],
                'due_date' => $harvestData['due_date'] ?? null,
                'notes'    => $harvestData['notes'] ?? null,
                'raw_data' => $harvestData,
            ]);

            return $localInvoice->fresh();
        });
    }

    public function deleteInvoice(HarvestInvoice $localInvoice, $user)
    {
        $account = $this->getAccount($localInvoice->account_uuid, $user);
        $token = $this->getHarvestAccessToken($account);

        return DB::transaction(function () use ($localInvoice, $account, $token) {

            $response = Http::withHeaders([
                'Authorization'      => 'Bearer ' . $token,
                'Harvest-Account-ID' => $account->harvest_account_id,
                'User-Agent'         => config('app.name') . ' (' . config('app.admin_email') . ')',
            ])->delete("{$this->baseUrl}/invoices/{$localInvoice->harvest_invoice_id}");

            if ($response->failed() && $response->status() !== 404) {
                throw new Exception('Failed to delete invoice: ' . $response->body());
            }
            // 2. Delete locally
            $localInvoice->delete();

            return true;
        });
    }


    /**
     * Add a new Line Item to an Invoice
     */
    public function addLineItem(HarvestInvoice $invoice, array $lineItemData, $user)
    {
        return $this->updateLineItems($invoice, $user, function ($currentItems) use ($lineItemData) {
            $currentItems[] = [
                'kind'        => $lineItemData['kind'] ?? 'service', // service, product, etc.
                'description' => $lineItemData['description'],
                'quantity'    => $lineItemData['quantity'] ?? 1,
                'unit_price'  => $lineItemData['unit_price'],
                'tax'         => $lineItemData['tax'] ?? null,
                'tax2'        => $lineItemData['tax2'] ?? null,
            ];
            return $currentItems;
        });
    }

    /**
     * Update an existing Line Item
     */
    public function updateLineItem(HarvestInvoice $invoice, int $lineItemId, array $lineItemData, $user)
    {
        return $this->updateLineItems($invoice, $user, function ($currentItems) use ($lineItemId, $lineItemData) {
            foreach ($currentItems as &$item) {
                if (($item['id'] ?? null) == $lineItemId) {
                    $item = array_merge($item, array_filter([
                        'description' => $lineItemData['description'] ?? null,
                        'quantity'    => $lineItemData['quantity'] ?? null,
                        'unit_price'  => $lineItemData['unit_price'] ?? null,
                        'tax'         => $lineItemData['tax'] ?? null,
                    ]));
                    break;
                }
            }
            return $currentItems;
        });
    }

    /**
     * Delete a Line Item from Invoice
     */
    public function deleteLineItem(HarvestInvoice $invoice, int $lineItemId, $user)
    {
        return $this->updateLineItems($invoice, $user, function ($currentItems) use ($lineItemId) {
            return array_filter($currentItems, function ($item) use ($lineItemId) {
                return ($item['id'] ?? null) != $lineItemId;
            });
        });
    }

    /**
     * Core method to update line items (used internally)
     */
    private function updateLineItems(HarvestInvoice $invoice, $user, callable $modifier)
    {
        $account = $this->getAccount($invoice->account_uuid, $user);
        $token = $this->getHarvestAccessToken($account);

        return DB::transaction(function () use ($invoice, $account, $token, $modifier) {

            // Get current invoice with line items
            $currentResponse = Http::withHeaders([
                'Authorization'      => 'Bearer ' . $token,
                'Harvest-Account-ID' => $account->harvest_account_id,
                'User-Agent'         => config('app.name') . ' (' . config('app.admin_email') . ')',
            ])->get("{$this->baseUrl}/invoices/{$invoice->harvest_invoice_id}");

            if ($currentResponse->failed()) {
                throw new Exception('Failed to fetch current invoice: ' . $currentResponse->body());
            }

            $currentData = $currentResponse->json();
            $currentLineItems = $currentData['line_items'] ?? [];

            // Modify line items using the callback
            $updatedLineItems = $modifier($currentLineItems);

            // Prepare payload
            $payload = [
                'line_items' => array_values($updatedLineItems) // re-index array
            ];

            // Update invoice with new line items
            $response = Http::withHeaders([
                'Authorization'      => 'Bearer ' . $token,
                'Harvest-Account-ID' => $account->harvest_account_id,
                'User-Agent'         => config('app.name') . ' (' . config('app.admin_email') . ')',
            ])->patch("{$this->baseUrl}/invoices/{$invoice->harvest_invoice_id}", $payload);

            if ($response->failed()) {
                throw new Exception('Failed to update invoice line items: ' . $response->body());
            }

            $harvestData = $response->json();

            // Sync local invoice
            $invoice->update([
                'amount'       => $harvestData['amount'],
                'tax_amount'   => $harvestData['tax_amount'] ?? 0,
                'raw_data'     => $harvestData,
            ]);

            return $invoice->fresh();
        });
    }
}
