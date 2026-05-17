<?php

namespace App\Http\Controllers;

use App\Http\Requests\ListHarvestProjectTaskAssignmentsRequest;
use App\Http\Requests\StoreHarvestProjectTaskAssignmentRequest;
use App\Http\Requests\UpdateHarvestProjectTaskAssignmentRequest;
use App\Services\HarvestProjectTaskAssignmentsService;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\Auth;
use Exception;

class HarvestProjectTaskAssignmentsController
{
    protected HarvestProjectTaskAssignmentsService $service;

    public function __construct(HarvestProjectTaskAssignmentsService $service)
    {
        $this->service = $service;
    }

    public function index(ListHarvestProjectTaskAssignmentsRequest $request): JsonResponse
    {
        try {
            $result = $this->service->listAssignments($request->validated(), Auth::user());
            return response()->json([
                'success' => true,
                'data'    => $result,
                'message' => 'Project task assignments retrieved successfully.'
            ]);
        } catch (Exception $e) {
            return response()->json(['success' => false, 'message' => $e->getMessage()], 500);
        }
    }

    public function store(StoreHarvestProjectTaskAssignmentRequest $request): JsonResponse
    {
        try {
            $result = $this->service->createAssignment($request->validated(), Auth::user());
            return response()->json(['success' => true, 'data' => $result], 201);
        } catch (Exception $e) {
            return response()->json(['success' => false, 'message' => $e->getMessage()], 500);
        }
    }

    public function show(string $uuid): JsonResponse
    {
        try {
            $localAssignment = $this->service->findByUuid(Auth::user(), $uuid);
            $result = $this->service->getAssignment(Auth::user(), $localAssignment);

            return response()->json([
                'success' => true,
                'data'    => $result,
                'message' => 'Task assignment retrieved successfully.'
            ]);
        } catch (Exception $e) {
            return response()->json(['success' => false, 'message' => $e->getMessage()], 500);
        }
    }

    public function update(UpdateHarvestProjectTaskAssignmentRequest $request, string $uuid): JsonResponse
    {
        try {
            $localAssignment = $this->service->findByUuid(Auth::user(), $uuid);
            $result = $this->service->updateAssignment($request->validated(), $localAssignment, Auth::user());
            return response()->json(['success' => true, 'data' => $result]);
        } catch (Exception $e) {
            return response()->json(['success' => false, 'message' => $e->getMessage()], 500);
        }
    }

    public function destroy(string $uuid): JsonResponse
    {
        try {
            $localAssignment = $this->service->findByUuid(Auth::user(), $uuid);
            $this->service->deleteAssignment($localAssignment, Auth::user());
            return response()->json(['success' => true, 'message' => 'Task assignment deleted successfully']);
        } catch (Exception $e) {
            return response()->json(['success' => false, 'message' => $e->getMessage()], 500);
        }
    }
}
