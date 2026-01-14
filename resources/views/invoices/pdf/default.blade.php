<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Invoice {{ $viewModel->invoice->number }}</title>
    <style>
        * {
            box-sizing: border-box;
            margin: 0;
            padding: 0;
        }

        body {
            font-family: -apple-system, BlinkMacSystemFont, 'Segoe UI', Roboto, Helvetica, Arial, sans-serif;
            font-size: 14px;
            line-height: 1.5;
            color: #000;
            background: #fff;
        }

        .container {
            max-width: 800px;
            margin: 0 auto;
            padding: 50px 60px;
        }

        /* Header */
        .header {
            margin-bottom: 30px;
        }

        .invoice-title {
            font-size: 32px;
            font-weight: 400;
            font-style: italic;
            color: #000;
            margin-bottom: 20px;
        }

        /* Invoice meta info */
        .invoice-meta {
            margin-bottom: 30px;
        }

        .meta-row {
            display: flex;
            margin-bottom: 2px;
        }

        .meta-label {
            width: 120px;
            color: #666;
            font-size: 13px;
        }

        .meta-value {
            color: #000;
            font-size: 13px;
        }

        /* Two column layout for addresses */
        .addresses {
            display: flex;
            justify-content: space-between;
            margin-bottom: 40px;
            gap: 60px;
        }

        .address-block {
            flex: 1;
        }

        .address-label {
            font-weight: 600;
            color: #000;
            font-size: 13px;
            margin-bottom: 8px;
        }

        .address-content {
            font-size: 13px;
            color: #000;
            line-height: 1.6;
        }

        .address-content .line {
            display: block;
        }

        .tax-id {
            margin-top: 12px;
            font-size: 13px;
            color: #000;
        }

        /* Amount due section */
        .amount-due-section {
            margin-bottom: 10px;
        }

        .amount-due-title {
            font-size: 26px;
            font-weight: 400;
            color: #000;
            margin-bottom: 8px;
        }

        .pay-online-link {
            color: #2563eb;
            font-size: 13px;
            text-decoration: underline;
            cursor: pointer;
        }

        /* Line items table */
        .line-items-section {
            margin-top: 40px;
            margin-bottom: 30px;
        }

        .line-items-table {
            width: 100%;
            border-collapse: collapse;
        }

        .line-items-table thead th {
            text-align: left;
            font-weight: 400;
            font-size: 12px;
            color: #666;
            padding: 12px 0;
            border-bottom: 1px solid #e5e5e5;
        }

        .line-items-table thead th.qty,
        .line-items-table thead th.unit-price,
        .line-items-table thead th.amount {
            text-align: right;
        }

        .line-items-table thead th.qty {
            width: 60px;
        }

        .line-items-table thead th.unit-price {
            width: 100px;
        }

        .line-items-table thead th.amount {
            width: 100px;
        }

        .line-items-table tbody td {
            padding: 16px 0;
            font-size: 13px;
            color: #000;
            vertical-align: top;
            border-bottom: 1px solid #f0f0f0;
        }

        .line-items-table tbody td.qty,
        .line-items-table tbody td.unit-price,
        .line-items-table tbody td.amount {
            text-align: right;
        }

        .item-description {
            color: #000;
        }

        .item-notes {
            color: #666;
            font-size: 12px;
            margin-top: 2px;
        }

        /* Financial summary */
        .financial-summary {
            display: flex;
            justify-content: flex-end;
            margin-top: 30px;
        }

        .summary-table {
            width: 300px;
        }

        .summary-row {
            display: flex;
            justify-content: space-between;
            padding: 8px 0;
            font-size: 13px;
            border-bottom: 1px solid #e5e5e5;
        }

        .summary-row.total {
            border-bottom: 1px solid #e5e5e5;
        }

        .summary-row.amount-due {
            font-weight: 600;
            border-bottom: none;
            padding-top: 12px;
        }

        .summary-label {
            color: #000;
        }

        .summary-value {
            color: #000;
        }

        .summary-row.amount-due .summary-value {
            font-weight: 600;
        }

        /* Notes section */
        .notes-section {
            margin-top: 50px;
        }

        .notes-title {
            font-size: 13px;
            font-weight: 600;
            color: #000;
            margin-bottom: 8px;
        }

        .notes-content {
            font-size: 13px;
            color: #666;
            line-height: 1.6;
        }

        /* Print styles */
        @media print {
            body {
                margin: 0;
            }

            .container {
                padding: 30px 40px;
                max-width: none;
            }
        }
    </style>
