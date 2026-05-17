<?php

namespace App\Http\Controllers;

use App\Http\Requests\ListHarvestProjectsRequest;
use App\Http\Requests\StoreHarvestProjectRequest;
use App\Http\Requests\UpdateHarvestProjectRequest;
use App\Services\HarvestProjectsService;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\Auth;
use Exception;

class HarvestProjectsController
{
    protected HarvestProjectsService $service;

    public function __construct(HarvestProjectsService $service)
    {
        $this->service = $service;
    }

    public function index(ListHarvestProjectsRequest $request): JsonResponse
    {
        try {
            $result = $this->service->listProjects($request->validated(), Auth::user());
            return response()->json([
                'success' => true,
                'data'    => $result,
                'message' => 'Projects retrieved successfully.'
            ]);
        } catch (Exception $e) {
            return response()->json(['success' => false, 'message' => $e->getMessage()], 500);
        }
    }

    public function store(StoreHarvestProjectRequest $request): JsonResponse
    {
        try {
            $result = $this->service->createProject($request->validated(), Auth::user());
            return response()->json(['success' => true, 'data' => $result], 201);
        } catch (Exception $e) {
            return response()->json(['success' => false, 'message' => $e->getMessage()], 500);
        }
    }

    public function show(string $uuid): JsonResponse
    {
        try {
            $localProject = $this->service->findByUuid(Auth::user(), $uuid);
            $result = $this->service->getProject(Auth::user(), $localProject);

            return response()->json([
                'success' => true,
                'data'    => $result,
                'message' => 'Project retrieved successfully.'
            ]);
        } catch (Exception $e) {
            return response()->json(['success' => false, 'message' => $e->getMessage()], 500);
        }
    }

    public function update(UpdateHarvestProjectRequest $request, string $uuid): JsonResponse
    {
        try {
            $localProject = $this->service->findByUuid(Auth::user(), $uuid);
            $result = $this->service->updateProject($request->validated(), $localProject, Auth::user());
            return response()->json(['success' => true, 'data' => $result]);
        } catch (Exception $e) {
            return response()->json(['success' => false, 'message' => $e->getMessage()], 500);
        }
    }

    public function destroy(string $uuid): JsonResponse
    {
        try {
            $localProject = $this->service->findByUuid(Auth::user(), $uuid);
            $this->service->deleteProject($localProject, Auth::user());
            return response()->json(['success' => true, 'message' => 'Project deleted successfully']);
        } catch (Exception $e) {
            return response()->json(['success' => false, 'message' => $e->getMessage()], 500);
        }
    }
}
