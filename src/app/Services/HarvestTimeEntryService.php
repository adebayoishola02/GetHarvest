<?php

namespace App\Services;

use App\Models\HarvestTimeEntry;
use App\Traits\HarvestAuthTrait;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Str;
use Carbon\Carbon;
use Exception;
use Illuminate\Support\Facades\DB;
use Ramsey\Uuid\Uuid;

class HarvestTimeEntryService
{
    use HarvestAuthTrait;

    protected string $baseUrl = 'https://api.harvestapp.com/v2';

    public function findByUuid($user, string $uuid)
    {
        return HarvestTimeEntry::where('company_uuid', $user->company_uuid)
            ->where('uuid', $uuid)
            ->firstOrFail();
    }

    public function listTimeEntries(array $data, $user)
    {
        $account = $this->getAccount($data['account_uuid'], $user);
        $token = $this->getHarvestAccessToken($account);

        $filter = array_filter([
            'project_id' => $data['project_id'] ?? null,
            'task_id'    => $data['task_id'] ?? null,
            'client_id'  => $data['client_id'] ?? null,
            'user_id'    => $data['user_id'] ?? null,
            'from'       => $data['from'] ?? null,
            'to'         => $data['to'] ?? null,
            'is_billed'  => $data['is_billed'] ?? null,
            'is_closed'  => $data['is_closed'] ?? null,
            'page'       => $data['page'] ?? 1,
            'per_page'   => $data['per_page'] ?? 100,
        ]);

        $response = Http::withHeaders([
            'Authorization'      => 'Bearer ' . $token,
            'Harvest-Account-ID' => $account->harvest_account_id,
            'User-Agent'         => config('app.name') . ' (' . config('app.admin_email') . ')',
        ])->get("{$this->baseUrl}/time_entries", $filter);

        if ($response->failed()) {
            throw new Exception('Failed to fetch time entries: ' . $response->body());
        }

        return $response->json();
    }

    public function createTimeEntry(array $data, $user)
    {

        $project = $this->getProject($data['project_uuid'], $user);
        $task = $this->getTask($data['task_uuid'], $user);

        $account = $this->getAccount($data['account_uuid'], $user);
        $token = $this->getHarvestAccessToken($account);

        $payload = [
            'project_id' => $project->harvest_project_id,
            'task_id'    => $task->harvest_task_id,
            'spent_date' => Carbon::parse($data['spent_date'])->format('Y-m-d'),
            'hours'      => $data['hours'],
            'notes'      => $data['notes'] ?? null,
            'billable'   => $data['billable'] ?? true,
        ];

        return DB::transaction(function () use ($payload, $data, $user, $account, $token) {
            $response = Http::withHeaders([
                'Authorization'      => 'Bearer ' . $token,
                'Harvest-Account-ID' => $account->harvest_account_id,
                'User-Agent'         => config('app.name') . ' (' . config('app.admin_email') . ')',
            ])->post("{$this->baseUrl}/time_entries", $payload);

            if ($response->failed()) {
                throw new Exception('Failed to create time entry: ' . $response->body());
            }

            $harvestData = $response->json();

            return HarvestTimeEntry::create([
                'uuid'                  => Uuid::uuid4()->toString(),
                'company_uuid'          => $user->company_uuid,
                'created_by_uuid'       => $user->uuid,
                'account_uuid'          => $data['account_uuid'],
                'harvest_time_entry_id' => $harvestData['id'],
                'harvest_project_id'    => $harvestData['project']['id'],
                'harvest_task_id'       => $harvestData['task']['id'],
                'harvest_user_id'       => $harvestData['user']['id'],
                'harvest_client_id'     => $harvestData['client']['id'] ?? null,
                'spent_date'            => $harvestData['spent_date'],
                'hours'                 => $harvestData['hours'],
                'notes'                 => $harvestData['notes'] ?? null,
                'billable'              => $harvestData['billable'],
                'is_billed'             => $harvestData['is_billed'] ?? false,
                'is_closed'             => $harvestData['is_closed'] ?? false,
                'raw_data'              => $harvestData,
            ]);
        });
    }

    public function getTimeEntry($user, HarvestTimeEntry $localEntry)
    {
        $account = $this->getAccount($localEntry->account_uuid, $user);
        $token = $this->getHarvestAccessToken($account);

        $response = Http::withHeaders([
            'Authorization'      => 'Bearer ' . $token,
            'Harvest-Account-ID' => $account->harvest_account_id,
            'User-Agent'         => config('app.name') . ' (' . config('app.admin_email') . ')',
        ])->get("{$this->baseUrl}/time_entries/{$localEntry->harvest_time_entry_id}");

        if ($response->failed()) {
            throw new Exception('Failed to fetch time entry: ' . $response->body());
        }

        $harvestData = $response->json();

        $localEntry->update([
            'hours'     => $harvestData['hours'],
            'notes'     => $harvestData['notes'] ?? null,
            'billable'  => $harvestData['billable'],
            'is_billed' => $harvestData['is_billed'] ?? false,
            'is_closed' => $harvestData['is_closed'] ?? false,
            'raw_data'  => $harvestData,
        ]);

        return $localEntry;
    }

    public function updateTimeEntry(array $data, HarvestTimeEntry $localEntry, $user)
    {
        $account = $this->getAccount($localEntry->account_uuid, $user);
        $token = $this->getHarvestAccessToken($account);

        $payload = array_filter([
            'spent_date' => isset($data['spent_date']) ? Carbon::parse($data['spent_date'])->format('Y-m-d') : null,
            'hours'      => $data['hours'] ?? null,
            'notes'      => $data['notes'] ?? null,
            'billable'   => $data['billable'] ?? null,
        ]);

        return DB::transaction(function () use ($payload, $localEntry, $account, $token) {
            $response = Http::withHeaders([
                'Authorization'      => 'Bearer ' . $token,
                'Harvest-Account-ID' => $account->harvest_account_id,
                'User-Agent'         => config('app.name') . ' (' . config('app.admin_email') . ')',
            ])->patch("{$this->baseUrl}/time_entries/{$localEntry->harvest_time_entry_id}", $payload);

            if ($response->failed()) {
                throw new Exception('Failed to update time entry: ' . $response->body());
            }

            $harvestData = $response->json();

            $localEntry->update([
                'hours'     => $harvestData['hours'],
                'notes'     => $harvestData['notes'] ?? null,
                'billable'  => $harvestData['billable'],
                'is_billed' => $harvestData['is_billed'] ?? false,
                'is_closed' => $harvestData['is_closed'] ?? false,
                'raw_data'  => $harvestData,
            ]);

            return $localEntry->fresh();
        });
    }

    public function deleteTimeEntry(HarvestTimeEntry $localEntry, $user)
    {
        $account = $this->getAccount($localEntry->account_uuid, $user);
        $token = $this->getHarvestAccessToken($account);

        return DB::transaction(function () use ($localEntry, $account, $token) {
            $response = Http::withHeaders([
                'Authorization'      => 'Bearer ' . $token,
                'Harvest-Account-ID' => $account->harvest_account_id,
                'User-Agent'         => config('app.name') . ' (' . config('app.admin_email') . ')',
            ])->delete("{$this->baseUrl}/time_entries/{$localEntry->harvest_time_entry_id}");

            if ($response->failed() && $response->status() !== 404) {
                throw new Exception('Failed to delete time entry: ' . $response->body());
            }

            $localEntry->delete();
            return true;
        });
    }
}
