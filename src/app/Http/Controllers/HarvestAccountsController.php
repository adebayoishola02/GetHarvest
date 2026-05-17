<?php

namespace App\Http\Controllers;

use App\Http\Requests\StoreHarvestAccountRequest;
use App\Http\Requests\UpdateHarvestAccountRequest;
use App\Http\Resources\HarvestAccountResource;
use App\Http\Resources\HarvestAccountResourceCollection;
use App\Services\HarvestAccountService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use Exception;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use Illuminate\Support\Facades\Auth;
use Illuminate\Http\JsonResponse;

class HarvestAccountsController
{
    protected $service;

    public function __construct(HarvestAccountService $service)
    {
        $this->service = $service;
    }

    /**
     * Display a listing of Harvest accounts (paginated).
     */
    public function index(Request $request)
    {
        try {
            $filters = $request->only([
                'page',
                'per_page',
                'search',
                'order_by',
                'sort',
            ]);

            $records = $this->service->getAll(Auth::user(), $filters);

            return response()->json([
                'success' => true,
                'data'    => new HarvestAccountResourceCollection($records),
                'message' => 'Harvest accounts list retrieved successfully.'
            ]);
        } catch (Exception $e) {
            Log::error('Failed to retrieve Harvest accounts list', [
                'error' => $e->getMessage(),
                'trace' => $e->getTraceAsString(),
            ]);

            return response()->json([
                'success' => false,
                'message' => $e->getMessage(),
            ], 500);
        }
    }

    public function store(StoreHarvestAccountRequest $request): JsonResponse
    {
        try {
            $account = $this->service->create($request->validated(), Auth::user());

            return response()->json([
                'success' => true,
                'data'    => new HarvestAccountResource($account),
                'message' => 'Harvest account connected successfully.'
            ], 201);
        } catch (Exception $e) {
            Log::error('Failed to create Harvest account', ['error' => $e->getMessage()]);

            return response()->json([
                'success' => false,
                'message' => 'Failed to connect Harvest account. ' . $e->getMessage()
            ], 500);
        }
    }

    /**
     * Display the specified Harvest account.
     */
    public function show(string $uuid)
    {
        try {
            $record = $this->service->findByUuid(Auth::user(), $uuid);

            return response()->json([
                'success' => true,
                'data'    => new HarvestAccountResource($record),
                'message' => 'Harvest account retrieved successfully.'
            ]);
        } catch (ModelNotFoundException $e) {
            return response()->json([
                'success' => false,
                'message' => 'Harvest account not found.',
            ], 404);
        } catch (Exception $e) {
            Log::error('Failed to retrieve Harvest account', [
                'uuid'  => $uuid,
                'error' => $e->getMessage(),
            ]);

            return response()->json([
                'success' => false,
                'message' => $e->getMessage(),
            ], 500);
        }
    }

    public function update(UpdateHarvestAccountRequest $request, string $uuid): JsonResponse
    {
        try {
            $account = $this->service->findByUuid(Auth::user(), $uuid);
            $updated = $this->service->update($request->validated(), $account);

            return response()->json([
                'success' => true,
                'data'    => new HarvestAccountResource($updated),
                'message' => 'Harvest account reconnected successfully.'
            ]);
        } catch (ModelNotFoundException $e) {
            return response()->json(['success' => false, 'message' => 'Account not found.'], 404);
        } catch (Exception $e) {
            Log::error('Failed to update Harvest account', ['uuid' => $uuid, 'error' => $e->getMessage()]);
            return response()->json(['success' => false, 'message' => 'Update failed. ' . $e->getMessage()], 500);
        }
    }

    public function destroy(string $uuid): JsonResponse
    {
        try {
            $account = $this->service->findByUuid(Auth::user(), $uuid);
            $this->service->delete($account);

            return response()->json([
                'success' => true,
                'message' => 'Harvest account disconnected successfully.'
            ]);
        } catch (ModelNotFoundException $e) {
            return response()->json(['success' => false, 'message' => 'Account not found.'], 404);
        } catch (Exception $e) {
            Log::error('Failed to delete Harvest account', ['uuid' => $uuid, 'error' => $e->getMessage()]);
            return response()->json(['success' => false, 'message' => 'Deletion failed.'], 500);
        }
    }
}
