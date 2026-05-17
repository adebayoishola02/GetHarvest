<?php

namespace App\Http\Controllers;

use App\Http\Requests\ListHarvestTasksRequest;
use App\Http\Requests\StoreHarvestTaskRequest;
use App\Http\Requests\UpdateHarvestTaskRequest;
use App\Services\HarvestTasksService;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\Auth;
use Exception;

class HarvestTasksController
{
    protected HarvestTasksService $service;

    public function __construct(HarvestTasksService $service)
    {
        $this->service = $service;
    }

    public function index(ListHarvestTasksRequest $request): JsonResponse
    {
        try {
            $result = $this->service->listTasks($request->validated(), Auth::user());
            return response()->json([
                'success' => true,
                'data'    => $result,
                'message' => 'Tasks retrieved successfully.'
            ]);
        } catch (Exception $e) {
            return response()->json(['success' => false, 'message' => $e->getMessage()], 500);
        }
    }

    public function store(StoreHarvestTaskRequest $request): JsonResponse
    {
        try {
            $result = $this->service->createTask($request->validated(), Auth::user());
            return response()->json(['success' => true, 'data' => $result], 201);
        } catch (Exception $e) {
            return response()->json(['success' => false, 'message' => $e->getMessage()], 500);
        }
    }

    public function show(string $uuid): JsonResponse
    {
        try {
            $localTask = $this->service->findByUuid(Auth::user(), $uuid);
            $result = $this->service->getTask(Auth::user(), $localTask);

            return response()->json([
                'success' => true,
                'data'    => $result,
                'message' => 'Task retrieved successfully.'
            ]);
        } catch (Exception $e) {
            return response()->json(['success' => false, 'message' => $e->getMessage()], 500);
        }
    }

    public function update(UpdateHarvestTaskRequest $request, string $uuid): JsonResponse
    {
        try {
            $localTask = $this->service->findByUuid(Auth::user(), $uuid);
            $result = $this->service->updateTask($request->validated(), $localTask, Auth::user());
            return response()->json(['success' => true, 'data' => $result]);
        } catch (Exception $e) {
            return response()->json(['success' => false, 'message' => $e->getMessage()], 500);
        }
    }

    public function destroy(string $uuid): JsonResponse
    {
        try {
            $localTask = $this->service->findByUuid(Auth::user(), $uuid);
            $this->service->deleteTask($localTask, Auth::user());
            return response()->json(['success' => true, 'message' => 'Task deleted successfully']);
        } catch (Exception $e) {
            return response()->json(['success' => false, 'message' => $e->getMessage()], 500);
        }
    }
}
