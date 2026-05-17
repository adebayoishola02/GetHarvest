<?php

namespace App\Services;

use App\Models\HarvestClientContact;
use App\Models\HarvestClientContacts;
use App\Traits\HarvestAuthTrait;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Str;
use Exception;
use Illuminate\Support\Facades\DB;
use Ramsey\Uuid\Uuid;

class HarvestClientContactsService
{
    use HarvestAuthTrait;

    protected string $baseUrl = 'https://api.harvestapp.com/v2';

    /**
     * Find local contact by UUID
     */
    public function findByUuid($user, string $uuid)
    {
        return HarvestClientContacts::where('company_uuid', $user->company_uuid)
            ->where('uuid', $uuid)
            ->firstOrFail();
    }

    /**
     * List Contacts from Harvest
     */
    public function listContacts(array $data, $user)
    {
        $account = $this->getAccount($data['account_uuid'], $user);
        $token = $this->getHarvestAccessToken($account);

        $filters = [
            'client_id'     => $data['client_id'] ?? null,
            'is_active'     => $data['is_active'] ?? null,
            'updated_since' => $data['updated_since'] ?? null,
            'page'          => $data['page'] ?? 1,
            'per_page'      => $data['per_page'] ?? 100,
        ];

        $response = Http::withHeaders([
            'Authorization'      => 'Bearer ' . $token,
            'Harvest-Account-ID' => $account->harvest_account_id,
            'User-Agent'         => config('app.name') . ' (' . config('app.admin_email') . ')',
        ])->get("{$this->baseUrl}/contacts", array_filter($filters));

        if ($response->failed()) {
            throw new Exception('Failed to fetch contacts from Harvest: ' . $response->body());
        }

        return $response->json();
    }

    /**
     * Create a new Contact on Harvest and locally
     */
    public function createContact(array $data, $user)
    {
        $account = $this->getAccount($data['account_uuid'], $user);
        $client = $this->getClient($data['client_uuid'], $user);
        $token = $this->getHarvestAccessToken($account);

        $payload = [
            'client_id'  => $client->harvest_client_id,
            'first_name' => $data['first_name'],
            'last_name'  => $data['last_name'] ?? null,
            'email'      => $data['email'] ?? null,
            'phone_office' => $data['phone_office'] ?? null,
            'phone_mobile' => $data['phone_mobile'] ?? null,
            'title'      => $data['title'] ?? null,
        ];

        return DB::transaction(function () use ($payload, $data, $user, $account, $client, $token) {
            $response = Http::withHeaders([
                'Authorization'      => 'Bearer ' . $token,
                'Harvest-Account-ID' => $account->harvest_account_id,
                'User-Agent'         => config('app.name') . ' (' . config('app.admin_email') . ')',
            ])->post("{$this->baseUrl}/contacts", $payload);

            if ($response->failed()) {
                throw new Exception('Failed to create contact on Harvest: ' . $response->body());
            }

            $harvestData = $response->json();

            return HarvestClientContacts::create([
                'uuid'               => Uuid::uuid4()->toString(),
                'company_uuid'       => $user->company_uuid,
                'created_by_uuid'    => $user->uuid,
                'account_uuid'       => $data['account_uuid'],
                'client_uuid'        => $data['client_uuid'],
                'harvest_client_id'  => $client->harvest_client_id,
                'harvest_contact_id' => $harvestData['id'],
                'first_name'         => $harvestData['first_name'],
                'last_name'          => $harvestData['last_name'] ?? null,
                'email'              => $harvestData['email'] ?? null,
                'phone_office'       => $harvestData['phone_office'] ?? null,
                'phone_mobile'       => $harvestData['phone_mobile'] ?? null,
                'title'              => $harvestData['title'] ?? null,
                'is_active'          => $harvestData['is_active'] ?? true,
                'raw_data'           => $harvestData,
            ]);
        });
    }

