<?php

namespace App\Http\Controllers\Api\V1;

use App\Domain\Project\Models\Payment;
use App\Domain\Project\Models\Project;
use App\Http\Controllers\Controller;
use App\Http\Resources\PaymentResource;
use App\Http\Resources\ProjectResource;
use Illuminate\Http\Request;

class FinancialReportController extends Controller
{
    public function monthly(Request $request)
    {
        $validated = $request->validate([
            'year' => ['required', 'integer', 'min:2000', 'max:2100'],
            'month' => ['required', 'integer', 'min:1', 'max:12'],
        ]);

        $user = $request->user();
        $accessibleProjectIds = Project::query()->accessibleTo($user)->pluck('id');

        $payments = Payment::with(['project.client', 'receivedBy'])
            ->whereIn('project_id', $accessibleProjectIds)
            ->inMonth($validated['year'], $validated['month'])
            ->orderByDesc('payment_date')
            ->get();

        return response()->json([
            'total_earned' => (float) $payments->sum('amount'),
            'payment_count' => $payments->count(),
            'payments' => PaymentResource::collection($payments),
        ]);
    }

    public function outstanding(Request $request)
    {
        $user = $request->user();

        $projects = Project::query()
            ->accessibleTo($user)
            ->with(['payments', 'client'])
            ->where('budget', '>', 0)
            ->get();

        $projectsWithBalance = $projects->filter(function ($project) {
            return $project->outstanding_balance > 0;
        });

        return response()->json([
            'total_outstanding' => (float) $projectsWithBalance->sum('outstanding_balance'),
            'projects' => ProjectResource::collection($projectsWithBalance),
        ]);
    }

    public function summary(Request $request)
    {
        $user = $request->user();
        $accessibleProjectIds = Project::query()->accessibleTo($user)->pluck('id');

        $projects = Project::query()
            ->accessibleTo($user)
            ->withSum('payments', 'amount')
            ->get();

        $totalContractValue = (float) $projects->sum(function ($project) {
            return (float) ($project->budget ?? 0);
        });

        $totalRevenue = (float) Payment::whereIn('project_id', $accessibleProjectIds)->sum('amount');

        $totalOutstanding = (float) $projects->sum(function ($project) {
            $budget = (float) ($project->budget ?? 0);
            $paid = (float) ($project->payments_sum_amount ?? 0);

            return max(0, $budget - $paid);
        });

        return response()->json([
            'total_revenue' => $totalRevenue,
            'total_outstanding' => $totalOutstanding,
            'total_contract_value' => $totalContractValue,
        ]);
    }
}
