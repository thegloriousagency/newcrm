<?php

namespace App\Http\Controllers\Api\V1;

use App\Domain\Billing\Models\Invoice;
use App\Http\Controllers\Controller;
use App\Http\Requests\Invoice\InvoiceReportFilterRequest;
use App\Http\Resources\InvoiceResource;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;

class InvoiceReportsController extends Controller
{
    /**
     * Get invoice summary aggregates.
     */
    public function summary(InvoiceReportFilterRequest $request): JsonResponse
    {
        $this->authorize('viewAny', Invoice::class);

        $query = Invoice::query();
        $this->applyFilters($query, $request);

        // Get totals for issued and paid invoices
        $issuedQuery = clone $query;
        $issuedQuery->whereIn('status', ['issued', 'paid']);

        $total_invoiced = $issuedQuery->sum('total');
        $count_issued = (clone $issuedQuery)->where('status', 'issued')->count();

        // Get totals for paid invoices
        $paidQuery = clone $query;
        $paidQuery->where('status', 'paid');

        $total_paid = $paidQuery->sum('total');
        $count_paid = $paidQuery->count();

        // Get outstanding invoices (issued with balance_due > 0)
        $outstandingQuery = clone $query;
        $outstandingQuery->outstanding();

        $total_outstanding = $outstandingQuery->sum('balance_due');
        $count_outstanding = $outstandingQuery->count();

        // Get overdue invoices
        $overdueQuery = clone $query;
        $overdueQuery->overdue();

        $total_overdue = $overdueQuery->sum('balance_due');
        $count_overdue = $overdueQuery->count();

        return response()->json([
            'data' => [
                'total_invoiced' => number_format($total_invoiced, 2, '.', ''),
                'total_paid' => number_format($total_paid, 2, '.', ''),
                'total_outstanding' => number_format($total_outstanding, 2, '.', ''),
                'total_overdue' => number_format($total_overdue, 2, '.', ''),
                'count_issued' => $count_issued,
                'count_paid' => $count_paid,
                'count_outstanding' => $count_outstanding,
                'count_overdue' => $count_overdue,
            ],
        ]);
    }

    /**
     * Get list of outstanding invoices.
     */
    public function outstanding(InvoiceReportFilterRequest $request): AnonymousResourceCollection
    {
        $this->authorize('viewAny', Invoice::class);

        $query = Invoice::query()
            ->with(['project', 'billingProfile', 'client'])
            ->outstanding();

        $this->applyFilters($query, $request);

        $query->orderBy('due_date', 'asc')
            ->orderBy('issue_date', 'asc');

        $perPage = $request->input('per_page', 15);
        $invoices = $query->paginate($perPage);

        return InvoiceResource::collection($invoices);
    }

    /**
     * Get list of overdue invoices.
     */
    public function overdue(InvoiceReportFilterRequest $request): AnonymousResourceCollection
    {
        $this->authorize('viewAny', Invoice::class);

        $query = Invoice::query()
            ->with(['project', 'billingProfile', 'client'])
            ->overdue();

        $this->applyFilters($query, $request);

        $query->orderBy('due_date', 'asc')
            ->orderBy('issue_date', 'asc');

        $perPage = $request->input('per_page', 15);
        $invoices = $query->paginate($perPage);

        return InvoiceResource::collection($invoices);
    }

    /**
     * Apply common filters to the query.
     */
    protected function applyFilters($query, InvoiceReportFilterRequest $request): void
    {
        if ($request->has('project_id')) {
            $query->where('project_id', $request->input('project_id'));
        }

        if ($request->has('client_id')) {
            $query->where('client_id', $request->input('client_id'));
        }

        if ($request->has('billing_profile_id')) {
            $query->where('billing_profile_id', $request->input('billing_profile_id'));
        }

        if ($request->has('currency')) {
            $query->where('currency', $request->input('currency'));
        }

        if ($request->has('issue_date_from')) {
            $query->whereDate('issue_date', '>=', $request->input('issue_date_from'));
        }

        if ($request->has('issue_date_to')) {
            $query->whereDate('issue_date', '<=', $request->input('issue_date_to'));
        }

        if ($request->has('due_date_from')) {
            $query->whereDate('due_date', '>=', $request->input('due_date_from'));
        }

        if ($request->has('due_date_to')) {
            $query->whereDate('due_date', '<=', $request->input('due_date_to'));
        }
    }
}
