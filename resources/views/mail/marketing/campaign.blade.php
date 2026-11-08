@extends('mail.layout')

@section('content')
    @if(!empty($contactName))
        <p style="margin:0 0 16px;font-size:16px;line-height:1.6;color:#374151;">
            Hi {{ $contactName }},
        </p>
    @endif
    <div style="font-size:16px;line-height:1.6;color:#374151;">
        {!! $bodyHtml !!}
    </div>
    @if(!empty($unsubscribeUrl))
        <p style="margin:24px 0 0;font-size:12px;line-height:1.5;color:#9ca3af;">
            <a href="{{ $unsubscribeUrl }}" style="color:#6b7280;">Unsubscribe</a> from marketing emails.
        </p>
    @endif
@endsection