    /**
     * Get single contact and sync from Harvest
     */
    public function getContact($user, HarvestClientContacts $localContact)
    {
        $account = $this->getAccount($localContact->account_uuid, $user);
        $token = $this->getHarvestAccessToken($account);

        $response = Http::withHeaders([
            'Authorization'      => 'Bearer ' . $token,
            'Harvest-Account-ID' => $account->harvest_account_id,
            'User-Agent'         => config('app.name') . ' (' . config('app.admin_email') . ')',
        ])->get("{$this->baseUrl}/contacts/{$localContact->harvest_contact_id}");

        if ($response->failed()) {
            throw new Exception('Failed to fetch contact from Harvest: ' . $response->body());
        }

        $harvestData = $response->json();

        // Sync local record
        $localContact->update([
            'first_name'   => $harvestData['first_name'],
            'last_name'    => $harvestData['last_name'] ?? null,
            'email'        => $harvestData['email'] ?? null,
            'phone_office' => $harvestData['phone_office'] ?? null,
            'phone_mobile' => $harvestData['phone_mobile'] ?? null,
            'title'        => $harvestData['title'] ?? null,
            'is_active'    => $harvestData['is_active'] ?? true,
            'raw_data'     => $harvestData,
        ]);

        return $localContact;
    }

    /**
     * Update Contact
     */
    public function updateContact(array $data, HarvestClientContacts $localContact, $user)
    {
        $account = $this->getAccount($localContact->account_uuid, $user);
        $token = $this->getHarvestAccessToken($account);

        $payload = [
            'first_name' => $data['first_name'] ?? $localContact->first_name,
            'last_name'  => $data['last_name'] ?? $localContact->last_name,
            'email'      => $data['email'] ?? $localContact->email,
            'title'      => $data['title'] ?? $localContact->title,
        ];

        if (isset($data['phone_office'])) {
            $payload['phone_office'] = $data['phone_office'];
        }
        if (isset($data['phone_mobile'])) {
            $payload['phone_mobile'] = $data['phone_mobile'];
        }

        return DB::transaction(function () use ($payload, $data, $localContact, $account, $token) {

            $response = Http::withHeaders([
                'Authorization'      => 'Bearer ' . $token,
                'Harvest-Account-ID' => $account->harvest_account_id,
                'User-Agent'         => config('app.name') . ' (' . config('app.admin_email') . ')',
            ])->patch("{$this->baseUrl}/contacts/{$localContact->harvest_contact_id}", $payload);

            if ($response->failed()) {
                throw new Exception('Failed to update contact: ' . $response->body());
            }

            $harvestData = $response->json();

            $localContact->update([
                'first_name'   => $harvestData['first_name'],
                'last_name'    => $harvestData['last_name'] ?? null,
                'email'        => $harvestData['email'] ?? null,
                'phone_office' => $harvestData['phone_office'] ?? null,
                'phone_mobile' => $harvestData['phone_mobile'] ?? null,
                'title'        => $harvestData['title'] ?? null,
                'is_active'    => $harvestData['is_active'] ?? true,
                'raw_data'     => $harvestData,
            ]);

            return $localContact->fresh(); // Return fresh model
        });
    }

    /**
     * Delete Contact
     */
    public function deleteContact(HarvestClientContacts $localContact, $user)
    {
        $account = $this->getAccount($localContact->account_uuid, $user);
        $token = $this->getHarvestAccessToken($account);

        return DB::transaction(function () use ($localContact, $account, $token) {
            $response = Http::withHeaders([
                'Authorization'      => 'Bearer ' . $token,
                'Harvest-Account-ID' => $account->harvest_account_id,
                'User-Agent'         => config('app.name') . ' (' . config('app.admin_email') . ')',
            ])->delete("{$this->baseUrl}/contacts/{$localContact->harvest_contact_id}");

            if ($response->failed() && $response->status() !== 404) {
                throw new Exception('Failed to delete contact: ' . $response->body());
            }

            // 2. Delete local record if Harvest deletion was successful (or already gone)
            $localContact->delete();

            return true; // or return $localContact if needed
        });
    }
}
