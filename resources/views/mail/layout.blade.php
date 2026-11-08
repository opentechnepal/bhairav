<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta http-equiv="X-UA-Compatible" content="IE=edge">
    <title>{{ $subject ?? $shopName ?? config('app.name') }}</title>
</head>
<body style="margin:0;padding:0;background-color:#f4f6f8;font-family:-apple-system,BlinkMacSystemFont,'Segoe UI',Roboto,Helvetica,Arial,sans-serif;color:#1f2937;">
<table role="presentation" width="100%" cellspacing="0" cellpadding="0" style="background-color:#f4f6f8;padding:24px 12px;">
    <tr>
        <td align="center">
            <table role="presentation" width="100%" cellspacing="0" cellpadding="0" style="max-width:600px;background:#ffffff;border-radius:12px;overflow:hidden;box-shadow:0 2px 8px rgba(15,23,42,0.08);">
                @if(!empty($previewText))
                <tr>
                    <td style="display:none;max-height:0;overflow:hidden;mso-hide:all;">
                        {{ $previewText }}
                    </td>
                </tr>
                @endif
                <tr>
                    <td style="background:{{ $primaryColor ?? '#0d9488' }};padding:28px 32px;text-align:center;">
                        @if(!empty($logoUrl))
                            <img src="{{ $logoUrl }}" alt="{{ $shopName ?? config('app.name', 'Bhairav Pet Products') }}" width="160" style="max-width:160px;height:auto;display:block;margin:0 auto 12px;">
                        @endif
                        <p style="margin:0;font-size:22px;font-weight:700;color:#ffffff;letter-spacing:0.2px;">
                            {{ $shopName ?? config('app.name', 'Bhairav Pet Products') }}
                        </p>
                    </td>
                </tr>
                <tr>
                    <td style="padding:32px;">
                        @yield('content')
                    </td>
                </tr>
                <tr>
                    <td style="padding:20px 32px 28px;border-top:1px solid #e5e7eb;background:#fafafa;">
                        <p style="margin:0 0 8px;font-size:13px;line-height:1.5;color:#6b7280;text-align:center;">
                            Need help?
                            @if(!empty($supportEmail))
                                Email <a href="mailto:{{ $supportEmail }}" style="color:{{ $primaryColor ?? '#0d9488' }};text-decoration:none;">{{ $supportEmail }}</a>
                            @endif
                            @if(!empty($supportEmail) && !empty($supportPhone))
                                &nbsp;·&nbsp;
                            @endif
                            @if(!empty($supportPhone))
                                Call {{ $supportPhone }}
                            @endif
                            @if(empty($supportEmail) && empty($supportPhone))
                                Reply to this email and our team will assist you.
                            @endif
                        </p>
                        <p style="margin:0;font-size:12px;line-height:1.5;color:#9ca3af;text-align:center;">
                            &copy; {{ date('Y') }} {{ $shopName ?? config('app.name', 'Bhairav Pet Products') }}. All rights reserved.
                        </p>
                    </td>
                </tr>
            </table>
        </td>
    </tr>
</table>
</body>
</html>
