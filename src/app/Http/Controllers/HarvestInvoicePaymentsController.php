<?php

namespace App\Http\Controllers;

use App\Http\Requests\ListHarvestInvoicePaymentsRequest;
use App\Http\Requests\StoreHarvestInvoicePaymentRequest;
use App\Services\HarvestInvoicePaymentsService;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\Auth;
use Exception;

class HarvestInvoicePaymentsController
{
    protected HarvestInvoicePaymentsService $service;

    public function __construct(HarvestInvoicePaymentsService $service)
    {
        $this->service = $service;
    }

    public function index(ListHarvestInvoicePaymentsRequest $request): JsonResponse
    {
        try {
            $result = $this->service->listPayments($request->validated(), Auth::user());
            return response()->json([
                'success' => true,
                'data'    => $result,
                'message' => 'Invoice payments retrieved successfully.'
            ]);
        } catch (Exception $e) {
            return response()->json(['success' => false, 'message' => $e->getMessage()], 500);
        }
    }

    public function store(StoreHarvestInvoicePaymentRequest $request): JsonResponse
    {
        try {
            $result = $this->service->createPayment($request->validated(), Auth::user());
            return response()->json(['success' => true, 'data' => $result], 201);
        } catch (Exception $e) {
            return response()->json(['success' => false, 'message' => $e->getMessage()], 500);
        }
    }

    public function destroy(string $uuid): JsonResponse
    {
        try {
            $localPayment = $this->service->findByUuid(Auth::user(), $uuid);
            $this->service->deletePayment($localPayment, Auth::user());

            return response()->json([
                'success' => true,
                'message' => 'Invoice payment deleted successfully'
            ]);
        } catch (Exception $e) {
            return response()->json([
                'success' => false,
                'message' => $e->getMessage()
            ], 500);
        }
    }
}
