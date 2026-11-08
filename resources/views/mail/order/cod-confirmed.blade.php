@extends('mail.layout')

@section('content')
    <h1 style="margin:0 0 12px;font-size:22px;font-weight:700;color:#111827;">Cash on delivery confirmed</h1>
    <p style="margin:0 0 16px;font-size:15px;line-height:1.6;color:#4b5563;">
        Hi {{ $customerName }},
    </p>
    <p style="margin:0 0 16px;font-size:15px;line-height:1.6;color:#4b5563;">
        Your cash on delivery order <strong>{{ $order->order_number }}</strong> has been confirmed by {{ $shopName }}.
        We will prepare your order for delivery and collect payment upon arrival.
    </p>

    @include('mail.partials.order-summary')

    @include('mail.partials.cta-button', [
        'url' => $orderUrl,
        'label' => 'View your order',
        'primaryColor' => $primaryColor,
    ])
@endsection
