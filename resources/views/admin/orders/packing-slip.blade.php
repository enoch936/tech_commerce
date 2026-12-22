<!doctype html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Packing slip {{ $order->order_number }}</title>
    <style nonce="{{ $cspNonce ?? '' }}">
        body { font-family: Inter, Arial, sans-serif; color: #18181b; margin: 40px; line-height: 1.5; }
        table { width: 100%; border-collapse: collapse; margin-top: 24px; }
        th, td { border-bottom: 1px solid #e4e4e7; padding: 10px; text-align: left; }
        .print-btn { border: 1px solid #d4d4d8; background: #18181b; color: #fff; border-radius: 6px; padding: 8px 14px; font-size: 13px; cursor: pointer; }
        @media print { .print-btn { display: none; } }
    </style>
</head>
<body>
    <button type="button" class="print-btn" data-print-button>Print packing slip</button>
    <h1>Packing slip — {{ $order->order_number }}</h1>
    <p>{{ $order->customer_name }}<br>{{ data_get($order->shipping_address_snapshot, 'address') }}<br>{{ data_get($order->shipping_address_snapshot, 'city') }}</p>
    <table>
        <thead>
            <tr>
                <th>Item</th>
                <th>SKU</th>
                <th>Quantity</th>
            </tr>
        </thead>
        <tbody>
            @foreach ($order->items as $item)
                <tr>
                    <td>{{ $item->product_name }}</td>
                    <td>{{ $item->sku }}</td>
                    <td>{{ $item->quantity }}</td>
                </tr>
            @endforeach
        </tbody>
    </table>
    <script nonce="{{ $cspNonce ?? '' }}">
        document.querySelector('[data-print-button]')?.addEventListener('click', function () { window.print(); });
    </script>
</body>
</html>
