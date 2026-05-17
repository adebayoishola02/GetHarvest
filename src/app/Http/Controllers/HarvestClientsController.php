<?php

namespace App\Http\Controllers;

use App\Http\Requests\ListHarvestClientsRequest;
use App\Http\Requests\StoreHarvestClientRequest;
use App\Http\Requests\UpdateHarvestClientRequest;
use App\Services\HarvestClientsService;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\Auth;
use Exception;

class HarvestClientsController
{
    protected HarvestClientsService $service;

    public function __construct(HarvestClientsService $service)
    {
        $this->service = $service;
    }

    public function index(ListHarvestClientsRequest $request): JsonResponse
    {
        try {
            $result = $this->service->listClients($request->validated(), Auth::user());
            return response()->json([
                'success' => true,
                'data'    => $result,
                'message' => 'Clients retrieved successfully.'
            ]);
        } catch (Exception $e) {
            return response()->json(['success' => false, 'message' => $e->getMessage()], 500);
        }
    }

    public function store(StoreHarvestClientRequest $request): JsonResponse
    {
        try {
            $result = $this->service->createClient($request->validated(), Auth::user());
            return response()->json(['success' => true, 'data' => $result], 201);
        } catch (Exception $e) {
            return response()->json(['success' => false, 'message' => $e->getMessage()], 500);
        }
    }

    public function show(string $uuid): JsonResponse
    {
        try {
            $localClient = $this->service->findByUuid(Auth::user(), $uuid);
            $result = $this->service->getClient(Auth::user(), $localClient);

            return response()->json([
                'success' => true,
                'data'    => $result,
                'message' => 'Client retrieved successfully.'
            ]);
        } catch (Exception $e) {
            return response()->json(['success' => false, 'message' => $e->getMessage()], 500);
        }
    }

    public function update(UpdateHarvestClientRequest $request, string $uuid): JsonResponse
    {
        try {
            $localClient = $this->service->findByUuid(Auth::user(), $uuid);
            $result = $this->service->updateClient($request->validated(), $localClient, Auth::user());

            return response()->json(['success' => true, 'data' => $result]);
        } catch (Exception $e) {
            return response()->json(['success' => false, 'message' => $e->getMessage()], 500);
        }
    }

    public function destroy(string $uuid): JsonResponse
    {
        try {
            $localClient = $this->service->findByUuid(Auth::user(), $uuid);
            $this->service->deleteClient($localClient, Auth::user());
            return response()->json(['success' => true, 'message' => 'Client deleted successfully']);
        } catch (Exception $e) {
            return response()->json(['success' => false, 'message' => $e->getMessage()], 500);
        }
    }
}
