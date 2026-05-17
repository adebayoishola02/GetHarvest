<?php

use App\Http\Controllers\HarvestAccountsController;
use App\Http\Controllers\HarvestClientContactsController;
use App\Http\Controllers\HarvestClientsController;
use App\Http\Controllers\HarvestInvoiceMessagesController;
use App\Http\Controllers\HarvestInvoicePaymentsController;
use App\Http\Controllers\HarvestInvoicesController;
use App\Http\Controllers\HarvestProjectsController;
use App\Http\Controllers\HarvestProjectTaskAssignmentsController;
use App\Http\Controllers\HarvestTasksController;
use App\Http\Controllers\HarvestTimeEntryController;
use Illuminate\Support\Facades\Route;

//import auth controller
use App\Http\Middleware\AuthenticateWithAuthServer;

/*
****************************************************
AUTH MIDDLEWARE
****************************************************
*/

Route::prefix('/v1')->group(function () {
    Route::middleware(AuthenticateWithAuthServer::class)->group(function () {

        // User Details
        Route::get('/user/details', ['App\Http\Controllers\UserController', 'index']);

        //Accounts
        Route::get('/accounts', [HarvestAccountsController::class, 'index']);
        Route::post('/accounts', [HarvestAccountsController::class, 'store']);
        Route::get('/accounts/{uuid}', [HarvestAccountsController::class, 'show'])->whereUuid('uuid');
        Route::patch('/accounts/{uuid}', [HarvestAccountsController::class, 'update'])->whereUuid('uuid');
        Route::delete('/accounts/{uuid}', [HarvestAccountsController::class, 'destroy'])->whereUuid('uuid');

        // Harvest Clients
        Route::get('/clients', [HarvestClientsController::class, 'index']);
        Route::post('/clients', [HarvestClientsController::class, 'store']);
        Route::get('/clients/{uuid}', [HarvestClientsController::class, 'show'])->whereUuid('uuid');
        Route::patch('/clients/{uuid}', [HarvestClientsController::class, 'update'])->whereUuid('uuid');;
        Route::delete('/clients/{uuid}', [HarvestClientsController::class, 'destroy'])->whereUuid('uuid');

        // Harvest Client Contacts
        Route::get('/client-contacts', [HarvestClientContactsController::class, 'index']);
        Route::post('/client-contacts', [HarvestClientContactsController::class, 'store']);
        Route::get('/client-contacts/{uuid}', [HarvestClientContactsController::class, 'show'])->whereUuid('uuid');
        Route::patch('/client-contacts/{uuid}', [HarvestClientContactsController::class, 'update'])->whereUuid('uuid');
        Route::delete('/client-contacts/{uuid}', [HarvestClientContactsController::class, 'destroy'])->whereUuid('uuid');

        // Projects
        Route::get('/projects', [HarvestProjectsController::class, 'index']);
        Route::post('/projects', [HarvestProjectsController::class, 'store']);
        Route::get('/projects/{uuid}', [HarvestProjectsController::class, 'show'])->whereUuid('uuid');
        Route::patch('/projects/{uuid}', [HarvestProjectsController::class, 'update'])->whereUuid('uuid');
        Route::delete('/projects/{uuid}', [HarvestProjectsController::class, 'destroy'])->whereUuid('uuid');

        // Harvest Tasks
        Route::get('/tasks', [HarvestTasksController::class, 'index']);
        Route::post('/tasks', [HarvestTasksController::class, 'store']);
        Route::get('/tasks/{uuid}', [HarvestTasksController::class, 'show'])->whereUuid('uuid');
        Route::patch('/tasks/{uuid}', [HarvestTasksController::class, 'update'])->whereUuid('uuid');
        Route::delete('/tasks/{uuid}', [HarvestTasksController::class, 'destroy'])->whereUuid('uuid');

        // Projects Task Assignments
        Route::get('/task-assignments', [HarvestProjectTaskAssignmentsController::class, 'index']);
        Route::post('/task-assignments', [HarvestProjectTaskAssignmentsController::class, 'store']);
        Route::get('/task-assignments/{uuid}', [HarvestProjectTaskAssignmentsController::class, 'show'])->whereUuid('uuid');
        Route::patch('/task-assignments/{uuid}', [HarvestProjectTaskAssignmentsController::class, 'update'])->whereUuid('uuid');
        Route::delete('/task-assignments/{uuid}', [HarvestProjectTaskAssignmentsController::class, 'destroy'])->whereUuid('uuid');

        // Time Entries (Timesheets)
        Route::get('/time-entries', [HarvestTimeEntryController::class, 'index']);
        Route::post('/time-entries', [HarvestTimeEntryController::class, 'store']);
        Route::get('/time-entries/{uuid}', [HarvestTimeEntryController::class, 'show'])->whereUuid('uuid');
        Route::patch('/time-entries/{uuid}', [HarvestTimeEntryController::class, 'update'])->whereUuid('uuid');
        Route::delete('/time-entries/{uuid}', [HarvestTimeEntryController::class, 'destroy'])->whereUuid('uuid');

        //Invoices
        Route::get('/invoices', [HarvestInvoicesController::class, 'index']);
        Route::post('/invoices', [HarvestInvoicesController::class, 'store']);
        Route::get('/invoices/{uuid}', [HarvestInvoicesController::class, 'show'])->whereUuid('uuid');
        Route::patch('/invoices/{uuid}', [HarvestInvoicesController::class, 'update'])->whereUuid('uuid');
        Route::delete('/invoices/{uuid}', [HarvestInvoicesController::class, 'destroy'])->whereUuid('uuid');

        // Invoice Payments
        Route::get('/invoice-payments', [HarvestInvoicePaymentsController::class, 'index']);
        Route::post('/invoice-payments', [HarvestInvoicePaymentsController::class, 'store']);
        Route::delete('/invoice-payments/{uuid}', [HarvestInvoicePaymentsController::class, 'destroy'])->whereUuid('uuid');

        // Invoice Messages
        Route::get('/invoice-messages', [HarvestInvoiceMessagesController::class, 'index']);
        Route::patch('/invoice-messages/{uuid}/send', [HarvestInvoiceMessagesController::class, 'markAsSent'])->whereUuid('uuid');
        Route::patch('/invoice-messages/{uuid}/close', [HarvestInvoiceMessagesController::class, 'close'])->whereUuid('uuid');
        Route::patch('/invoice-messages/{uuid}/reopen', [HarvestInvoiceMessagesController::class, 'reopen'])->whereUuid('uuid');
        Route::patch('/invoice-messages/{uuid}/draft', [HarvestInvoiceMessagesController::class, 'markAsDraft'])->whereUuid('uuid');

        Route::prefix('/admin')
            ->middleware(\App\Http\Middleware\CheckAdminUser::class)
            ->group(function () {});
    });
});
