<!doctype html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Invoice {{ $order->order_number }}</title>
    <style nonce="{{ $cspNonce ?? '' }}">
        body { font-family: Inter, Arial, sans-serif; color: #18181b; margin: 40px; line-height: 1.5; }
        table { width: 100%; border-collapse: collapse; margin-top: 24px; }
        th, td { border-bottom: 1px solid #e4e4e7; padding: 10px; text-align: left; }
        th:nth-child(n+2), td:nth-child(n+2) { text-align: right; }
        .print-btn { border: 1px solid #d4d4d8; background: #18181b; color: #fff; border-radius: 6px; padding: 8px 14px; font-size: 13px; cursor: pointer; }
        @media print { .print-btn { display: none; } }
    </style>
</head>
<body>
    <button type="button" class="print-btn" data-print-button>Print invoice</button>
    <h1>Invoice {{ $order->order_number }}</h1>
    <p>{{ $order->customer_name }} · {{ $order->customer_email }} · {{ $order->customer_phone }}</p>
    <table>
        <thead>
            <tr>
                <th>Item</th>
                <th>Qty</th>
                <th>Unit</th>
                <th>Total</th>
            </tr>
        </thead>
        <tbody>
            @foreach ($order->items as $item)
                <tr>
                    <td>{{ $item->product_name }}</td>
                    <td>{{ $item->quantity }}</td>
                    <td>{{ number_format((float) $item->unit_price, 2) }}</td>
                    <td>{{ number_format((float) $item->line_total, 2) }}</td>
                </tr>
            @endforeach
        </tbody>
    </table>
    <h2>Total {{ number_format((float) $order->grand_total, 2) }} {{ $order->currency }}</h2>
    <script nonce="{{ $cspNonce ?? '' }}">
        document.querySelector('[data-print-button]')?.addEventListener('click', function () { window.print(); });
    </script>
</body>
</html>
