<?php

namespace App\Http\Controllers\Api;

use App\Domain\Billing\Models\Invoice;
use App\Domain\Billing\Models\InvoiceItem;
use App\Http\Controllers\Controller;
use App\Http\Requests\Invoice\StoreInvoiceItemRequest;
use App\Http\Requests\Invoice\UpdateInvoiceItemRequest;
use App\Http\Resources\InvoiceItemResource;
use Illuminate\Http\JsonResponse;

class InvoiceItemController extends Controller
{
    /**
     * Store a newly created invoice item.
     */
    public function store(StoreInvoiceItemRequest $request, Invoice $invoice): JsonResponse
    {
        $this->authorize('addItems', $invoice);

        $data = $request->validated();
        $data['invoice_id'] = $invoice->id;

        // Set sort_order to next available if not provided
        if (! isset($data['sort_order'])) {
            $data['sort_order'] = $invoice->items()->max('sort_order') + 1;
        }

        $item = InvoiceItem::create($data);

        // Item observer will automatically recalculate invoice totals

        return (new InvoiceItemResource($item))
            ->response()
            ->setStatusCode(201);
    }

    /**
     * Update the specified invoice item.
     */
    public function update(UpdateInvoiceItemRequest $request, InvoiceItem $invoiceItem): InvoiceItemResource
    {
        $this->authorize('update', $invoiceItem->invoice);

        $invoiceItem->update($request->validated());

        // Item observer will automatically recalculate invoice totals

        return new InvoiceItemResource($invoiceItem);
    }

    /**
     * Remove the specified invoice item.
     */
    public function destroy(InvoiceItem $invoiceItem): JsonResponse
    {
        $this->authorize('update', $invoiceItem->invoice);

        $invoiceItem->delete();

        // Item observer will automatically recalculate invoice totals

        return response()->json(['message' => 'Invoice item deleted successfully'], 200);
    }
}
