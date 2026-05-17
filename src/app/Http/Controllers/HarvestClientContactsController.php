<?php

namespace App\Http\Controllers;

use App\Http\Requests\ListHarvestClientContactsRequest;
use App\Http\Requests\StoreHarvestClientContactRequest;
use App\Http\Requests\UpdateHarvestClientContactRequest;
use App\Services\HarvestClientContactsService;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\Auth;
use Exception;

class HarvestClientContactsController
{
    protected HarvestClientContactsService $service;

    public function __construct(HarvestClientContactsService $service)
    {
        $this->service = $service;
    }

    public function index(ListHarvestClientContactsRequest $request): JsonResponse
    {
        try {
            $result = $this->service->listContacts($request->validated(), Auth::user());
            return response()->json([
                'success' => true,
                'data'    => $result,
                'message' => 'Client contacts retrieved successfully.'
            ]);
        } catch (Exception $e) {
            return response()->json(['success' => false, 'message' => $e->getMessage()], 500);
        }
    }

    public function store(StoreHarvestClientContactRequest $request): JsonResponse
    {
        try {
            $result = $this->service->createContact($request->validated(), Auth::user());
            return response()->json(['success' => true, 'data' => $result], 201);
        } catch (Exception $e) {
            return response()->json(['success' => false, 'message' => $e->getMessage()], 500);
        }
    }

    public function show(string $uuid): JsonResponse
    {
        try {
            $localContact = $this->service->findByUuid(Auth::user(), $uuid);
            $result = $this->service->getContact(Auth::user(), $localContact);

            return response()->json([
                'success' => true,
                'data'    => $result,
                'message' => 'Contact retrieved successfully.'
            ]);
        } catch (Exception $e) {
            return response()->json(['success' => false, 'message' => $e->getMessage()], 500);
        }
    }

    public function update(UpdateHarvestClientContactRequest $request, string $uuid): JsonResponse
    {
        try {
            $localContact = $this->service->findByUuid(Auth::user(), $uuid);
            $result = $this->service->updateContact($request->validated(), $localContact, Auth::user());

            return response()->json(['success' => true, 'data' => $result]);
        } catch (Exception $e) {
            return response()->json(['success' => false, 'message' => $e->getMessage()], 500);
        }
    }

    public function destroy(string $uuid): JsonResponse
    {
        try {
            $localContact = $this->service->findByUuid(Auth::user(), $uuid);
            $this->service->deleteContact($localContact, Auth::user());
            return response()->json(['success' => true, 'message' => 'Contact deleted successfully']);
        } catch (Exception $e) {
            return response()->json(['success' => false, 'message' => $e->getMessage()], 500);
        }
    }
}
