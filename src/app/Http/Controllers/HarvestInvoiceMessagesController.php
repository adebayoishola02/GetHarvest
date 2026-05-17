<?php

namespace App\Http\Controllers;

use App\Services\HarvestInvoiceMessagesService;
use App\Http\Requests\ListHarvestInvoiceMessagesRequest;
use App\Http\Requests\SendHarvestInvoiceRequest;
use App\Services\HarvestInvoicesService;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\Auth;
use Exception;

class HarvestInvoiceMessagesController
{
    protected HarvestInvoiceMessagesService $service;
    protected HarvestInvoicesService $incoice_service;

    public function __construct(HarvestInvoiceMessagesService $service, HarvestInvoicesService $incoice_service)
    {
        $this->service = $service;
        $this->incoice_service = $incoice_service;
    }

    public function index(ListHarvestInvoiceMessagesRequest $request): JsonResponse
    {
        try {
            $result = $this->service->listMessages($request->validated(), Auth::user());
            return response()->json([
                'success' => true,
                'data'    => $result,
                'message' => 'Invoice messages retrieved successfully.'
            ]);
        } catch (Exception $e) {
            return response()->json(['success' => false, 'message' => $e->getMessage()], 500);
        }
    }

    /**
     * Mark a draft invoice as sent (Send Invoice)
     */
    public function markAsSent(SendHarvestInvoiceRequest $request, string $uuid): JsonResponse
    {
        try {

            $localInvoice = $this->incoice_service->findByUuid(Auth::user(), $uuid);
            $recipients = $request->input('recipients', []);
            $result = $this->service->markAsSent($localInvoice, Auth::user(), $recipients);

            return response()->json([
                'success' => true,
                'data'    => $result,
                'message' => 'Invoice marked as sent successfully.'
            ]);
        } catch (Exception $e) {
            return response()->json(['success' => false, 'message' => $e->getMessage()], 500);
        }
    }

    /**
     * Mark an open invoice as closed
     */
    public function close(string $uuid): JsonResponse
    {
        try {
            $localInvoice = $this->incoice_service->findByUuid(Auth::user(), $uuid);
            $result = $this->service->closeInvoice($localInvoice, Auth::user());

            return response()->json([
                'success' => true,
                'data'    => $result,
                'message' => 'Invoice closed successfully.'
            ]);
        } catch (Exception $e) {
            return response()->json(['success' => false, 'message' => $e->getMessage()], 500);
        }
    }

    /**
     * Re-open a closed invoice
     */
    public function reopen(string $uuid): JsonResponse
    {
        try {
            $localInvoice = $this->incoice_service->findByUuid(Auth::user(), $uuid);
            $result = $this->service->reopenInvoice($localInvoice, Auth::user());

            return response()->json([
                'success' => true,
                'data'    => $result,
                'message' => 'Invoice reopened successfully.'
            ]);
        } catch (Exception $e) {
            return response()->json(['success' => false, 'message' => $e->getMessage()], 500);
        }
    }

    /**
     * Mark an open invoice back as draft
     */
    public function markAsDraft(string $uuid): JsonResponse
    {
        try {
            $localInvoice = $this->incoice_service->findByUuid(Auth::user(), $uuid);
            $result = $this->service->markAsDraft($localInvoice, Auth::user());

            return response()->json([
                'success' => true,
                'data'    => $result,
                'message' => 'Invoice marked as draft successfully.'
            ]);
        } catch (Exception $e) {
            return response()->json(['success' => false, 'message' => $e->getMessage()], 500);
        }
    }
}
