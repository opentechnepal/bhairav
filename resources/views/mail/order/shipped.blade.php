@extends('mail.layout')

@section('content')
    <h1 style="margin:0 0 12px;font-size:22px;font-weight:700;color:#111827;">Your order has shipped</h1>
    <p style="margin:0 0 16px;font-size:15px;line-height:1.6;color:#4b5563;">
        Hi {{ $customerName }},
    </p>
    <p style="margin:0 0 16px;font-size:15px;line-height:1.6;color:#4b5563;">
        Order <strong>{{ $order->order_number }}</strong> is on its way. You can track the latest status using the link below.
    </p>

    @include('mail.partials.order-summary')

    @include('mail.partials.cta-button', [
        'url' => $orderUrl,
        'label' => 'Track your order',
        'primaryColor' => $primaryColor,
    ])
@endsection
