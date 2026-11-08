<!DOCTYPE html>
<html>
<head>
    <meta charset="utf-8">
    <title>Invoice {{ $order->order_number }}</title>
    <style>
        body { font-family: DejaVu Sans, sans-serif; font-size: 12px; color: #333; }
        .header { margin-bottom: 24px; }
        .header h1 { margin: 0; font-size: 20px; }
        table { width: 100%; border-collapse: collapse; margin-top: 16px; }
        th, td { border: 1px solid #ddd; padding: 8px; text-align: left; }
        th { background: #f5f5f5; }
        .totals { margin-top: 16px; width: 50%; margin-left: auto; }
        .totals td { border: none; padding: 4px 8px; }
        .totals .grand td { font-weight: bold; border-top: 2px solid #333; }
    </style>
</head>
<body>
    <div class="header">
        <h1>{{ $shop->name }}</h1>
        <p>Invoice: <strong>{{ $order->order_number }}</strong></p>
        <p>Date: {{ $order->created_at->format('M d, Y') }}</p>
    </div>

    <div>
        <strong>Bill to:</strong><br>
        {{ $order->customer_name }}<br>
        {{ $order->customer_email }}<br>
        {{ $order->customer_phone }}<br>
        @if($order->shipping_address)
            {{ $order->shipping_address['address_line_1'] ?? $order->shipping_street }}<br>
            {{ $order->shipping_address['city'] ?? $order->shipping_municipality }},
            {{ $order->shipping_address['district'] ?? $order->shipping_district }}
        @else
            {{ $order->shipping_street }}, {{ $order->shipping_municipality }}, {{ $order->shipping_district }}
        @endif
    </div>

    <table>
        <thead>
            <tr>
                <th>Item</th>
                <th>SKU</th>
                <th>Qty</th>
                <th>Unit price</th>
                <th>Subtotal</th>
            </tr>
        </thead>
        <tbody>
            @foreach($order->items as $item)
                <tr>
                    <td>{{ $item->product_name }}@if($item->variant_label || $item->variant_name) ({{ $item->variant_label ?? $item->variant_name }})@endif</td>
                    <td>{{ $item->sku ?? '—' }}</td>
                    <td>{{ $item->quantity }}</td>
                    <td>Rs. {{ number_format($item->unit_price, 2) }}</td>
                    <td>Rs. {{ number_format($item->subtotal ?? $item->line_total, 2) }}</td>
                </tr>
            @endforeach
        </tbody>
    </table>

    <table class="totals">
        <tr><td>Subtotal</td><td align="right">Rs. {{ number_format($order->subtotal, 2) }}</td></tr>
        @if($order->discount_amount > 0)
            <tr><td>Discount</td><td align="right">- Rs. {{ number_format($order->discount_amount, 2) }}</td></tr>
        @endif
        <tr><td>Shipping</td><td align="right">Rs. {{ number_format($order->shipping_amount, 2) }}</td></tr>
        @if($order->tax_amount > 0)
            <tr><td>Tax</td><td align="right">Rs. {{ number_format($order->tax_amount, 2) }}</td></tr>
        @endif
        <tr class="grand"><td>Total</td><td align="right">Rs. {{ number_format($order->total, 2) }}</td></tr>
    </table>

    <p style="margin-top: 32px; font-size: 10px; color: #888;">
        Payment status: {{ $order->payment_status?->getLabel() ?? 'Pending' }} |
        Order status: {{ $order->status->getLabel() }}
    </p>
</body>
</html>
