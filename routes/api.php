<?php

use App\Http\Controllers\Api\BillingProfileController;
use App\Http\Controllers\Api\InvoiceController;
use App\Http\Controllers\Api\InvoiceItemController;
use App\Http\Controllers\Api\V1\ActivityController;
use App\Http\Controllers\Api\V1\ClientController;
use App\Http\Controllers\Api\V1\FinancialReportController;
use App\Http\Controllers\Api\V1\InvoiceReportsController;
use App\Http\Controllers\Api\V1\PaymentController;
use App\Http\Controllers\Api\V1\ProjectController;
use App\Http\Controllers\Api\V1\ReportController;
use App\Http\Controllers\Api\V1\TaskController;
use App\Http\Controllers\Api\V1\TagController;
use App\Http\Controllers\Api\V1\TokenController;
use App\Http\Controllers\Api\V1\WebhookController;
use App\Http\Resources\UserResource;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;

Route::prefix('v1')->group(function () {
    Route::get('health', function () {
        return response()->json(['status' => 'ok']);
    })->middleware('throttle:health')
        ->withoutMiddleware('throttle:api');

    Route::middleware(['auth:sanctum'])->group(function () {
        Route::get('user', function (Request $request) {
            return new UserResource($request->user());
        });

        // Token management
        Route::get('tokens', [TokenController::class, 'index']);
        Route::post('tokens', [TokenController::class, 'store'])->middleware('idempotency');
        Route::delete('tokens/{id}', [TokenController::class, 'destroy']);

        // Webhooks
        Route::get('webhooks', [WebhookController::class, 'index']);
        Route::post('webhooks', [WebhookController::class, 'store']);
        Route::get('webhooks/{webhook}', [WebhookController::class, 'show']);
        Route::put('webhooks/{webhook}', [WebhookController::class, 'update']);
        Route::delete('webhooks/{webhook}', [WebhookController::class, 'destroy']);
        Route::get('webhooks/{webhook}/deliveries', [WebhookController::class, 'deliveries']);

        // Billing Profiles
        Route::get('billing-profiles', [BillingProfileController::class, 'index']);
        Route::post('billing-profiles', [BillingProfileController::class, 'store'])->middleware('idempotency');
        Route::get('billing-profiles/{billingProfile}', [BillingProfileController::class, 'show']);
        Route::put('billing-profiles/{billingProfile}', [BillingProfileController::class, 'update']);
        Route::delete('billing-profiles/{billingProfile}', [BillingProfileController::class, 'destroy']);
        Route::post('billing-profiles/{id}/restore', [BillingProfileController::class, 'restore']);

        // Clients
        Route::get('clients', [ClientController::class, 'index']);
        Route::post('clients', [ClientController::class, 'store'])->middleware('idempotency');
        Route::post('clients/import', [ClientController::class, 'import'])->middleware('throttle:10,1');
        Route::get('clients/{client}', [ClientController::class, 'show']);
        Route::put('clients/{client}', [ClientController::class, 'update']);
        Route::delete('clients/{client}', [ClientController::class, 'destroy']);
        Route::post('clients/{id}/restore', [ClientController::class, 'restore']);
        Route::get('clients/{client}/projects', [ClientController::class, 'projects']);
        Route::get('clients/{client}/payments', [ClientController::class, 'payments']);
        Route::get('clients/{client}/activities', [ClientController::class, 'activities']);
        Route::post('clients/{client}/tags', [ClientController::class, 'attachTags']);
        Route::post('clients/{client}/logo', [ClientController::class, 'uploadLogo']);
        Route::delete('clients/{client}/logo', [ClientController::class, 'deleteLogo']);

        // Projects
        Route::get('projects', [ProjectController::class, 'index']);
        Route::post('projects', [ProjectController::class, 'store'])->middleware('idempotency');
        Route::post('projects/bulk-status', [ProjectController::class, 'bulkStatusUpdate'])->middleware('throttle:10,1');
        Route::get('projects/{project}', [ProjectController::class, 'show']);
        Route::put('projects/{project}', [ProjectController::class, 'update']);
        Route::delete('projects/{project}', [ProjectController::class, 'destroy']);
        Route::post('projects/{id}/restore', [ProjectController::class, 'restore']);
        Route::put('projects/{project}/status', [ProjectController::class, 'updateStatus']);
        Route::get('projects/{project}/tasks', [ProjectController::class, 'tasks']);
        Route::post('projects/{project}/team', [ProjectController::class, 'addTeamMember']);
        Route::delete('projects/{project}/team/{user}', [ProjectController::class, 'removeTeamMember']);
        Route::get('projects/{project}/activities', [ProjectController::class, 'activities']);
        Route::post('projects/{project}/tags', [ProjectController::class, 'attachTags']);
        Route::post('projects/{project}/logo', [ProjectController::class, 'uploadLogo']);
        Route::delete('projects/{project}/logo', [ProjectController::class, 'deleteLogo']);

        // Invoices
        Route::get('invoices', [InvoiceController::class, 'index']);
        Route::get('projects/{project}/invoices', [InvoiceController::class, 'indexByProject']);
        Route::post('projects/{project}/invoices', [InvoiceController::class, 'store'])->middleware('idempotency');

        // Invoice Reports (must be before dynamic routes)
        Route::middleware('throttle:reports')->group(function () {
            Route::get('invoices/summary', [InvoiceReportsController::class, 'summary'])->name('api.v1.invoices.summary');
            Route::get('invoices/outstanding', [InvoiceReportsController::class, 'outstanding'])->name('api.v1.invoices.outstanding');
            Route::get('invoices/overdue', [InvoiceReportsController::class, 'overdue'])->name('api.v1.invoices.overdue');
        });

        Route::get('invoices/{invoice}', [InvoiceController::class, 'show']);
        Route::put('invoices/{invoice}', [InvoiceController::class, 'update']);
        Route::delete('invoices/{invoice}', [InvoiceController::class, 'destroy']);
        Route::put('invoices/{invoice}/status', [InvoiceController::class, 'updateStatus']);

        // Invoice Items
        Route::post('invoices/{invoice}/items', [InvoiceItemController::class, 'store']);
        Route::put('invoice-items/{invoiceItem}', [InvoiceItemController::class, 'update']);
        Route::delete('invoice-items/{invoiceItem}', [InvoiceItemController::class, 'destroy']);

        // Payments
        Route::get('projects/{project}/payments', [PaymentController::class, 'index']);
        Route::post('projects/{project}/payments', [PaymentController::class, 'store'])->middleware('idempotency');
        Route::get('payments/{payment}', [PaymentController::class, 'show']);
        Route::put('payments/{payment}', [PaymentController::class, 'update']);
        Route::delete('payments/{payment}', [PaymentController::class, 'destroy']);

        Route::middleware('throttle:reports')->group(function () {
            // Financial Reports (existing)
            Route::get('reports/financials/monthly', [FinancialReportController::class, 'monthly']);
            Route::get('reports/financials/outstanding', [FinancialReportController::class, 'outstanding']);
            Route::get('reports/financials/summary', [FinancialReportController::class, 'summary']);

            // Reports (Phase 6)
            Route::get('reports/summary', [ReportController::class, 'summary']);
            Route::get('reports/financials/by-client', [ReportController::class, 'financialsByClient']);
            Route::get('reports/tasks/completion-rate', [ReportController::class, 'taskCompletionRate']);
        });

        // Activities (read-only)
        Route::get('activities', [ActivityController::class, 'index']);
        Route::get('activities/{activity}', [ActivityController::class, 'show']);

        // Tags
        Route::get('tags', [TagController::class, 'index']);
        Route::post('tags', [TagController::class, 'store']);
        Route::get('tags/{tag}', [TagController::class, 'show']);
        Route::put('tags/{tag}', [TagController::class, 'update']);
        Route::delete('tags/{tag}', [TagController::class, 'destroy']);

        // Task views
        Route::get('tasks/views/inbox', [TaskController::class, 'inbox']);
        Route::get('tasks/views/today', [TaskController::class, 'today']);
        Route::get('tasks/views/upcoming', [TaskController::class, 'upcoming']);
        Route::get('tasks/views/overdue', [TaskController::class, 'overdue']);
        Route::get('tasks/views/completed', [TaskController::class, 'completed']);
        Route::get('tasks/views/no-project', [TaskController::class, 'noProject']);
        Route::get('tasks/views/by-project', [TaskController::class, 'byProject']);

        // Tasks
        Route::get('tasks', [TaskController::class, 'index']);
        Route::post('tasks', [TaskController::class, 'store'])->middleware('idempotency');
        Route::post('tasks/bulk-update', [TaskController::class, 'bulkUpdate'])->middleware('throttle:10,1');
        Route::post('tasks/bulk-complete', [TaskController::class, 'bulkComplete'])->middleware('throttle:10,1');
        Route::get('tasks/{task}', [TaskController::class, 'show']);
        Route::put('tasks/{task}', [TaskController::class, 'update']);
        Route::delete('tasks/{task}', [TaskController::class, 'destroy']);
        Route::post('tasks/{id}/restore', [TaskController::class, 'restore']);
        Route::put('tasks/{task}/complete', [TaskController::class, 'complete']);
        Route::put('tasks/{task}/reopen', [TaskController::class, 'reopen']);
        Route::put('tasks/{task}/status', [TaskController::class, 'updateStatus']);
        Route::put('tasks/{task}/priority', [TaskController::class, 'updatePriority']);
    });
});
