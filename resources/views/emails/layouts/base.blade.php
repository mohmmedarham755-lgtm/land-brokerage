<!DOCTYPE html>
<html lang="{{ $locale ?? app()->getLocale() }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>{{ $subject ?? $appName }}</title>
</head>
<body style="margin:0; padding:0; background:#F7F7F2; font-family:'Segoe UI',Roboto,Helvetica,Arial,sans-serif; color:#252A28; line-height:1.6;">
    <table role="presentation" width="100%" cellspacing="0" cellpadding="0" border="0" style="background:#F7F7F2;">
        <tr>
            <td align="center" style="padding:20px 10px;">
                <table role="presentation" width="100%" cellspacing="0" cellpadding="0" border="0" style="max-width:600px; background:#ffffff; border-radius:8px; overflow:hidden; box-shadow:0 2px 8px rgba(0,0,0,0.08);">
                    <!-- Header -->
                    <tr>
                        <td align="center" bgcolor="#123C32" style="padding:24px 20px; background:#123C32;">
                            <h1 style="margin:0; font-size:20px; color:#ffffff; font-weight:700; letter-spacing:0.3px;">
                                {{ $appName }}
                            </h1>
                        </td>
                    </tr>
                    <!-- Body -->
                    <tr>
                        <td style="padding:28px 24px; color:#252A28;">
                            @yield('content')
                        </td>
                    </tr>
                    <!-- Footer -->
                    <tr>
                        <td align="center" style="padding:20px 24px; font-size:12px; color:#6b7280; background:#f3f4f6; border-top:1px solid #e5e7eb;">
                            <p style="margin:0 0 8px 0; color:#6b7280;">
                                © {{ $year }} {{ $appName }}. All rights reserved.
                            </p>
                            <p style="margin:0; color:#6b7280;">
                                {{ $appUrl }}
                            </p>
                        </td>
                    </tr>
                </table>
            </td>
        </tr>
    </table>
</body>
</html>