</head>

<body>
    <div class="container">
        <!-- Header -->
        <div class="header">
            <h1 class="invoice-title">Invoice</h1>
        </div>

        <!-- Invoice meta info -->
        <div class="invoice-meta">
            <div class="meta-row">
                <span class="meta-label">Invoice number</span>
                <span class="meta-value">{{ $viewModel->invoice->number }}</span>
            </div>
            <div class="meta-row">
                <span class="meta-label">Date of issue</span>
                <span class="meta-value">{{ $viewModel->formatDateLong($viewModel->invoice->issue_date) }}</span>
            </div>
            <div class="meta-row">
                <span class="meta-label">Date due</span>
                <span class="meta-value">{{ $viewModel->formatDateLong($viewModel->invoice->due_date) }}</span>
            </div>
        </div>

        <!-- Addresses -->
        <div class="addresses">
            <div class="address-block">
                <div class="address-content">
                    <span class="line"><strong>{{ $viewModel->issuer()['name'] }}</strong></span>
                    <span class="line">{{ $viewModel->issuer()['address'] }}</span>
                    <span class="line">{{ $viewModel->issuer()['email'] }}</span>
                </div>
                @if($viewModel->issuer()['tax_id_value'] !== '—')
                    <div class="tax-id">
                        {{ $viewModel->issuer()['tax_id_label'] }} {{ $viewModel->issuer()['tax_id_value'] }}
                    </div>
                @endif
            </div>

            <div class="address-block">
                <div class="address-label">Invoiced to</div>
                <div class="address-content">
                    <span class="line">{{ $viewModel->client()['name'] }}</span>
                    <span class="line">{{ $viewModel->client()['address'] }}</span>
                    <span class="line">{{ $viewModel->client()['email'] }}</span>
                </div>
            </div>
        </div>


        <!-- Line items -->
        <div class="line-items-section">
            <table class="line-items-table">
                <thead>
                    <tr>
                        <th>Description</th>
                        <th class="qty">Qty</th>
                        <th class="unit-price">Unit price</th>
                        <th class="amount">Amount</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach($viewModel->lineItems() as $item)
                        <tr>
                            <td>
                                <div class="item-description">{{ $item['description'] }}</div>
                                @if($item['notes'])
                                    <div class="item-notes">{{ $item['notes'] }}</div>
                                @endif
                            </td>
                            <td class="qty">{{ $item['is_fixed_amount'] ? '—' : $item['quantity'] }}</td>
                            <td class="unit-price">{{ $item['is_fixed_amount'] ? '—' : $item['unit_price'] }}</td>
                            <td class="amount">{{ $item['total'] }}</td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>

        <!-- Financial summary -->
        <div class="financial-summary">
            <div class="summary-table">
                <div class="summary-row">
                    <span class="summary-label">Subtotal</span>
                    <span class="summary-value">{{ $viewModel->financialSummary()['subtotal'] }}</span>
                </div>
                <div class="summary-row">
                    <span class="summary-label">{{ $viewModel->financialSummary()['tax_label'] }}
                        ({{ $viewModel->financialSummary()['tax_rate_percentage'] }}%)</span>
                    <span class="summary-value">{{ $viewModel->financialSummary()['tax_total'] }}</span>
                </div>
                <div class="summary-row amount-due">
                    <span class="summary-label">Total</span>
                    <span class="summary-value">{{ $viewModel->financialSummary()['total'] }}
                        {{ $viewModel->invoice->currency->value }}</span>
                </div>
            </div>
        </div>

        @if($viewModel->hasNotes())
            <div class="notes-section">
                <div class="notes-title">Notes</div>
                <div class="notes-content">{!! $viewModel->notes() !!}</div>
            </div>
        @endif

        @if($viewModel->hasClientMessage())
            <div class="notes-section">
                <div class="notes-title">Message to client</div>
                <div class="notes-content">{!! $viewModel->clientMessage() !!}</div>
            </div>
        @endif
    </div>
</body>

</html>