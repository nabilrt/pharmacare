<!DOCTYPE html>
<html>
<head>
<meta charset="utf-8">
<style>
    @font-face {
        font-family: 'Noto';
        font-weight: normal;
        font-style: normal;
        src: url("{{ storage_path('fonts/NotoSansBengali.ttf') }}") format('truetype');
    }
    @font-face {
        font-family: 'Noto';
        font-weight: bold;
        font-style: normal;
        src: url("{{ storage_path('fonts/NotoSansBengali.ttf') }}") format('truetype');
    }
    * { font-family: 'Noto', sans-serif; }
    @page { margin: 0; }
    body { margin: 0; color: #0f172a; font-size: 12px; }
    .sheet { padding: 34px 40px; }

    .head { width: 100%; border-collapse: collapse; }
    .head td { vertical-align: top; }
    .brand-badge {
        width: 44px; height: 44px; background: #1e3a8a; color: #fff;
        border-radius: 10px; text-align: center; font-size: 18px; line-height: 44px; font-weight: bold;
        letter-spacing: 1px; font-family: 'DejaVu Sans', sans-serif;
    }
    .brand-name { font-size: 20px; font-weight: bold; color: #1e3a8a; }
    .muted { color: #64748b; font-size: 11px; }
    .inv-tag {
        display: inline-block; background: #dbeafe; color: #172554;
        padding: 3px 12px; border-radius: 20px; font-size: 11px; font-weight: bold;
    }
    .inv-no { font-size: 17px; font-weight: bold; color: #1e3a8a; margin-top: 6px; }

    .rule { border: none; border-top: 1px solid #e2e8f0; margin: 18px 0; }

    .meta { width: 100%; border-collapse: collapse; margin-bottom: 6px; }
    .meta td { padding: 2px 0; }
    .meta .lbl { font-size: 10px; text-transform: uppercase; letter-spacing: .04em; color: #64748b; font-weight: bold; }

    table.items { width: 100%; border-collapse: collapse; margin-top: 6px; }
    table.items th {
        background: #f8fafc; text-align: left; padding: 9px 10px; font-size: 10px;
        text-transform: uppercase; letter-spacing: .04em; color: #64748b; border-bottom: 1px solid #e2e8f0;
    }
    table.items td { padding: 9px 10px; border-bottom: 1px solid #f1f5f9; }
    .r { text-align: right; }
    .c { text-align: center; }
    .b { font-weight: bold; }

    .totals { width: 46%; margin-left: 54%; margin-top: 14px; border-collapse: collapse; }
    .totals td { padding: 4px 0; }
    .totals .grand td { border-top: 2px solid #1e3a8a; padding-top: 8px; font-size: 15px; font-weight: bold; color: #1e3a8a; }

    .footer { text-align: center; color: #64748b; font-size: 11px; margin-top: 34px; padding-top: 14px; border-top: 1px solid #e2e8f0; }
    .paid-stamp {
        color: {{ $sale->due > 0 ? '#dc2626' : '#1e3a8a' }};
        border: 2px solid {{ $sale->due > 0 ? '#dc2626' : '#1e3a8a' }};
        display: inline-block; padding: 3px 12px; border-radius: 6px; font-weight: bold;
        transform: rotate(-6deg); font-size: 13px; letter-spacing: 1px;
    }
</style>
</head>
<body>
<div class="sheet">
    <table class="head">
        <tr>
            <td style="width:60%">
                <table><tr>
                    <td style="width:52px"><div class="brand-badge">Rx</div></td>
                    <td style="padding-left:10px">
                        <div class="brand-name">{{ setting('pharmacy_name', 'PharmaCare') }}</div>
                        <div class="muted">{{ setting('pharmacy_address') }}</div>
                        <div class="muted">{{ setting('pharmacy_phone') }} @if(setting('pharmacy_email')) · {{ setting('pharmacy_email') }}@endif</div>
                    </td>
                </tr></table>
            </td>
            <td class="r" style="width:40%">
                <span class="inv-tag">INVOICE</span>
                <div class="inv-no">{{ $sale->invoice_no }}</div>
                <div class="muted">{{ $sale->sale_date->format('d M Y, g:i A') }}</div>
            </td>
        </tr>
    </table>

    <hr class="rule">

    <table class="meta">
        <tr>
            <td style="width:33%"><div class="lbl">Billed To</div><div class="b">{{ $sale->customer->name ?? 'Walk-in Customer' }}</div>@if($sale->customer?->phone)<div class="muted">{{ $sale->customer->phone }}</div>@endif</td>
            <td style="width:33%"><div class="lbl">Served By</div><div>{{ $sale->user->name ?? '—' }}</div></td>
            <td style="width:34%" class="r"><div class="lbl">Payment</div><div style="text-transform:capitalize">{{ $sale->payment_method }}</div></td>
        </tr>
    </table>

    <table class="items">
        <thead>
            <tr>
                <th style="width:6%">#</th>
                <th>Medicine</th>
                <th class="c" style="width:12%">Qty</th>
                <th class="r" style="width:18%">Price</th>
                <th class="r" style="width:20%">Amount</th>
            </tr>
        </thead>
        <tbody>
            @foreach ($sale->items as $i => $item)
                <tr>
                    <td class="muted">{{ $i + 1 }}</td>
                    <td class="b">{{ $item->medicine_name }}</td>
                    <td class="c">{{ $item->quantity }}</td>
                    <td class="r">{{ $currency }} {{ number_format($item->price, 2) }}</td>
                    <td class="r b">{{ $currency }} {{ number_format($item->subtotal, 2) }}</td>
                </tr>
            @endforeach
        </tbody>
    </table>

    <table class="totals">
        <tr><td class="muted">Subtotal</td><td class="r">{{ $currency }} {{ number_format($sale->subtotal, 2) }}</td></tr>
        @if ($sale->discount > 0)<tr><td class="muted">Discount</td><td class="r">− {{ $currency }} {{ number_format($sale->discount, 2) }}</td></tr>@endif
        @if ($sale->tax > 0)<tr><td class="muted">VAT</td><td class="r">{{ $currency }} {{ number_format($sale->tax, 2) }}</td></tr>@endif
        <tr class="grand"><td>Grand Total</td><td class="r">{{ $currency }} {{ number_format($sale->total, 2) }}</td></tr>
        <tr><td class="muted">Paid</td><td class="r">{{ $currency }} {{ number_format($sale->paid, 2) }}</td></tr>
        @if ($sale->due > 0)<tr><td class="muted b" style="color:#dc2626">Due</td><td class="r b" style="color:#dc2626">{{ $currency }} {{ number_format($sale->due, 2) }}</td></tr>@endif
    </table>

    <div style="margin-top:22px">
        <span class="paid-stamp">{{ $sale->due > 0 ? 'DUE '.$currency.' '.number_format($sale->due, 2) : 'PAID' }}</span>
    </div>

    <div class="footer">
        {{ setting('invoice_footer', 'Thank you for your purchase.') }}<br>
        <span style="font-size:10px">{{ $sale->items->sum('quantity') }} item(s) · Generated {{ now()->format('d M Y') }}</span>
    </div>
</div>
</body>
</html>
