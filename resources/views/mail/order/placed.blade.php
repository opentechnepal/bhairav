@extends('mail.layout')

@section('content')
    <h1 style="margin:0 0 12px;font-size:22px;font-weight:700;color:#111827;">Order confirmed</h1>
    <p style="margin:0 0 16px;font-size:15px;line-height:1.6;color:#4b5563;">
        Hi {{ $customerName }},
    </p>
    <p style="margin:0 0 16px;font-size:15px;line-height:1.6;color:#4b5563;">
        Thank you for your order at {{ $shopName }}. We received order <strong>{{ $order->order_number }}</strong>
        and it is now <strong>{{ $order->status->getLabel() }}</strong>.
    </p>

    @include('mail.partials.order-summary')

    @include('mail.partials.cta-button', [
        'url' => $orderUrl,
        'label' => 'View your order',
        'primaryColor' => $primaryColor,
    ])
@endsection
