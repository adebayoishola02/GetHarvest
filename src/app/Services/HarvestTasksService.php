<?php

namespace App\Services;

use App\Models\HarvestTask;
use App\Models\HarvestTasks;
use App\Traits\HarvestAuthTrait;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Str;
use Exception;
use Illuminate\Support\Facades\DB;
use Ramsey\Uuid\Uuid;

class HarvestTasksService
{
    use HarvestAuthTrait;

    protected string $baseUrl = 'https://api.harvestapp.com/v2';

    public function findByUuid($user, string $uuid)
    {
        return HarvestTasks::where('company_uuid', $user->company_uuid)
            ->where('uuid', $uuid)
            ->firstOrFail();
    }

    public function listTasks(array $data, $user)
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
            'Authorization'      => 'Bearer ' . $token,
            'Harvest-Account-ID' => $account->harvest_account_id,
            'User-Agent'         => config('app.name') . ' (' . config('app.admin_email') . ')',
        ])->get("{$this->baseUrl}/tasks", array_filter($filter));

        if ($response->failed()) {
            throw new Exception('Failed to fetch tasks from Harvest: ' . $response->body());
        }

        return $response->json();
    }

    public function createTask(array $data, $user)
    {
        $account = $this->getAccount($data['account_uuid'], $user);
        $token = $this->getHarvestAccessToken($account);

        $payload = [
            'name'                => $data['name'],
            'billable_by_default' => $data['billable_by_default'] ?? true,
            'default_hourly_rate' => $data['default_hourly_rate'] ?? null,
            'is_default'          => $data['is_default'] ?? false,
        ];

        return DB::transaction(function () use ($payload, $data, $user, $account, $token) {
            $response = Http::withHeaders([
                'Authorization'      => 'Bearer ' . $token,
                'Harvest-Account-ID' => $account->harvest_account_id,
                'User-Agent'         => config('app.name') . ' (' . config('app.admin_email') . ')',
            ])->post("{$this->baseUrl}/tasks", $payload);

            if ($response->failed()) {
                throw new Exception('Failed to create task on Harvest: ' . $response->body());
            }

            $harvestData = $response->json();

            return HarvestTasks::create([
                'uuid'                => Uuid::uuid4()->toString(),
                'company_uuid'        => $user->company_uuid,
                'created_by_uuid'     => $user->uuid,
                'account_uuid'        => $data['account_uuid'],
                'harvest_task_id'     => $harvestData['id'],
                'name'                => $harvestData['name'],
                'billable_by_default' => $harvestData['billable_by_default'],
                'default_hourly_rate' => $harvestData['default_hourly_rate'] ?? null,
                'is_default'          => $harvestData['is_default'] ?? false,
                'is_active'           => $harvestData['is_active'] ?? true,
                'raw_data'            => $harvestData,
            ]);
        });
    }

    public function getTask($user, HarvestTasks $localTask)
    {
        $account = $this->getAccount($localTask->account_uuid, $user);
        $token = $this->getHarvestAccessToken($account);

        $response = Http::withHeaders([
            'Authorization'      => 'Bearer ' . $token,
            'Harvest-Account-ID' => $account->harvest_account_id,
            'User-Agent'         => config('app.name') . ' (' . config('app.admin_email') . ')',
        ])->get("{$this->baseUrl}/tasks/{$localTask->harvest_task_id}");

        if ($response->failed()) {
            throw new Exception('Failed to fetch task from Harvest: ' . $response->body());
        }

        $harvestData = $response->json();

        $localTask->update([
            'name'                => $harvestData['name'],
            'billable_by_default' => $harvestData['billable_by_default'],
            'default_hourly_rate' => $harvestData['default_hourly_rate'] ?? null,
            'is_default'          => $harvestData['is_default'] ?? false,
            'is_active'           => $harvestData['is_active'],
            'raw_data'            => $harvestData,
        ]);

        return $localTask;
    }

    public function updateTask(array $data, HarvestTasks $localTask, $user)
    {
        $account = $this->getAccount($localTask->account_uuid, $user);
        $token = $this->getHarvestAccessToken($account);

        $payload = [
            'name'                => $data['name'] ?? $localTask->name,
            'billable_by_default' => $data['billable_by_default'] ?? $localTask->billable_by_default,
            'default_hourly_rate' => $data['default_hourly_rate'] ?? $localTask->default_hourly_rate,
            'is_default'          => $data['is_default'] ?? $localTask->is_default,
            'is_active'           => $data['is_active'] ?? $localTask->is_active,
        ];

        return DB::transaction(function () use ($payload, $localTask, $account, $token) {
            $response = Http::withHeaders([
                'Authorization'      => 'Bearer ' . $token,
                'Harvest-Account-ID' => $account->harvest_account_id,
                'User-Agent'         => config('app.name') . ' (' . config('app.admin_email') . ')',
            ])->patch("{$this->baseUrl}/tasks/{$localTask->harvest_task_id}", $payload);

            if ($response->failed()) {
                throw new Exception('Failed to update task: ' . $response->body());
            }

            $harvestData = $response->json();

            $localTask->update([
                'name'                => $harvestData['name'],
                'billable_by_default' => $harvestData['billable_by_default'],
                'default_hourly_rate' => $harvestData['default_hourly_rate'] ?? null,
                'is_default'          => $harvestData['is_default'] ?? false,
                'is_active'           => $harvestData['is_active'],
                'raw_data'            => $harvestData,
            ]);

            return $localTask->fresh();
        });
    }

    public function deleteTask(HarvestTasks $localTask, $user)
    {
        $account = $this->getAccount($localTask->account_uuid, $user);
        $token = $this->getHarvestAccessToken($account);

        return DB::transaction(function () use ($localTask, $account, $token) {
            $response = Http::withHeaders([
                'Authorization'      => 'Bearer ' . $token,
                'Harvest-Account-ID' => $account->harvest_account_id,
                'User-Agent'         => config('app.name') . ' (' . config('app.admin_email') . ')',
            ])->delete("{$this->baseUrl}/tasks/{$localTask->harvest_task_id}");

            if ($response->failed() && $response->status() !== 404) {
                throw new Exception('Failed to delete task: ' . $response->body());
            }

            $localTask->delete();
            return true;
        });
    }
}
