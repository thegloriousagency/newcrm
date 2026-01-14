<?php

namespace App\Domain\Billing\Models;

use App\Domain\Billing\Models\InvoiceDocument;
use App\Domain\Client\Models\Client;
use App\Domain\Project\Models\Project;
use App\Domain\Shared\Enums\Currency;
use App\Domain\Shared\Enums\InvoiceStatus;
use App\Domain\Shared\Models\Activity;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\MorphMany;
use Illuminate\Database\Eloquent\SoftDeletes;

class Invoice extends Model
{
    use HasFactory;
    use SoftDeletes;

    /**
     * Create a new factory instance for the model.
     */
    protected static function newFactory()
    {
        return \Database\Factories\InvoiceFactory::new();
    }

    protected $fillable = [
        'project_id',
        'client_id',
        'billing_profile_id',
        'number',
        'status',
        'currency',
        'issue_date',
        'due_date',
        'notes',
        'client_message',
        'subtotal',
        'tax_total',
        'tax_rate',
        'tax_label',
        'total',
        'balance_due',
        'created_by',
        'updated_by',
    ];

    protected $casts = [
        'status' => InvoiceStatus::class,
        'currency' => Currency::class,
        'issue_date' => 'date',
        'due_date' => 'date',
        'subtotal' => 'decimal:2',
        'tax_total' => 'decimal:2',
        'tax_rate' => 'decimal:3',
        'total' => 'decimal:2',
        'balance_due' => 'decimal:2',
    ];

    protected static function boot()
    {
        parent::boot();

        static::creating(function ($invoice) {
            if (auth()->check()) {
                $invoice->created_by = auth()->id();
            }
            if (!$invoice->status) {
                $invoice->status = InvoiceStatus::DRAFT;
            }
            if (!$invoice->balance_due && $invoice->total) {
                $invoice->balance_due = $invoice->total;
            }
        });

        static::updating(function ($invoice) {
            if (auth()->check()) {
                $invoice->updated_by = auth()->id();
            }
        });
    }

    public function project(): BelongsTo
    {
        return $this->belongsTo(Project::class);
    }

    public function client(): BelongsTo
    {
        return $this->belongsTo(Client::class);
    }

    public function billingProfile(): BelongsTo
    {
        return $this->belongsTo(BillingProfile::class);
    }

    public function items(): HasMany
    {
        return $this->hasMany(InvoiceItem::class)->orderBy('sort_order');
    }

    public function documents(): HasMany
    {
        return $this->hasMany(InvoiceDocument::class);
    }

    public function pdfDocuments(): HasMany
    {
        return $this->documents()->where('type', 'pdf');
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function updater(): BelongsTo
    {
        return $this->belongsTo(User::class, 'updated_by');
    }

    public function activities(): MorphMany
    {
        return $this->morphMany(Activity::class, 'subject');
    }

    public function isDraft(): bool
    {
        return $this->status === InvoiceStatus::DRAFT;
    }

    public function isIssued(): bool
    {
        return $this->status === InvoiceStatus::ISSUED;
    }

    public function isPaid(): bool
    {
        return $this->status === InvoiceStatus::PAID;
    }

    public function isVoid(): bool
    {
        return $this->status === InvoiceStatus::VOID;
    }

    public function isEditable(): bool
    {
        return $this->isDraft();
    }

    public function isOverdue(): bool
    {
        return $this->status === InvoiceStatus::ISSUED
            && $this->due_date
            && $this->due_date->isPast()
            && $this->balance_due > 0;
    }

    /**
     * Scope a query to only include draft invoices.
     */
    public function scopeDraft($query)
    {
        return $query->where('status', InvoiceStatus::DRAFT);
    }

    /**
     * Scope a query to only include issued invoices.
     */
    public function scopeIssued($query)
    {
        return $query->where('status', InvoiceStatus::ISSUED);
    }

    /**
     * Scope a query to only include paid invoices.
     */
    public function scopePaid($query)
    {
        return $query->where('status', InvoiceStatus::PAID);
    }

    /**
     * Scope a query to only include void invoices.
     */
    public function scopeVoid($query)
    {
        return $query->where('status', InvoiceStatus::VOID);
    }

    /**
     * Scope a query to only include outstanding invoices.
     * Outstanding = issued with balance_due > 0
     */
    public function scopeOutstanding($query)
    {
        return $query->where('status', InvoiceStatus::ISSUED)
            ->where('balance_due', '>', 0);
    }

    /**
     * Scope a query to only include overdue invoices.
     * Overdue = issued with balance_due > 0 and due_date in the past
     */
    public function scopeOverdue($query)
    {
        return $query->where('status', InvoiceStatus::ISSUED)
            ->where('balance_due', '>', 0)
            ->whereNotNull('due_date')
            ->whereDate('due_date', '<', now()->startOfDay());
    }

    /**
     * Get the latest PDF document for this invoice
     */
    public function latestPdf(): ?InvoiceDocument
    {
        return $this->pdfDocuments()
            ->orderByDesc('version')
            ->first();
    }

    /**
     * Get all PDF documents for this invoice
     */
    public function allPdfs()
    {
        return $this->pdfDocuments()
            ->orderByDesc('version')
            ->get();
    }

    /**
     * Determine the next PDF version number
     */
    public function nextPdfVersion(): int
    {
        $latest = $this->latestPdf();
        return ($latest?->version ?? 0) + 1;
    }

    /**
     * Check if this invoice has any PDF documents
     */
    public function hasPdf(): bool
    {
        return $this->pdfDocuments()->exists();
    }

    /**
     * Check if PDF generation is available for this invoice
     */
    public function canGeneratePdf(): bool
    {
        return !$this->isDraft() && config('invoice_pdf.enabled', false);
    }

    /**
     * Get the download URL for the latest PDF
     */
    public function getPdfDownloadUrl(): ?string
    {
        $latestPdf = $this->latestPdf();
        return $latestPdf?->getDownloadUrl();
    }
}
