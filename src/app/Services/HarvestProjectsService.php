<?php

namespace App\Services;

use App\Models\HarvestProject;
use App\Traits\HarvestAuthTrait;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Str;
use Exception;
use Illuminate\Support\Facades\DB;
use Ramsey\Uuid\Uuid;

class HarvestProjectsService
{
    use HarvestAuthTrait;

    protected string $baseUrl = 'https://api.harvestapp.com/v2';

    public function findByUuid($user, string $uuid)
    {
        return HarvestProject::where('company_uuid', $user->company_uuid)
            ->where('uuid', $uuid)
            ->firstOrFail();
    }

    public function listProjects(array $data, $user)
    {
        $account = $this->getAccount($data['account_uuid'], $user);
        $token = $this->getHarvestAccessToken($account);

        $filter = [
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
        ])->get("{$this->baseUrl}/projects", array_filter($filter));

        if ($response->failed()) {
            throw new Exception('Failed to fetch projects from Harvest: ' . $response->body());
        }

        return $response->json();
    }

    public function createProject(array $data, $user)
    {
        $account = $this->getAccount($data['account_uuid'], $user);
        $client = $this->getClient($data['client_uuid'], $user);
        $token = $this->getHarvestAccessToken($account);

        $payload = [
            'client_id'               => $client->harvest_client_id,
            'name'                    => $data['name'],
            'code'                    => $data['code'] ?? null,
            'is_billable'             => $data['is_billable'] ?? true,
            'bill_by'                 => $data['bill_by'] ?? 'Project',
            'hourly_rate'             => $data['hourly_rate'] ?? null,
            'budget'                  => $data['budget'] ?? null,
            'budget_by'               => $data['budget_by'] ?? null,
            'notify_when_over_budget' => $data['notify_when_over_budget'] ?? false,
            'notes'                   => $data['notes'] ?? null,
        ];

        return DB::transaction(function () use ($payload, $data, $user, $account, $token) {

            $response = Http::withHeaders([
                'Authorization'      => 'Bearer ' . $token,
                'Harvest-Account-ID' => $account->harvest_account_id,
                'User-Agent'         => config('app.name') . ' (' . config('app.admin_email') . ')',
            ])->post("{$this->baseUrl}/projects", $payload);

            if ($response->failed()) {
                throw new Exception('Failed to create project on Harvest: ' . $response->body());
            }

            $harvestData = $response->json();

            return HarvestProject::create([
                'uuid'                    => Uuid::uuid4()->toString(),
                'company_uuid'            => $user->company_uuid,
                'created_by_uuid'         => $user->uuid,
                'account_uuid'            => $data['account_uuid'],
                'harvest_project_id'      => $harvestData['id'],
                'harvest_client_id'       => $harvestData['client']['id'],
                'name'                    => $harvestData['name'],
                'code'                    => $harvestData['code'] ?? null,
                'is_active'               => $harvestData['is_active'],
                'is_billable'             => $harvestData['is_billable'],
                'bill_by'                 => $harvestData['bill_by'],
                'hourly_rate'             => $harvestData['hourly_rate'] ?? null,
                'budget'                  => $harvestData['budget'] ?? null,
                'budget_by'               => $harvestData['budget_by'] ?? null,
                'notify_when_over_budget' => $harvestData['notify_when_over_budget'] ?? false,
                'notes'                   => $harvestData['notes'] ?? null,
                'raw_data'                => $harvestData,
            ]);
        });
    }

    public function getProject($user, HarvestProject $localProject)
    {
        $account = $this->getAccount($localProject->account_uuid, $user);
        $token = $this->getHarvestAccessToken($account);

        $response = Http::withHeaders([
            'Authorization'      => 'Bearer ' . $token,
            'Harvest-Account-ID' => $account->harvest_account_id,
            'User-Agent'         => config('app.name') . ' (' . config('app.admin_email') . ')',
        ])->get("{$this->baseUrl}/projects/{$localProject->harvest_project_id}");

        if ($response->failed()) {
            throw new Exception('Failed to fetch project from Harvest: ' . $response->body());
        }

        $harvestData = $response->json();

        $localProject->update([
            'name'                    => $harvestData['name'],
            'code'                    => $harvestData['code'] ?? null,
            'is_active'               => $harvestData['is_active'],
            'is_billable'             => $harvestData['is_billable'],
            'bill_by'                 => $harvestData['bill_by'],
            'hourly_rate'             => $harvestData['hourly_rate'] ?? null,
            'budget'                  => $harvestData['budget'] ?? null,
            'budget_by'               => $harvestData['budget_by'] ?? null,
            'notify_when_over_budget' => $harvestData['notify_when_over_budget'] ?? false,
            'notes'                   => $harvestData['notes'] ?? null,
            'raw_data'                => $harvestData,
        ]);

        return $localProject;
    }

    public function updateProject(array $data, HarvestProject $localProject, $user)
    {
        $account = $this->getAccount($localProject->account_uuid, $user);
        $token = $this->getHarvestAccessToken($account);

        $payload = array_filter([
            'name'                    => $data['name'] ?? null,
            'code'                    => $data['code'] ?? null,
            'is_active'               => $data['is_active'] ?? null,
            'is_billable'             => $data['is_billable'] ?? null,
            'bill_by'                 => $data['bill_by'] ?? null,
            'hourly_rate'             => $data['hourly_rate'] ?? null,
            'budget'                  => $data['budget'] ?? null,
            'budget_by'               => $data['budget_by'] ?? null,
            'notify_when_over_budget' => $data['notify_when_over_budget'] ?? null,
            'notes'                   => $data['notes'] ?? null,
        ]);

        return DB::transaction(function () use ($payload, $data, $localProject, $account, $token) {
            $response = Http::withHeaders([
                'Authorization'      => 'Bearer ' . $token,
                'Harvest-Account-ID' => $account->harvest_account_id,
                'User-Agent'         => config('app.name') . ' (' . config('app.admin_email') . ')',
            ])->patch("{$this->baseUrl}/projects/{$localProject->harvest_project_id}", $payload);

            if ($response->failed()) {
                throw new Exception('Failed to update project: ' . $response->body());
            }

            $harvestData = $response->json();

            $localProject->update([
                'name'                    => $harvestData['name'],
                'code'                    => $harvestData['code'] ?? null,
                'is_active'               => $harvestData['is_active'],
                'is_billable'             => $harvestData['is_billable'],
                'bill_by'                 => $harvestData['bill_by'],
                'hourly_rate'             => $harvestData['hourly_rate'] ?? null,
                'budget'                  => $harvestData['budget'] ?? null,
                'budget_by'               => $harvestData['budget_by'] ?? null,
                'notify_when_over_budget' => $harvestData['notify_when_over_budget'] ?? false,
                'notes'                   => $harvestData['notes'] ?? null,
                'raw_data'                => $harvestData,
            ]);

            return $localProject->fresh();
        });
    }

    public function deleteProject(HarvestProject $localProject, $user)
    {
        $account = $this->getAccount($localProject->account_uuid, $user);
        $token = $this->getHarvestAccessToken($account);

        return DB::transaction(function () use ($localProject, $account, $token) {

            $response = Http::withHeaders([
                'Authorization'      => 'Bearer ' . $token,
                'Harvest-Account-ID' => $account->harvest_account_id,
                'User-Agent'         => config('app.name') . ' (' . config('app.admin_email') . ')',
            ])->delete("{$this->baseUrl}/projects/{$localProject->harvest_project_id}");

            if ($response->failed() && $response->status() !== 404) {
                throw new Exception('Failed to delete project: ' . $response->body());
            }

            // 2. Delete locally
            $localProject->delete();

            return true;
        });
    }
}
