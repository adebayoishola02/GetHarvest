<?php

namespace App\Services;

use App\Models\HarvestProjectTaskAssignment;
use App\Traits\HarvestAuthTrait;
use Illuminate\Support\Facades\Http;
use Exception;
use Illuminate\Support\Facades\DB;
use Ramsey\Uuid\Uuid;

class HarvestProjectTaskAssignmentsService
{
    use HarvestAuthTrait;

    protected string $baseUrl = 'https://api.harvestapp.com/v2';

    /**
     * Find local assignment by UUID
     */
    public function findByUuid($user, string $uuid)
    {
        return HarvestProjectTaskAssignment::where('company_uuid', $user->company_uuid)
            ->where('uuid', $uuid)
            ->firstOrFail();
    }

    /**
     * List Task Assignments for a Project
     */
    public function listAssignments(array $data, $user)
    {

        $project = $this->getProject($data['project_uuid'], $user);
        $account = $this->getAccount($data['account_uuid'], $user);
        $token = $this->getHarvestAccessToken($account);

        $response = Http::withHeaders([
            'Authorization'      => 'Bearer ' . $token,
            'Harvest-Account-ID' => $account->harvest_account_id,
            'User-Agent'         => config('app.name') . ' (' . config('app.admin_email') . ')',
        ])->get("{$this->baseUrl}/projects/{$project->harvest_project_id}/task_assignments", array_filter([
            'is_active' => $data['is_active'] ?? null,
            'page'      => $data['page'] ?? 1,
            'per_page'  => $data['per_page'] ?? 100,
        ]));

        if ($response->failed()) {
            throw new Exception('Failed to fetch project task assignments: ' . $response->body());
        }

        return $response->json();
    }

    /**
     * Create Task Assignment on a Project
     */
    public function createAssignment(array $data, $user)
    {

        $project = $this->getProject($data['project_uuid'], $user);
        $task = $this->getTask($data['task_uuid'], $user);

        $account = $this->getAccount($data['account_uuid'], $user);
        $token = $this->getHarvestAccessToken($account);

        $payload = [
            'task_id'     => $task->harvest_task_id,
            'billable'    => $data['billable'] ?? true,
            'hourly_rate' => $data['hourly_rate'] ?? null,
            'budget'    => $data['budget'] ?? null,
        ];

        return DB::transaction(function () use ($payload, $data, $user, $project, $account, $token) {
            $response = Http::withHeaders([
                'Authorization'      => 'Bearer ' . $token,
                'Harvest-Account-ID' => $account->harvest_account_id,
                'User-Agent'         => config('app.name') . ' (' . config('app.admin_email') . ')',
            ])->post("{$this->baseUrl}/projects/{$project->harvest_project_id}/task_assignments", $payload);

            if ($response->failed()) {
                throw new Exception('Failed to create task assignment on Harvest: ' . $response->body());
            }

            $harvestData = $response->json();

            return HarvestProjectTaskAssignment::create([
                'uuid'                  => Uuid::uuid4()->toString(),
                'company_uuid'          => $user->company_uuid,
                'created_by_uuid'       => $user->uuid,
                'account_uuid'          => $data['account_uuid'],
                'harvest_assignment_id' => $harvestData['id'],
                'harvest_project_id'    => $project->harvest_project_id,
                'harvest_task_id'       => $harvestData['task']['id'],
                'billable'              => $harvestData['billable'],
                'hourly_rate'           => $harvestData['hourly_rate'] ?? null,
                'budget'              => $harvestData['budget'] ?? null,
                'is_active'             => $harvestData['is_active'] ?? true,
                'raw_data'              => $harvestData,
            ]);
        });
    }

    /**
     * Get Single Task Assignment (Refresh from Harvest)
     */
    public function getAssignment($user, HarvestProjectTaskAssignment $localAssignment)
    {
        $account = $this->getAccount($localAssignment->account_uuid, $user);
        $token = $this->getHarvestAccessToken($account);

        // We need the project ID to build the correct URL
        $response = Http::withHeaders([
            'Authorization'      => 'Bearer ' . $token,
            'Harvest-Account-ID' => $account->harvest_account_id,
            'User-Agent'         => config('app.name') . ' (' . config('app.admin_email') . ')',
        ])->get("{$this->baseUrl}/projects/{$localAssignment->harvest_project_id}/task_assignments/{$localAssignment->harvest_assignment_id}");

        if ($response->failed()) {
            throw new Exception('Failed to fetch task assignment from Harvest: ' . $response->body());
        }

        $harvestData = $response->json();

        $localAssignment->update([
            'billable'    => $harvestData['billable'],
            'hourly_rate' => $harvestData['hourly_rate'] ?? null,
            'budget'    => $harvestData['budget'] ?? null,
            'is_active'   => $harvestData['is_active'] ?? true,
            'raw_data'    => $harvestData,
        ]);

        return $localAssignment;
    }

    /**
     * Update Task Assignment
     */
    public function updateAssignment(array $data, HarvestProjectTaskAssignment $localAssignment, $user)
    {
        $account = $this->getAccount($localAssignment->account_uuid, $user);
        $token = $this->getHarvestAccessToken($account);

        $payload = array_filter([
            'billable'    => $data['billable'] ?? null,
            'hourly_rate' => $data['hourly_rate'] ?? null,
            'budget'      => $data['budget'] ?? null,
            'is_active'   => $data['is_active'] ?? null,
        ]);

        return DB::transaction(function () use ($payload, $localAssignment, $account, $token) {
            $response = Http::withHeaders([
                'Authorization'      => 'Bearer ' . $token,
                'Harvest-Account-ID' => $account->harvest_account_id,
                'User-Agent'         => config('app.name') . ' (' . config('app.admin_email') . ')',
            ])->patch(
                "{$this->baseUrl}/projects/{$localAssignment->harvest_project_id}/task_assignments/{$localAssignment->harvest_assignment_id}",
                $payload
            );

            if ($response->failed()) {
                throw new Exception('Failed to update task assignment: ' . $response->body());
            }

            $harvestData = $response->json();

            $localAssignment->update([
                'billable'    => $harvestData['billable'],
                'hourly_rate' => $harvestData['hourly_rate'] ?? null,
                'budget'      => $harvestData['budget'] ?? null,
                'is_active'   => $harvestData['is_active'] ?? true,
                'raw_data'    => $harvestData,
            ]);

            return $localAssignment->fresh();
        });
    }

    /**
     * Delete Task Assignment
     */
    public function deleteAssignment(HarvestProjectTaskAssignment $localAssignment, $user)
    {
        $account = $this->getAccount($localAssignment->account_uuid, $user);
        $token = $this->getHarvestAccessToken($account);

        return DB::transaction(function () use ($localAssignment, $account, $token) {
            $response = Http::withHeaders([
                'Authorization'      => 'Bearer ' . $token,
                'Harvest-Account-ID' => $account->harvest_account_id,
                'User-Agent'         => config('app.name') . ' (' . config('app.admin_email') . ')',
            ])->delete("{$this->baseUrl}/projects/{$localAssignment->harvest_project_id}/task_assignments/{$localAssignment->harvest_assignment_id}");

            if ($response->failed() && $response->status() !== 404) {
                throw new Exception('Failed to delete task assignment: ' . $response->body());
            }

            $localAssignment->delete();
            return true;
        });
    }
}
