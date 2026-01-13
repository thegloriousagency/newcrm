<?php

namespace App\Policies;

use App\Domain\Project\Models\Payment;
use App\Domain\Project\Models\Project;
use App\Models\User;
use Illuminate\Support\Facades\Gate;

class PaymentPolicy
{
    /**
     * Determine if the user can view any payments.
     */
    public function viewAny(User $user): bool
    {
        return true;
    }

    /**
     * Determine if the user can view the payment.
     */
    public function view(User $user, Payment $payment): bool
    {
        // User can view payment if they can view the parent project
        return Gate::allows('view', $payment->project);
    }

    /**
     * Determine if the user can create payments for a project.
     */
    public function create(User $user, Project $project): bool
    {
        // User can create payment if they can view/update the project
        return Gate::allows('view', $project);
    }

    /**
     * Determine if the user can update the payment.
     */
    public function update(User $user, Payment $payment): bool
    {
        return Gate::allows('view', $payment->project);
    }

    /**
     * Determine if the user can delete the payment.
     */
    public function delete(User $user, Payment $payment): bool
    {
        return Gate::allows('view', $payment->project);
    }
}
