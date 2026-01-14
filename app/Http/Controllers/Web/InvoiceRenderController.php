<?php

namespace App\Http\Controllers\Web;

use App\Domain\Billing\Models\Invoice;
use App\Domain\Billing\ViewModels\InvoicePdfViewModel;
use App\Http\Controllers\Controller;
use Illuminate\Http\Request;

class InvoiceRenderController extends Controller
{
    /**
     * Render invoice HTML for PDF generation
     * This endpoint returns HTML only for previewing and PDF generation
     *
     * GET /invoices/{invoice}/render
     */
    public function __invoke(Request $request, Invoice $invoice)
    {
        $this->authorize('view', $invoice);

        // Load required relationships
        $invoice->load([
            'items',
            'billingProfile',
            'client',
            'project',
        ]);

        $viewModel = new InvoicePdfViewModel($invoice);

        return response()->view('invoices.pdf.default', [
            'viewModel' => $viewModel,
        ]);
    }
}