<?php

namespace App\Http\Controllers\Api\V1;

use App\Domain\Client\Models\Client;
use App\Domain\Project\Models\Payment;
use App\Domain\Shared\Enums\TaskStatus;
use App\Domain\Task\Models\Task;
use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class ReportController extends Controller
{
    public function summary(Request $request)
    {
        $user = $request->user();

        // Date range filters
        $from = $request->input('from');
        $to = $request->input('to');

        // Payments query
        $paymentsQuery = Payment::query()
            ->whereHas('project', function ($q) use ($user) {
                $q->accessibleTo($user);
            });

        if ($from) {
            $paymentsQuery->whereDate('payment_date', '>=', $from);
        }
        if ($to) {
            $paymentsQuery->whereDate('payment_date', '<=', $to);
        }

        $totalRevenue = $paymentsQuery->sum('amount');
        $paymentCount = $paymentsQuery->count();

        // Projects query
        $projectsQuery = \App\Domain\Project\Models\Project::query()->accessibleTo($user);

        if ($from) {
            $projectsQuery->whereDate('created_at', '>=', $from);
        }
        if ($to) {
            $projectsQuery->whereDate('created_at', '<=', $to);
        }

        $projectCount = $projectsQuery->count();

        // Tasks query
        $tasksQuery = Task::query()->where('user_id', $user->id);

        if ($from) {
            $tasksQuery->whereDate('created_at', '>=', $from);
        }
        if ($to) {
            $tasksQuery->whereDate('created_at', '<=', $to);
        }

        $taskCount = $tasksQuery->count();
        $completedTaskCount = (clone $tasksQuery)->where('status', TaskStatus::COMPLETED)->count();

        // Clients query
        $clientsQuery = Client::query()->accessibleTo($user);

        if ($from) {
            $clientsQuery->whereDate('created_at', '>=', $from);
        }
        if ($to) {
            $clientsQuery->whereDate('created_at', '<=', $to);
        }

        $clientCount = $clientsQuery->count();

        return response()->json([
            'summary' => [
                'total_revenue' => (float) $totalRevenue,
                'payment_count' => $paymentCount,
                'project_count' => $projectCount,
                'client_count' => $clientCount,
                'task_count' => $taskCount,
                'completed_task_count' => $completedTaskCount,
            ],
            'filters' => [
                'from' => $from,
                'to' => $to,
            ],
        ]);
    }

    public function financialsByClient(Request $request)
    {
        $user = $request->user();

        $from = $request->input('from');
        $to = $request->input('to');

        $query = Client::query()
            ->accessibleTo($user)
            ->withSum(['projects as total_budget' => function ($q) {
                $q->select(DB::raw('COALESCE(SUM(budget), 0)'));
            }], 'budget')
            ->withSum(['projects.payments as total_paid' => function ($q) use ($from, $to) {
                if ($from) {
                    $q->whereDate('payment_date', '>=', $from);
                }
                if ($to) {
                    $q->whereDate('payment_date', '<=', $to);
                }
            }], 'amount')
            ->withCount('projects')
            ->having('projects_count', '>', 0)
            ->orderByDesc('total_paid');

        $perPage = (int) $request->input('per_page', 15);
        $perPage = max(1, min($perPage, 100));

        $clients = $query->paginate($perPage);

        return response()->json([
            'data' => $clients->map(function ($client) {
                $totalPaid = (float) ($client->total_paid ?? 0);
                $totalBudget = (float) ($client->total_budget ?? 0);
                $outstandingBalance = $totalBudget - $totalPaid;

                return [
                    'client_id' => $client->id,
                    'client_name' => $client->name,
                    'projects_count' => $client->projects_count,
                    'total_budget' => $totalBudget,
                    'total_paid' => $totalPaid,
                    'outstanding_balance' => $outstandingBalance,
                    'payment_progress' => $totalBudget > 0
                        ? round(($totalPaid / $totalBudget) * 100, 2)
                        : 0,
                ];
            }),
            'links' => $clients->links(),
            'meta' => [
                'current_page' => $clients->currentPage(),
                'from' => $clients->firstItem(),
                'last_page' => $clients->lastPage(),
                'per_page' => $clients->perPage(),
                'to' => $clients->lastItem(),
                'total' => $clients->total(),
            ],
        ]);
    }

    public function taskCompletionRate(Request $request)
    {
        $user = $request->user();

        $from = $request->input('from');
        $to = $request->input('to');

        $query = Task::query()->where('user_id', $user->id);

        if ($from) {
            $query->whereDate('created_at', '>=', $from);
        }
        if ($to) {
            $query->whereDate('created_at', '<=', $to);
        }

        $totalTasks = $query->count();
        $completedTasks = (clone $query)->where('status', TaskStatus::COMPLETED)->count();
        $overdueTasks = (clone $query)->overdue()->count();

        $completionRate = $totalTasks > 0
            ? round(($completedTasks / $totalTasks) * 100, 2)
            : 0;

        // Group by status
        $byStatus = (clone $query)
            ->select('status', DB::raw('COUNT(*) as count'))
            ->groupBy('status')
            ->get()
            ->map(function ($item) {
                return [
                    'status' => $item->status->value ?? $item->status,
                    'count' => $item->count,
                ];
            });

        // Group by priority
        $byPriority = (clone $query)
            ->select('priority', DB::raw('COUNT(*) as count'))
            ->groupBy('priority')
            ->get()
            ->map(function ($item) {
                return [
                    'priority' => $item->priority->value ?? $item->priority,
                    'count' => $item->count,
                ];
            });

        return response()->json([
            'summary' => [
                'total_tasks' => $totalTasks,
                'completed_tasks' => $completedTasks,
                'overdue_tasks' => $overdueTasks,
                'completion_rate' => $completionRate,
            ],
            'by_status' => $byStatus,
            'by_priority' => $byPriority,
            'filters' => [
                'from' => $from,
                'to' => $to,
            ],
        ]);
    }
}
