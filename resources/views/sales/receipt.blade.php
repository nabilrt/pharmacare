<!DOCTYPE html>
<html lang="{{ app()->getLocale() }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>{{ __('messages.pos.receipt') }} · {{ $sale->invoice_no }}</title>
    <style>
        @page { size: 80mm auto; margin: 0; }
        * { margin: 0; padding: 0; box-sizing: border-box; }
        body {
            font-family: 'Courier New', 'Hind Siliguri', monospace;
            width: 80mm; padding: 8mm 5mm; color: #111; font-size: 12px; line-height: 1.5;
            background: #fff;
        }
        .center { text-align: center; }
        .right { text-align: right; }
        .bold { font-weight: 700; }
        .lg { font-size: 16px; }
        .muted { color: #555; }
        hr { border: none; border-top: 1px dashed #999; margin: 6px 0; }
        table { width: 100%; border-collapse: collapse; }
        td { padding: 1px 0; vertical-align: top; }
        .items td { font-size: 11px; }
        .totals td { padding: 1px 0; }
        .brand { letter-spacing: .5px; }
        @media print { .no-print { display: none; } }
        .no-print { text-align:center; margin-top: 14px; }
        .no-print button { font: inherit; padding: 8px 16px; border: 1px solid #333; background:#fff; border-radius:6px; cursor:pointer; }
    </style>
</head>
<body onload="window.print()">
    <div class="center">
        <div class="bold lg brand">{{ setting(is_bangla() ? 'pharmacy_name_bn' : 'pharmacy_name', 'PharmaCare') }}</div>
        <div class="muted">{{ setting('pharmacy_address') }}</div>
        <div class="muted">{{ setting('pharmacy_phone') }}</div>
    </div>
    <hr>
    <table>
        <tr><td>{{ __('messages.sales.invoice_no') }}</td><td class="right bold">{{ $sale->invoice_no }}</td></tr>
        <tr><td>{{ __('messages.common.date') }}</td><td class="right">{{ $sale->sale_date->format('d/m/Y g:i A') }}</td></tr>
        <tr><td>{{ __('messages.sales.customer') }}</td><td class="right">{{ $sale->customer->name ?? __('messages.pos.walk_in') }}</td></tr>
        <tr><td>{{ __('messages.pos.served_by') }}</td><td class="right">{{ $sale->user->name ?? '—' }}</td></tr>
    </table>
    <hr>
    <table class="items">
        <thead>
            <tr class="bold">
                <td>{{ __('messages.nav.medicines') }}</td>
                <td class="right">{{ __('messages.common.qty') }}</td>
                <td class="right">{{ __('messages.common.price') }}</td>
                <td class="right">{{ __('messages.common.total') }}</td>
            </tr>
        </thead>
        <tbody>
            @foreach ($sale->items as $item)
                <tr>
                    <td colspan="4">{{ $item->medicine_name }}</td>
                </tr>
                <tr>
                    <td></td>
                    <td class="right">{{ $item->quantity }}</td>
                    <td class="right">{{ bn_digits(number_format($item->price, 2)) }}</td>
                    <td class="right bold">{{ bn_digits(number_format($item->subtotal, 2)) }}</td>
                </tr>
            @endforeach
        </tbody>
    </table>
    <hr>
    <table class="totals">
        <tr><td>{{ __('messages.common.subtotal') }}</td><td class="right">{{ money($sale->subtotal) }}</td></tr>
        @if ($sale->discount > 0)<tr><td>{{ __('messages.common.discount') }}</td><td class="right">−{{ money($sale->discount) }}</td></tr>@endif
        @if ($sale->tax > 0)<tr><td>{{ __('messages.common.vat') }}</td><td class="right">{{ money($sale->tax) }}</td></tr>@endif
        <tr class="bold lg"><td>{{ __('messages.common.grand_total') }}</td><td class="right">{{ money($sale->total) }}</td></tr>
        <tr><td>{{ __('messages.pos.'.$sale->payment_method) }}</td><td class="right">{{ money($sale->paid) }}</td></tr>
        @if ($sale->due > 0)<tr><td>{{ __('messages.common.due') }}</td><td class="right">{{ money($sale->due) }}</td></tr>@endif
    </table>
    <hr>
    <div class="center muted" style="margin-top:6px">{{ setting(is_bangla() ? 'invoice_footer_bn' : 'invoice_footer') }}</div>
    <div class="center muted" style="margin-top:4px; font-size:10px;">{{ __('messages.sales.items') }}: {{ $sale->items->sum('quantity') }} · {{ now()->format('d/m/Y') }}</div>

    <div class="no-print">
        <button onclick="window.print()">{{ __('messages.common.print') }}</button>
    </div>
</body>
</html>
