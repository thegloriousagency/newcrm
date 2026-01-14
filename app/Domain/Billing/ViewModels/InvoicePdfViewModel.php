<?php

namespace App\Domain\Billing\ViewModels;

use App\Domain\Billing\Models\Invoice;
use App\Domain\Shared\Enums\Currency;
use Illuminate\Support\Number;

class InvoicePdfViewModel
{
    public Invoice $invoice;

    public function __construct(Invoice $invoice)
    {
        $this->invoice = $invoice;
    }

    /**
     * Get formatted currency symbol based on invoice currency
     */
    public function currencySymbol(): string
    {
        return match ($this->invoice->currency) {
            Currency::USD => '$',
            Currency::CAD => 'C$',
            Currency::EUR => '€',
            Currency::GBP => '£',
            Currency::JPY => '¥',
            Currency::AUD => 'A$',
            default => '$',
        };
    }

    /**
     * Format monetary amount with currency symbol
     */
    public function formatMoney(float $amount): string
    {
        return $this->currencySymbol() . Number::format($amount ?? 0, 2);
    }

    /**
     * Format date for display
     */
    public function formatDate(?\Carbon\Carbon $date): string
    {
        return $date?->format('M d, Y') ?? '—';
    }

    /**
     * Format date in long format
     */
    public function formatDateLong(?\Carbon\Carbon $date): string
    {
        return $date?->format('F j, Y') ?? '—';
    }

    /**
     * Get the issuer (billing profile) details
     */
    public function issuer(): array
    {
        $billingProfile = $this->invoice->billingProfile;

        return [
            'name' => $billingProfile->name ?? '—',
            'legal_name' => $billingProfile->legal_name ?? '—',
            'email' => $billingProfile->email ?? '—',
            'phone' => $billingProfile->phone ?? '—',
            'website' => $billingProfile->website ?? '—',
            'address' => $billingProfile->formatted_address ?? '—',
            'tax_id_label' => $billingProfile->tax_id_label ?? 'Tax ID',
            'tax_id_value' => $billingProfile->tax_id_value ?? '—',
        ];
    }

    /**
     * Get the client details
     */
    public function client(): array
    {
        $client = $this->invoice->client;

        if (!$client) {
            return [
                'name' => '—',
                'email' => '—',
                'phone' => '—',
                'address' => '—',
            ];
        }

        $addressParts = array_filter([
            $client->address,
            $client->city,
            $client->state,
            $client->postal_code,
            $client->country,
        ]);

        return [
            'name' => $client->name ?? '—',
            'email' => $client->email ?? '—',
            'phone' => $client->phone ?? '—',
            'address' => implode(', ', $addressParts) ?: '—',
        ];
    }

    /**
     * Get line items formatted for PDF display
     */
    public function lineItems(): array
    {
        return $this->invoice->items->map(function ($item) {
            $isFixedAmount = $item->isFixedAmount();

            return [
                'description' => $item->description,
                'notes' => $item->notes,
                'quantity' => $isFixedAmount ? null : Number::format($item->quantity ?? 0, 2),
                'unit_price' => $isFixedAmount ? null : $this->formatMoney($item->unit_price ?? 0),
                'total' => $this->formatMoney($item->line_total ?? 0),
                'is_fixed_amount' => $isFixedAmount,
            ];
        })->toArray();
    }

    /**
     * Get financial summary
     */
    public function financialSummary(): array
    {
        $invoice = $this->invoice;

        $taxRatePercentage = $invoice->tax_rate ? Number::format($invoice->tax_rate, 2) : '0.00';

        return [
            'subtotal' => $this->formatMoney($invoice->subtotal ?? 0),
            'tax_label' => $invoice->tax_label ?? 'Tax',
            'tax_rate_percentage' => $taxRatePercentage,
            'tax_total' => $this->formatMoney($invoice->tax_total ?? 0),
            'total' => $this->formatMoney($invoice->total ?? 0),
            'balance_due' => $this->formatMoney($invoice->balance_due ?? 0),
        ];
    }

    /**
     * Get invoice status display text
     */
    public function statusText(): string
    {
        return match ($this->invoice->status->value) {
            'draft' => 'DRAFT',
            'issued' => 'ISSUED',
            'paid' => 'PAID',
            'void' => 'VOID',
            default => strtoupper($this->invoice->status->value),
        };
    }

    /**
     * Get status badge color for PDF
     */
    public function statusColor(): string
    {
        return match ($this->invoice->status->value) {
            'draft' => '#6B7280', // gray
            'issued' => '#3B82F6', // blue
            'paid' => '#10B981', // green
            'void' => '#EF4444', // red
            default => '#6B7280', // gray
        };
    }

    /**
     * Check if invoice is overdue
     */
    public function isOverdue(): bool
    {
        return $this->invoice->isOverdue();
    }

    /**
     * Get overdue status text
     */
    public function overdueText(): string
    {
        if (!$this->isOverdue()) {
            return '';
        }

        $daysOverdue = now()->diffInDays($this->invoice->due_date, false) * -1;

        if ($daysOverdue === 1) {
            return '1 day overdue';
        }

        return "{$daysOverdue} days overdue";
    }

    /**
     * Get project details if available
     */
    public function project(): ?array
    {
        $project = $this->invoice->project;

        if (!$project) {
            return null;
        }

        return [
            'name' => $project->name,
            'code' => $project->code,
            'description' => $project->description,
        ];
    }

    /**
     * Get current date for PDF generation
     */
    public function currentDate(): string
    {
        return now()->format('M d, Y');
    }

    /**
     * Get generation timestamp
     */
    public function generatedAt(): string
    {
        return now()->format('F j, Y \a\t g:i A');
    }

    /**
     * Check if invoice has notes
     */
    public function hasNotes(): bool
    {
        return !empty(trim($this->invoice->notes ?? ''));
    }

    /**
     * Get invoice notes
     */
    public function notes(): string
    {
        return nl2br(e($this->invoice->notes ?? ''));
    }

    /**
     * Check if invoice has client message
     */
    public function hasClientMessage(): bool
    {
        return !empty(trim($this->invoice->client_message ?? ''));
    }

    /**
     * Get client message
     */
    public function clientMessage(): string
    {
        return nl2br(e($this->invoice->client_message ?? ''));
    }
}