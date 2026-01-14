<?php

namespace App\Policies;

use App\Domain\Billing\Models\Invoice;
use App\Models\User;
use Illuminate\Auth\Access\Response;

class InvoicePolicy
{
    /**
     * Determine whether the user can view any models.
     */
    public function viewAny(User $user): bool
    {
        return true;
    }

    /**
     * Determine whether the user can view the model.
     */
    public function view(User $user, Invoice $invoice): bool
    {
        // Can view if: created the invoice, is project manager, or is on project team
        return $user->id === $invoice->created_by
            || $user->id === $invoice->project->project_manager_id
            || $invoice->project->team->contains($user);
    }

    /**
     * Determine whether the user can create models.
     */
    public function create(User $user): bool
    {
        return true;
    }

    /**
     * Determine whether the user can update the model.
     */
    public function update(User $user, Invoice $invoice): bool
    {
        // Can only update draft invoices
        if (! $invoice->isDraft()) {
            return false;
        }

        // Must have access to the invoice
        return $user->id === $invoice->created_by
            || $user->id === $invoice->project->project_manager_id
            || $invoice->project->team->contains($user);
    }

    /**
     * Determine whether the user can delete the model.
     */
    public function delete(User $user, Invoice $invoice): bool
    {
        // Can only delete draft invoices
        if (! $invoice->isDraft()) {
            return false;
        }

        return $user->id === $invoice->created_by
            || $user->id === $invoice->project->project_manager_id;
    }

    /**
     * Determine whether the user can restore the model.
     */
    public function restore(User $user, Invoice $invoice): bool
    {
        return $user->id === $invoice->created_by
            || $user->id === $invoice->project->project_manager_id;
    }

    /**
     * Determine whether the user can permanently delete the model.
     */
    public function forceDelete(User $user, Invoice $invoice): bool
    {
        return false;
    }

    /**
     * Determine whether the user can add items to the invoice.
     */
    public function addItems(User $user, Invoice $invoice): bool
    {
        return $user->id === $invoice->created_by
            || $user->id === $invoice->project->project_manager_id
            || $invoice->project->team->contains($user);
    }

    /**
     * Determine whether the user can issue the invoice.
     */
    public function issue(User $user, Invoice $invoice): bool
    {
        // Check user permissions only, state validation happens in service layer
        return $user->id === $invoice->created_by
            || $user->id === $invoice->project->project_manager_id
            || $invoice->project->team->contains($user);
    }

    /**
     * Determine whether the user can void the invoice.
     */
    public function void(User $user, Invoice $invoice): bool
    {
        // Check user permissions only, state validation happens in service layer
        return $user->id === $invoice->created_by
            || $user->id === $invoice->project->project_manager_id;
    }

    /**
     * Determine whether the user can mark the invoice as paid.
     */
    public function markPaid(User $user, Invoice $invoice): bool
    {
        // Check user permissions only, state validation happens in service layer
        return $user->id === $invoice->created_by
            || $user->id === $invoice->project->project_manager_id;
    }
}
