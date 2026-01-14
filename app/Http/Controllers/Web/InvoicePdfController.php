<?php

namespace App\Http\Controllers\Web;

use App\Domain\Billing\Models\Invoice;
use App\Domain\Billing\Models\InvoiceDocument;
use App\Domain\Billing\Services\InvoicePdfService;
use App\Http\Controllers\Controller;
use App\Jobs\GenerateInvoicePdfJob;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\ValidationException;

class InvoicePdfController extends Controller
{
    protected InvoicePdfService $pdfService;

    public function __construct(InvoicePdfService $pdfService)
    {
        $this->pdfService = $pdfService;
    }

    /**
     * Download the latest PDF for an invoice
     *
     * GET /invoices/{invoice}/pdf
     */
    public function download(Request $request, Invoice $invoice, ?int $version = null): Response
    {
        $this->authorize('view', $invoice);

        // Get the specific version or latest PDF
        if ($version) {
            $document = InvoiceDocument::pdf()
                ->forInvoice($invoice)
                ->where('version', $version)
                ->firstOrFail();
        } else {
            $document = $invoice->latestPdf();
        }

        if (!$document) {
            abort(404, 'PDF not found for this invoice');
        }

        // Verify file exists and integrity
        if (!$document->fileExists()) {
            abort(404, 'PDF file not found');
        }

        if (!$document->verifyIntegrity()) {
            abort(500, 'PDF file integrity check failed');
        }

        // Get file content
        $fileContent = Storage::disk($document->disk)->get($document->path);
        $fileName = $this->generateDownloadFilename($invoice, $document->version);

        return response($fileContent, 200, [
            'Content-Type' => 'application/pdf',
            'Content-Disposition' => 'inline; filename="' . $fileName . '"',
            'Content-Length' => strlen($fileContent),
            'Cache-Control' => 'private, max-age=3600',
        ]);
    }

    /**
     * Generate a new PDF version for an invoice
     *
     * POST /invoices/{invoice}/pdf/regenerate
     */
    public function regenerate(Request $request, Invoice $invoice): Response
    {
        $this->authorize('view', $invoice);

        try {
            // Check if PDF generation is available
            if (!$this->pdfService->isAvailable()) {
                return response()->json([
                    'success' => false,
                    'message' => 'PDF generation is not available in this environment',
                ], 400);
            }

            // Check if invoice is valid for PDF generation
            if ($invoice->isDraft()) {
                return response()->json([
                    'success' => false,
                    'message' => 'PDF cannot be generated for draft invoices',
                ], 400);
            }

            $user = $request->user();

            // Determine generation mode
            if ($this->pdfService->shouldQueue()) {
                // Queue the job for VPS mode
                GenerateInvoicePdfJob::dispatch($invoice, $user);

                return response()->json([
                    'success' => true,
                    'message' => 'PDF generation queued successfully',
                    'queued' => true,
                ]);
            } else {
                // Generate synchronously for local mode
                $document = $this->pdfService->generate($invoice, $user);

                return response()->json([
                    'success' => true,
                    'message' => 'PDF generated successfully',
                    'document' => [
                        'id' => $document->id,
                        'version' => $document->version,
                        'download_url' => $document->getDownloadUrl(),
                    ],
                    'queued' => false,
                ]);
            }

        } catch (ValidationException $e) {
            return response()->json([
                'success' => false,
                'message' => $e->getMessage(),
            ], 400);
        } catch (\Exception $e) {
            \Log::error('PDF regeneration failed', [
                'invoice_id' => $invoice->id,
                'error' => $e->getMessage(),
            ]);

            return response()->json([
                'success' => false,
                'message' => 'PDF generation failed. Please try again.',
            ], 500);
        }
    }

    /**
     * Get PDF generation status and available versions
     *
     * GET /invoices/{invoice}/pdf/status
     */
    public function status(Request $request, Invoice $invoice): Response
    {
        $this->authorize('view', $invoice);

        $latestPdf = $invoice->latestPdf();
        $pdfVersions = InvoiceDocument::pdf()
            ->forInvoice($invoice)
            ->orderByDesc('version')
            ->get();

        return response()->json([
            'pdf_available' => $this->pdfService->isAvailable(),
            'invoice_status' => $invoice->status->value,
            'can_generate' => !$invoice->isDraft() && $this->pdfService->isAvailable(),
            'latest_pdf' => $latestPdf ? [
                'version' => $latestPdf->version,
                'generated_at' => $latestPdf->generated_at->toISOString(),
                'generated_by' => $latestPdf->generated_by,
                'file_size' => $latestPdf->getFileSizeFormatted(),
                'download_url' => $latestPdf->getDownloadUrl(),
            ] : null,
            'versions' => $pdfVersions->map(function ($doc) {
                return [
                    'version' => $doc->version,
                    'generated_at' => $doc->generated_at->toISOString(),
                    'generated_by' => $doc->generated_by,
                    'file_size' => $doc->getFileSizeFormatted(),
                    'download_url' => $doc->getDownloadUrl(),
                ];
            }),
        ]);
    }

    /**
     * Generate download filename for PDF
     */
    protected function generateDownloadFilename(Invoice $invoice, int $version): string
    {
        $baseName = str_replace(['/', '\\'], '-', $invoice->number);
        
        if ($version > 1) {
            return "{$baseName}-v{$version}.pdf";
        }

        return "{$baseName}.pdf";
    }
}