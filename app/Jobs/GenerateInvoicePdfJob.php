<?php

namespace App\Jobs;

use App\Domain\Billing\Models\Invoice;
use App\Domain\Billing\Services\InvoicePdfService;
use App\Models\User;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Illuminate\Validation\ValidationException;

class GenerateInvoicePdfJob implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    public Invoice $invoice;
    public ?User $user;

    /**
     * The number of times the job may be attempted.
     */
    public int $tries = 3;

    /**
     * The number of seconds to wait before retrying the job.
     */
    public int $retryAfter = 60;

    /**
     * Create a new job instance.
     */
    public function __construct(Invoice $invoice, ?User $user = null)
    {
        $this->invoice = $invoice;
        $this->user = $user;
        
        // Set queue based on configuration
        $this->onQueue(config('invoice_pdf.queue', 'default'));
    }

    /**
     * Execute the job.
     */
    public function handle(InvoicePdfService $pdfService): void
    {
        try {
            // Check if PDF generation is still enabled
            if (!$pdfService->isAvailable()) {
                $this->fail(new \Exception('PDF generation is disabled'));
                return;
            }

            // Check if invoice is still valid for PDF generation
            if ($this->invoice->isDraft()) {
                $this->fail(ValidationException::withMessages([
                    'invoice' => 'PDF cannot be generated for draft invoices.',
                ]));
                return;
            }

            // Generate the PDF
            $pdfService->generate($this->invoice, $this->user);

        } catch (ValidationException $e) {
            // Validation errors are not retryable
            $this->fail($e);
        } catch (\Exception $e) {
            // Other exceptions are retryable
            if ($this->attempts() < $this->tries) {
                $this->release($this->retryAfter);
                return;
            }
            
            $this->fail($e);
        }
    }

    /**
     * Handle a job failure.
     */
    public function failed(\Throwable $exception): void
    {
        // Log the failure
        \Log::error('Invoice PDF generation failed', [
            'invoice_id' => $this->invoice->id,
            'user_id' => $this->user?->id,
            'error' => $exception->getMessage(),
            'attempts' => $this->attempts(),
        ]);

        // Create an activity log for the failure
        $this->invoice->activities()->create([
            'type' => 'pdf_generation_failed',
            'causer_id' => $this->user?->id,
            'description' => 'PDF generation failed: ' . $exception->getMessage(),
            'properties' => [
                'attempts' => $this->attempts(),
                'error' => $exception->getMessage(),
            ],
        ]);
    }

    /**
     * Get the tags that should be assigned to the job.
     */
    public function tags(): array
    {
        return [
            'invoice-pdf',
            'invoice:' . $this->invoice->id,
            'version:' . ($this->invoice->latestPdf()?->version + 1 ?? 1),
        ];
    }

    /**
     * Get the display name for the job.
     */
    public function displayName(): string
    {
        return 'Generate Invoice PDF';
    }

    /**
     * Get the description for the job.
     */
    public function description(): string
    {
        return "Generate PDF for invoice {$this->invoice->number}";
    }
}