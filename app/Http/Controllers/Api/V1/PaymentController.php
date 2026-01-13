<?php

namespace App\Http\Controllers\Api\V1;

use App\Domain\Project\Models\Payment;
use App\Domain\Project\Models\Project;
use App\Events\PaymentReceived;
use App\Http\Controllers\Controller;
use App\Http\Requests\Payment\StorePaymentRequest;
use App\Http\Requests\Payment\UpdatePaymentRequest;
use App\Http\Resources\PaymentResource;
use Illuminate\Http\Request;

class PaymentController extends Controller
{
    public function index(Request $request, Project $project)
    {
        $this->authorize('view', $project);

        $query = $project->payments()->with('receivedBy');

        // Date range filters
        if ($request->filled('from')) {
            $query->whereDate('payment_date', '>=', $request->input('from'));
        }

        if ($request->filled('to')) {
            $query->whereDate('payment_date', '<=', $request->input('to'));
        }

        // Amount filters
        if ($request->filled('min_amount')) {
            $query->where('amount', '>=', (float) $request->input('min_amount'));
        }

        if ($request->filled('max_amount')) {
            $query->where('amount', '<=', (float) $request->input('max_amount'));
        }

        // Payment method filter
        if ($request->filled('method')) {
            $query->where('payment_method', $request->input('method'));
        }

        // Search filter
        if ($request->filled('search')) {
            $search = $request->input('search');
            $query->where(function ($q) use ($search) {
                $q->where('reference_number', 'like', "%{$search}%")
                    ->orWhere('notes', 'like', "%{$search}%");
            });
        }

        // Validate and clamp per_page parameter
        $perPage = $request->input('per_page', 15);
        $perPage = is_numeric($perPage) ? (int) $perPage : 15;
        $perPage = max(1, min(100, $perPage)); // Clamp between 1 and 100

        $payments = $query->orderByDesc('payment_date')->paginate($perPage);

        return PaymentResource::collection($payments);
    }

    public function store(StorePaymentRequest $request, Project $project)
    {
        $this->authorize('create', [Payment::class, $project]);

        $payment = $project->payments()->create($request->validated());
        $payment->load('receivedBy');

        // Dispatch webhook event
        event(new PaymentReceived($payment));

        return (new PaymentResource($payment))
            ->response()
            ->setStatusCode(201);
    }

    public function show(Payment $payment)
    {
        $this->authorize('view', $payment);

        $payment->load(['receivedBy', 'project']);

        return new PaymentResource($payment);
    }

    public function update(UpdatePaymentRequest $request, Payment $payment)
    {
        $this->authorize('update', $payment);

        $payment->update($request->validated());
        $payment->load('receivedBy');

        return new PaymentResource($payment);
    }

    public function destroy(Payment $payment)
    {
        $this->authorize('delete', $payment);

        $payment->delete();

        return response()->json([
            'success' => true,
            'message' => 'Payment deleted successfully.',
        ]);
    }
}
