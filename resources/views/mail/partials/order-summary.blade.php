<table role="presentation" width="100%" cellspacing="0" cellpadding="0" style="margin:24px 0;border:1px solid #e5e7eb;border-radius:8px;overflow:hidden;">
    <tr>
        <td colspan="2" style="padding:14px 16px;background:#f9fafb;border-bottom:1px solid #e5e7eb;">
            <strong style="font-size:14px;color:#374151;">Order {{ $order->order_number }}</strong>
        </td>
    </tr>
    @foreach($order->items as $item)
        <tr>
            <td style="padding:12px 16px;border-bottom:1px solid #f3f4f6;font-size:14px;color:#374151;">
                {{ $item->product_name }}
                @if($item->variant_name)
                    <span style="color:#6b7280;"> · {{ $item->variant_name }}</span>
                @endif
                <br>
                <span style="font-size:12px;color:#9ca3af;">Qty {{ $item->quantity }} × {{ $presenter->formatMoney($item->unit_price) }}</span>
            </td>
            <td style="padding:12px 16px;border-bottom:1px solid #f3f4f6;font-size:14px;color:#374151;text-align:right;white-space:nowrap;">
                {{ $presenter->formatMoney($item->line_total) }}
            </td>
        </tr>
    @endforeach
    <tr>
        <td style="padding:10px 16px;font-size:13px;color:#6b7280;">Subtotal</td>
        <td style="padding:10px 16px;font-size:13px;color:#6b7280;text-align:right;">{{ $presenter->formatMoney($order->subtotal) }}</td>
    </tr>
    <tr>
        <td style="padding:10px 16px;font-size:13px;color:#6b7280;">Shipping</td>
        <td style="padding:10px 16px;font-size:13px;color:#6b7280;text-align:right;">{{ $presenter->formatMoney($order->shipping_amount) }}</td>
    </tr>
    <tr>
        <td style="padding:14px 16px;font-size:15px;font-weight:700;color:#111827;border-top:1px solid #e5e7eb;">Total</td>
        <td style="padding:14px 16px;font-size:15px;font-weight:700;color:#111827;text-align:right;border-top:1px solid #e5e7eb;">{{ $presenter->formatMoney($order->total) }}</td>
    </tr>
</table>
