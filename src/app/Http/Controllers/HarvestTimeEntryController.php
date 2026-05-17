<?php

namespace App\Http\Controllers;

use App\Http\Requests\ListHarvestTimeEntriesRequest;
use App\Http\Requests\StoreHarvestTimeEntryRequest;
use App\Http\Requests\UpdateHarvestTimeEntryRequest;
use App\Services\HarvestTimeEntryService;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\Auth;
use Exception;

class HarvestTimeEntryController
{
    protected HarvestTimeEntryService $service;

    public function __construct(HarvestTimeEntryService $service)
    {
        $this->service = $service;
    }

    public function index(ListHarvestTimeEntriesRequest $request): JsonResponse
    {
        try {
            $result = $this->service->listTimeEntries($request->validated(), Auth::user());
            return response()->json([
                'success' => true,
                'data'    => $result,
                'message' => 'Time entries retrieved successfully.'
            ]);
        } catch (Exception $e) {
            return response()->json(['success' => false, 'message' => $e->getMessage()], 500);
        }
    }

    public function store(StoreHarvestTimeEntryRequest $request): JsonResponse
    {
        try {
            $result = $this->service->createTimeEntry($request->validated(), Auth::user());
            return response()->json(['success' => true, 'data' => $result], 201);
        } catch (Exception $e) {
            return response()->json(['success' => false, 'message' => $e->getMessage()], 500);
        }
    }

    public function show(string $uuid): JsonResponse
    {
        try {
            $localEntry = $this->service->findByUuid(Auth::user(), $uuid);
            $result = $this->service->getTimeEntry(Auth::user(), $localEntry);

            return response()->json([
                'success' => true,
                'data'    => $result,
                'message' => 'Time entry retrieved successfully.'
            ]);
        } catch (Exception $e) {
            return response()->json(['success' => false, 'message' => $e->getMessage()], 500);
        }
    }

    public function update(UpdateHarvestTimeEntryRequest $request, string $uuid): JsonResponse
    {
        try {
            $localEntry = $this->service->findByUuid(Auth::user(), $uuid);
            $result = $this->service->updateTimeEntry($request->validated(), $localEntry, Auth::user());
            return response()->json(['success' => true, 'data' => $result]);
        } catch (Exception $e) {
            return response()->json(['success' => false, 'message' => $e->getMessage()], 500);
        }
    }

    public function destroy(string $uuid): JsonResponse
    {
        try {
            $localEntry = $this->service->findByUuid(Auth::user(), $uuid);
            $this->service->deleteTimeEntry($localEntry, Auth::user());
            return response()->json(['success' => true, 'message' => 'Time entry deleted successfully']);
        } catch (Exception $e) {
            return response()->json(['success' => false, 'message' => $e->getMessage()], 500);
        }
    }
}
