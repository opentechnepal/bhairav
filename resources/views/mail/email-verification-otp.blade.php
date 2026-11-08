@extends('mail.layout')

@section('content')
    <h1 style="margin:0 0 12px;font-size:22px;font-weight:700;color:#111827;">Verify your email</h1>
    <p style="margin:0 0 16px;font-size:15px;line-height:1.6;color:#4b5563;">
        Hi {{ $user->name ?: 'there' }},
    </p>
    <p style="margin:0 0 16px;font-size:15px;line-height:1.6;color:#4b5563;">
        Enter this code in the {{ $shopName }} app to verify your email address. It expires in 15 minutes.
    </p>
    <p style="margin:0 0 8px;font-size:28px;font-weight:700;letter-spacing:0.35em;color:#111827;text-align:center;">
        {{ $otp }}
    </p>
    <p style="margin:16px 0 0;font-size:13px;line-height:1.6;color:#6b7280;">
        If you did not create an account, you can safely ignore this email.
    </p>
@endsection
