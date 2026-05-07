<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta http-equiv="X-UA-Compatible" content="IE=edge">
    <title>{{ $subject ?? config('app.name') }}</title>
</head>
<body style="margin:0;padding:0;background-color:#0f172a;font-family:-apple-system,BlinkMacSystemFont,'Segoe UI',Roboto,'Helvetica Neue',Arial,sans-serif;">
<table role="presentation" width="100%" cellspacing="0" cellpadding="0" style="background-color:#0f172a;padding:32px 16px;">
    <tr>
        <td align="center">
            <table role="presentation" width="100%" cellspacing="0" cellpadding="0" style="max-width:560px;background-color:#ffffff;border-radius:12px;overflow:hidden;box-shadow:0 12px 40px rgba(15,23,42,0.35);">
                <tr>
                    <td style="background:linear-gradient(135deg,#0d9488 0%,#115e59 50%,#134e4a 100%);padding:28px 32px;">
                        <p style="margin:0;font-size:11px;letter-spacing:0.18em;text-transform:uppercase;color:rgba(255,255,255,0.85);">{{ config('app.name', 'Workplace') }}</p>
                        <h1 style="margin:8px 0 0;font-size:22px;line-height:1.25;color:#f0fdfa;font-weight:600;">@yield('title')</h1>
                    </td>
                </tr>
                <tr>
                    <td style="padding:28px 32px 8px;color:#334155;font-size:15px;line-height:1.6;">
                        @yield('content')
                    </td>
                </tr>
                <tr>
                    <td style="padding:8px 32px 28px;">
                        @hasSection('cta')
                            <table role="presentation" cellspacing="0" cellpadding="0" style="margin-top:8px;">
                                <tr>
                                    <td style="border-radius:8px;background-color:#0d9488;">
                                        @yield('cta')
                                    </td>
                                </tr>
                            </table>
                        @endif
                    </td>
                </tr>
                <tr>
                    <td style="padding:20px 32px;background-color:#f8fafc;border-top:1px solid #e2e8f0;">
                        <p style="margin:0;font-size:12px;line-height:1.5;color:#64748b;">
                            This message was sent by {{ config('app.name', 'Workplace') }}. If you were not expecting it, you can ignore this email.
                        </p>
                    </td>
                </tr>
            </table>
            <p style="margin:20px 0 0;font-size:11px;color:#94a3b8;">&copy; {{ date('Y') }} {{ config('app.name', 'Workplace') }}</p>
        </td>
    </tr>
</table>
</body>
</html>
