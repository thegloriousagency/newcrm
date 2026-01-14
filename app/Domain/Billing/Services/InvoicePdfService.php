<?php

namespace App\Domain\Billing\Services;

use App\Domain\Billing\Models\Invoice;
use App\Domain\Billing\Models\InvoiceDocument;
use App\Domain\Billing\ViewModels\InvoicePdfViewModel;
use App\Models\User;
use Illuminate\Support\Facades\Config;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\ValidationException;
use Spatie\Browsershot\Browsershot;
use Symfony\Component\Process\Exception\ProcessFailedException;

class InvoicePdfService
{
    protected array $config = [
        'enabled' => false,
        'mode' => 'shared',
        'disk' => 'private',
        'queue' => 'default',
        'timeout' => 60,
        'pdf' => [
            'format' => 'A4',
            'margins' => [
                'top' => 15,
                'right' => 15,
                'bottom' => 15,
                'left' => 15,
            ],
        ],
        'browser' => [
            'no_sandbox' => false,
            'disable_gpu' => false,
        ],
        'path_template' => 'invoices/{billing_profile_id}/{year}/{invoice_number}/v{version}.pdf',
    ];

    public function __construct()
    {
        $loadedConfig = config('invoice_pdf');
        if ($loadedConfig) {
            // Merge the loaded config with defaults recursively
            $this->config = array_replace_recursive($this->config, $loadedConfig);
        }
    }

    /**
     * Render invoice HTML for PDF generation
     *
     * @param Invoice $invoice
     * @return string
     */
    public function renderHtml(Invoice $invoice): string
    {
        $invoice->load([
            'items',
            'billingProfile',
            'client',
            'project',
        ]);

        $viewModel = new InvoicePdfViewModel($invoice);

        return view('invoices.pdf.default', [
            'viewModel' => $viewModel,
        ])->render();
    }

    /**
     * Generate PDF for an invoice
     *
     * @param Invoice $invoice
     * @param User|null $user
     * @return InvoiceDocument
     * @throws ValidationException
     * @throws PdfGenerationDisabledException
     */
    public function generate(Invoice $invoice, ?User $user = null): InvoiceDocument
    {
        // Validate invoice status
        if ($invoice->isDraft()) {
            throw ValidationException::withMessages([
                'invoice' => 'PDF cannot be generated for draft invoices.',
            ]);
        }

        // Check if PDF generation is enabled
        if (!$this->config['enabled']) {
            throw new PdfGenerationDisabledException('PDF generation is disabled for this environment.');
        }

        // Handle queuing for VPS mode
        if ($this->shouldQueue()) {
            return $this->queueDispatch($invoice, $user);
        }

        // Load required relationships
        $invoice->load(['billingProfile']);

        // Determine next version number
        $nextVersion = $this->nextPdfVersion($invoice);

        // Generate file path
        $filePath = $this->generateFilePath($invoice, $nextVersion);

        // Ensure directory exists
        Storage::disk($this->config['disk'])->makeDirectory(dirname($filePath));

        try {
            // Generate PDF using Browsershot
            $pdfContent = $this->generatePdf($invoice);
            
            // Store PDF file
            Storage::disk($this->config['disk'])->put($filePath, $pdfContent);
            
            // Compute SHA256 checksum
            $sha256 = hash('sha256', $pdfContent);

            // Create invoice document record
            $document = InvoiceDocument::create([
                'invoice_id' => $invoice->id,
                'type' => 'pdf',
                'version' => $nextVersion,
                'disk' => $this->config['disk'],
                'path' => $filePath,
                'sha256' => $sha256,
                'generated_by' => $user?->id,
            ]);

            // Log activity
            $invoice->activities()->create([
                'type' => 'pdf_generated',
                'causer_id' => $user?->id,
                'description' => "PDF version {$nextVersion} generated",
                'properties' => [
                    'document_id' => $document->id,
                    'version' => $nextVersion,
                    'file_size' => $document->getFileSize(),
                ],
            ]);

            return $document;

        } catch (\Exception $e) {
            // Clean up failed file if it was created
            if (isset($filePath) && Storage::disk($this->config['disk'])->exists($filePath)) {
                Storage::disk($this->config['disk'])->delete($filePath);
            }
            
            throw $e;
        }
    }

