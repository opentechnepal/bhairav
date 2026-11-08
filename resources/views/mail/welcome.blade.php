@extends('mail.layout')

@section('content')
    <h1 style="margin:0 0 12px;font-size:22px;font-weight:700;color:#111827;">Welcome to {{ $shopName }}</h1>
    <p style="margin:0 0 16px;font-size:15px;line-height:1.6;color:#4b5563;">
        Hi {{ $user->name ?: 'there' }},
    </p>
    <p style="margin:0 0 16px;font-size:15px;line-height:1.6;color:#4b5563;">
        Thanks for creating your account. You can sign in anytime to track orders, save your details, and shop faster.
    </p>

    @include('mail.partials.cta-button', [
        'url' => $loginUrl,
        'label' => 'Sign in',
        'primaryColor' => $primaryColor ?? '#0d9488',
    ])
@endsection
