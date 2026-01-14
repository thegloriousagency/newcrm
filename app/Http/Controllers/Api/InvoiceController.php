<?php

namespace App\Http\Controllers\Api;

use App\Domain\Billing\Models\Invoice;
use App\Domain\Billing\Services\InvoiceStateService;
use App\Domain\Project\Models\Project;
use App\Http\Controllers\Controller;
use App\Http\Requests\Invoice\StoreInvoiceRequest;
use App\Http\Requests\Invoice\UpdateInvoiceRequest;
use App\Http\Requests\Invoice\UpdateInvoiceStatusRequest;
use App\Http\Resources\InvoiceResource;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;

class InvoiceController extends Controller
{
    /**
     * Display a listing of invoices for a project.
     */
    public function indexByProject(Request $request, Project $project): AnonymousResourceCollection
    {
        $this->authorize('view', $project);

        $query = $project->invoices()->with(['billingProfile', 'client', 'items']);

        if ($request->has('status')) {
            $query->where('status', $request->input('status'));
        }

        $query->orderBy('created_at', 'desc');

        $perPage = $request->input('per_page', 15);
        $invoices = $query->paginate($perPage);

        return InvoiceResource::collection($invoices);
    }

    /**
     * Display a listing of all invoices (global).
     */
    public function index(Request $request): AnonymousResourceCollection
    {
        $this->authorize('viewAny', Invoice::class);

        $query = Invoice::query()->with(['project', 'billingProfile', 'client']);

        if ($request->has('status')) {
            $query->where('status', $request->input('status'));
        }

        if ($request->has('project_id')) {
            $query->where('project_id', $request->input('project_id'));
        }

        if ($request->has('client_id')) {
            $query->where('client_id', $request->input('client_id'));
        }

        if ($request->has('date_from')) {
            $query->where('issue_date', '>=', $request->input('date_from'));
        }

        if ($request->has('date_to')) {
            $query->where('issue_date', '<=', $request->input('date_to'));
        }

        $query->orderBy('created_at', 'desc');

        $perPage = $request->input('per_page', 15);
        $invoices = $query->paginate($perPage);

        return InvoiceResource::collection($invoices);
    }

    /**
     * Store a newly created invoice for a project.
     */
    public function store(StoreInvoiceRequest $request, Project $project): JsonResponse
    {
        $this->authorize('create', Invoice::class);
        $this->authorize('view', $project);

        $data = $request->validated();
        $data['project_id'] = $project->id;

        // Auto-set client_id from project if not provided
        if (! isset($data['client_id']) && $project->client_id) {
            $data['client_id'] = $project->client_id;
        }

        // Use billing profile's currency if not provided
        if (! isset($data['currency'])) {
            $billingProfile = \App\Domain\Billing\Models\BillingProfile::find($data['billing_profile_id']);
            $data['currency'] = $billingProfile?->default_currency ?? 'CAD';
        }

        $invoice = Invoice::create($data);

        return (new InvoiceResource($invoice->load(['project', 'billingProfile', 'client', 'items'])))
            ->response()
            ->setStatusCode(201);
    }

    /**
     * Display the specified invoice.
     */
    public function show(Invoice $invoice): InvoiceResource
    {
        $this->authorize('view', $invoice);

        return new InvoiceResource($invoice->load(['project', 'billingProfile', 'client', 'items', 'creator', 'updater']));
    }

    /**
     * Update the specified invoice.
     */
    public function update(UpdateInvoiceRequest $request, Invoice $invoice): InvoiceResource
    {
        $this->authorize('update', $invoice);

        $invoice->update($request->validated());

        return new InvoiceResource($invoice->load(['project', 'billingProfile', 'client', 'items']));
    }

    /**
     * Remove the specified invoice.
     */
    public function destroy(Invoice $invoice): JsonResponse
    {
        $this->authorize('delete', $invoice);

        $invoice->delete();

        return response()->json(['message' => 'Invoice deleted successfully'], 200);
    }

    /**
     * Update the status of an invoice (issue, void, mark_paid).
     */
    public function updateStatus(UpdateInvoiceStatusRequest $request, Invoice $invoice, InvoiceStateService $stateService): InvoiceResource
    {
        $action = $request->input('action');

        // Authorize the specific action
        $this->authorize($action === 'mark_paid' ? 'markPaid' : $action, $invoice);

        // Prepare overrides for issue action
        $overrides = [];
        if ($action === 'issue') {
            if ($request->has('issue_date')) {
                $overrides['issue_date'] = $request->input('issue_date');
            }
            if ($request->has('due_date')) {
                $overrides['due_date'] = $request->input('due_date');
            }
        }

        // Execute the state transition
        $invoice = match ($action) {
            'issue' => $stateService->issue($invoice, $overrides),
            'void' => $stateService->void($invoice, $overrides),
            'mark_paid' => $stateService->markPaid($invoice, $overrides),
        };

        return new InvoiceResource($invoice->load(['project', 'billingProfile', 'client', 'items']));
    }
}
