<?php

namespace App\Services;

use App\Models\HarvestClient;
use App\Models\HarvestClients;
use App\Traits\HarvestAuthTrait;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Str;
use Exception;
use Illuminate\Support\Facades\DB;
use Ramsey\Uuid\Uuid;

class HarvestClientsService
{
    use HarvestAuthTrait;

    protected string $baseUrl = 'https://api.harvestapp.com/v2';

    public function findByUuid($user, string $uuid)
    {
        return HarvestClients::where('company_uuid', $user->company_uuid)
            ->where('uuid', $uuid)
            ->firstOrFail();
    }

    public function listClients(array $data, $user)
    {
        $account = $this->getAccount($data['account_uuid'], $user);
        $token = $this->getHarvestAccessToken($account);

        $filter = [
            'is_active'     => $data['is_active'] ?? null,
            'updated_since' => $data['updated_since'] ?? null,
            'page'          => $data['page'] ?? 1,
            'per_page'      => $data['per_page'] ?? 100,
        ];

        $response = Http::withHeaders([
            'Authorization'   => 'Bearer ' . $token,
            'Harvest-Account-ID' => $account->harvest_account_id,
            'User-Agent'      => config('app.name') . ' (' . config('app.admin_email') . ')',
        ])->get("{$this->baseUrl}/clients", array_filter($filter));

        if ($response->failed()) {
            throw new Exception('Harvest API Error: ' . $response->body());
        }

        return $response->json();
    }

    public function createClient(array $data, $user)
    {
        $account = $this->getAccount($data['account_uuid'], $user);
        $token = $this->getHarvestAccessToken($account);

        $payload = [
            'name'    => $data['name'],
            'address' => $data['address'] ?? null,
            'currency' => $data['currency'] ?? null,
        ];

        return DB::transaction(function () use ($payload, $data, $user, $account, $token) {
            $response = Http::withHeaders([
                'Authorization'   => 'Bearer ' . $token,
                'Harvest-Account-ID' => $account->harvest_account_id,
                'User-Agent'      => config('app.name') . ' (' . config('app.admin_email') . ')',
            ])->post("{$this->baseUrl}/clients", $payload);

            if ($response->failed()) {
                throw new Exception('Failed to create client on Harvest: ' . $response->body());
            }

            $harvestData = $response->json();

            return HarvestClients::create([
                'uuid'              => Uuid::uuid4()->toString(),
                'company_uuid'      => $user->company_uuid,
                'created_by_uuid'   => $user->uuid,
                'account_uuid'      => $data['account_uuid'],
                'harvest_client_id' => $harvestData['id'],
                'name'              => $harvestData['name'],
                'is_active'         => $harvestData['is_active'] ?? true,
                'currency'          => $harvestData['currency'] ?? null,
                'address'           => $harvestData['address'] ?? null,
                'details'           => $harvestData['details'] ?? null,
                'raw_data'          => $harvestData,
            ]);
        });
    }

    public function getClient($user, HarvestClients $localClient)
    {
        $account = $this->getAccount($localClient->account_uuid, $user);
        $token = $this->getHarvestAccessToken($account);

        $response = Http::withHeaders([
            'Authorization'   => 'Bearer ' . $token,
            'Harvest-Account-ID' => $account->harvest_account_id,
            'User-Agent'      => config('app.name') . ' (' . config('app.admin_email') . ')',
        ])->get("{$this->baseUrl}/clients/{$localClient->harvest_client_id}");

        if ($response->failed()) {
            throw new Exception('Failed to fetch client from Harvest: ' . $response->body());
        }

        $harvestData = $response->json();

        $localClient->update([
            'name'      => $harvestData['name'],
            'is_active' => $harvestData['is_active'] ?? true,
            'details'   => $harvestData['details'] ?? null,
            'raw_data'  => $harvestData,
        ]);

        return $localClient;
    }

    public function updateClient(array $data, HarvestClients $localClient, $user)
    {
        $account = $this->getAccount($localClient->account_uuid, $user);
        $token = $this->getHarvestAccessToken($account);

        $payload = array_filter([
            'name'    => $data['name'] ?? $localClient->name,
            'address' => $data['address'] ?? $localClient->address,
            'details' => $data['details'] ?? $localClient->details,
        ]);

        return DB::transaction(function () use ($payload, $data, $localClient, $account, $token) {
            $response = Http::withHeaders([
                'Authorization'   => 'Bearer ' . $token,
                'Harvest-Account-ID' => $account->harvest_account_id,
                'User-Agent'      => config('app.name') . ' (' . config('app.admin_email') . ')',
            ])->patch("{$this->baseUrl}/clients/{$localClient->harvest_client_id}", $payload);

            if ($response->failed()) {
                throw new Exception('Failed to update client: ' . $response->body());
            }

            $harvestData = $response->json();

            $localClient->update([
                'name'      => $harvestData['name'],
                'details'   => $harvestData['details'] ?? null,
                'address'   => $harvestData['address'] ?? null,
                'is_active' => $harvestData['is_active'] ?? true,
                'raw_data'  => $harvestData,
            ]);

            return $localClient->fresh();
        });
    }

    public function deleteClient(HarvestClients $localClient, $user)
    {
        $account = $this->getAccount($localClient->account_uuid, $user);
        $token = $this->getHarvestAccessToken($account);

        return DB::transaction(function () use ($localClient, $account, $token) {

            $response = Http::withHeaders([
                'Authorization'   => 'Bearer ' . $token,
                'Harvest-Account-ID' => $account->harvest_account_id,
                'User-Agent'      => config('app.name') . ' (' . config('app.admin_email') . ')',
            ])->delete("{$this->baseUrl}/clients/{$localClient->harvest_client_id}");

            if ($response->failed() && $response->status() !== 404) {
                throw new Exception('Failed to delete client: ' . $response->body());
            }
            // 2. Delete local record
            $localClient->delete();

            return true;
        });
    }
}
