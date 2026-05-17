<?php

namespace App\Http\Controllers;

use App\Http\Requests\ListHarvestInvoicesRequest;
use App\Http\Requests\StoreHarvestInvoiceRequest;
use App\Http\Requests\UpdateHarvestInvoiceRequest;
use App\Services\HarvestInvoicesService;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\Auth;
use Exception;

class HarvestInvoicesController
{
    protected HarvestInvoicesService $service;

    public function __construct(HarvestInvoicesService $service)
    {
        $this->service = $service;
    }

    public function index(ListHarvestInvoicesRequest $request): JsonResponse
    {
        try {
            $result = $this->service->listInvoices($request->validated(), Auth::user());
            return response()->json([
                'success' => true,
                'data'    => $result,
                'message' => 'Invoices retrieved successfully.'
            ]);
        } catch (Exception $e) {
            return response()->json(['success' => false, 'message' => $e->getMessage()], 500);
        }
    }

    public function store(StoreHarvestInvoiceRequest $request): JsonResponse
    {
        try {
            $result = $this->service->createInvoice($request->validated(), Auth::user());
            return response()->json(['success' => true, 'data' => $result], 201);
        } catch (Exception $e) {
            return response()->json(['success' => false, 'message' => $e->getMessage()], 500);
        }
    }

    public function show(string $uuid): JsonResponse
    {
        try {
            $localInvoice = $this->service->findByUuid(Auth::user(), $uuid);
            $result = $this->service->getInvoice(Auth::user(), $localInvoice);

            return response()->json([
                'success' => true,
                'data'    => $result,
                'message' => 'Invoice retrieved successfully.'
            ]);
        } catch (Exception $e) {
            return response()->json(['success' => false, 'message' => $e->getMessage()], 500);
        }
    }

    public function update(UpdateHarvestInvoiceRequest $request, string $uuid): JsonResponse
    {
        try {
            $localInvoice = $this->service->findByUuid(Auth::user(), $uuid);
            $result = $this->service->updateInvoice($request->validated(), $localInvoice, Auth::user());
            return response()->json(['success' => true, 'data' => $result]);
        } catch (Exception $e) {
            return response()->json(['success' => false, 'message' => $e->getMessage()], 500);
        }
    }

    public function destroy(string $uuid): JsonResponse
    {
        try {
            $localInvoice = $this->service->findByUuid(Auth::user(), $uuid);
            $this->service->deleteInvoice($localInvoice, Auth::user());
            return response()->json(['success' => true, 'message' => 'Invoice deleted successfully']);
        } catch (Exception $e) {
            return response()->json(['success' => false, 'message' => $e->getMessage()], 500);
        }
    }
}