    /**
     * Dispatch PDF generation job for queued processing
     */
    protected function queueDispatch(Invoice $invoice, ?User $user = null): InvoiceDocument
    {
        \Illuminate\Support\Facades\Bus::dispatch(new \App\Jobs\GenerateInvoicePdfJob($invoice, $user));
        
        // Return a placeholder document that will be updated by the job
        return new InvoiceDocument([
            'invoice_id' => $invoice->id,
            'type' => 'pdf',
            'version' => $this->nextPdfVersion($invoice),
            'disk' => $this->config['disk'],
            'path' => '',
            'sha256' => '',
            'generated_by' => $user?->id,
        ]);
    }

    /**
     * Generate PDF content using Browsershot
     *
     * @param Invoice $invoice
     * @return string
     */
    protected function generatePdf(Invoice $invoice): string
    {
        $html = $this->renderHtml($invoice);
        
        $browsershot = Browsershot::html($html)
            ->format($this->config['pdf']['format'])
            ->paperSize(210, 297, 'mm') // A4 size in mm
            ->margins(
                $this->config['pdf']['margins']['top'],
                $this->config['pdf']['margins']['right'],
                $this->config['pdf']['margins']['bottom'],
                $this->config['pdf']['margins']['left']
            )
            ->timeout($this->config['timeout'])
            ->showBackground()
            ->ignoreHttpsErrors();

        // Apply browser-specific settings
        if ($this->config['browser']['no_sandbox']) {
            $browsershot->noSandbox();
        }

        if ($this->config['browser']['disable_gpu']) {
            $browsershot->addChromiumArguments(['--disable-gpu']);
        }

        try {
            return $browsershot->pdf();
        } catch (ProcessFailedException $e) {
            throw new PdfGenerationException(
                'PDF generation failed: ' . $e->getMessage(),
                0,
                $e
            );
        }
    }

    /**
     * Determine the next PDF version number
     *
     * @param Invoice $invoice
     * @return int
     */
    protected function nextPdfVersion(Invoice $invoice): int
    {
        $latest = InvoiceDocument::pdf()
            ->forInvoice($invoice)
            ->orderByDesc('version')
            ->first();

        return ($latest?->version ?? 0) + 1;
    }

    /**
     * Generate file path for PDF storage
     *
     * @param Invoice $invoice
     * @param int $version
     * @return string
     */
    protected function generateFilePath(Invoice $invoice, int $version): string
    {
        $template = $this->config['path_template'];
        
        $replacements = [
            '{billing_profile_id}' => $invoice->billing_profile_id,
            '{year}' => $invoice->issue_date?->year ?? now()->year,
            '{invoice_number}' => $invoice->number,
            '{version}' => $version,
        ];

        return str_replace(
            array_keys($replacements),
            array_values($replacements),
            $template
        );
    }

    /**
     * Check if PDF generation is available for the current environment
     *
     * @return bool
     */
    public function isAvailable(): bool
    {
        return $this->config['enabled'];
    }

    /**
     * Get the current PDF generation mode
     *
     * @return string
     */
    public function getMode(): string
    {
        return $this->config['mode'];
    }

    /**
     * Check if PDF generation should use queue
     *
     * @return bool
     */
    public function shouldQueue(): bool
    {
        return $this->config['mode'] === 'vps';
    }
}

/**
 * Custom exception for PDF generation disabled
 */
class PdfGenerationDisabledException extends \Exception
{
    public function __construct($message = "PDF generation is disabled", $code = 0, \Throwable $previous = null)
    {
        parent::__construct($message, $code, $previous);
    }
}

/**
 * Custom exception for PDF generation failures
 */
class PdfGenerationException extends \Exception
{
    public function __construct($message = "PDF generation failed", $code = 0, \Throwable $previous = null)
    {
        parent::__construct($message, $code, $previous);
    }
}