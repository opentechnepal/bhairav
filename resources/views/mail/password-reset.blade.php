@extends('mail.layout')

@section('content')
    <h1 style="margin:0 0 12px;font-size:22px;font-weight:700;color:#111827;">Reset your password</h1>
    <p style="margin:0 0 16px;font-size:15px;line-height:1.6;color:#4b5563;">
        Hi {{ $user->name ?: 'there' }},
    </p>
    <p style="margin:0 0 16px;font-size:15px;line-height:1.6;color:#4b5563;">
        We received a request to reset the password for your {{ config('app.name', 'Bhairav Pet Products') }} account.
        Click the button below to choose a new password.
    </p>

    @include('mail.partials.cta-button', [
        'url' => $url,
        'label' => 'Reset password',
        'primaryColor' => $primaryColor ?? '#0d9488',
    ])

    <p style="margin:16px 0 0;font-size:13px;line-height:1.6;color:#6b7280;">
        This link expires in {{ $count }} minutes. If you did not request a password reset, you can safely ignore this email.
    </p>
    <p style="margin:16px 0 0;font-size:12px;line-height:1.6;color:#9ca3af;word-break:break-all;">
        Button not working? Copy and paste this URL into your browser:<br>
        <a href="{{ $url }}" style="color:{{ $primaryColor ?? '#0d9488' }};">{{ $url }}</a>
    </p>
@endsection
