<!DOCTYPE html>
<html>
<head>
    <meta charset="UTF-8">
    <title>Login Alert</title>
</head>

<body style="margin:0; padding:20px; background:#f0f2f5; font-family:'Segoe UI', Arial, sans-serif;">
    <table width="100%" cellpadding="0" cellspacing="0">
        <tr>
            <td></td>
            <td width="600" style="margin:auto;">

                <!-- Card -->
                <div style="background:white; border-radius:10px; padding:30px; box-shadow:0 4px 12px rgba(0,0,0,0.08);">

                    <!-- Header -->
                    <h2 style="margin:0 0 15px 0; color:#222; font-size:22px; font-weight:600;">
                        ⚠️ Login Alert
                    </h2>

                    <p style="margin:0 0 10px 0; color:#444; font-size:15px;">
                        Hello <strong>{{ $name }}</strong>,
                    </p>

                    <p style="margin:0 0 20px 0; color:#444; font-size:15px;">
                        We noticed a login to your account:
                    </p>

                    <!-- Info Table -->
                    <table cellpadding="0" cellspacing="0" style="width:100%; background:#fafafa; border-radius:8px; padding:15px; font-size:14px;">
                        <tr>
                            <td style="padding:5px 0; font-weight:600;">IP Address:</td>
                            <td style="padding:5px 0;">{{ $ip }}</td>
                        </tr>
                        <tr>
                            <td style="padding:5px 0; font-weight:600;">Time:</td>
                            <td style="padding:5px 0;">{{ $time }}</td>
                        </tr>
                    </table>

                    <!-- Security Warning -->
                    <p style="margin:25px 0 5px; font-size:15px; color:#333;">
                        If this was <strong>not you</strong>, please secure your account immediately:
                    </p>

                    <!-- Button -->
                    <a href="{{ $resetLink }}"
                       style="display:inline-block; margin-top:10px; padding:12px 22px; background:#ff4d4d; color:#fff; 
                              text-decoration:none; border-radius:6px; font-size:15px; font-weight:600;">
                        Reset Your Password
                    </a>

                    <!-- Optional Note -->
                    <p style="margin:25px 0 0; font-size:14px; color:#555;">
                        If you logged in yourself, you can safely ignore this message.
                    </p>

                    <!-- Footer -->
                    <p style="margin-top:30px; font-size:13px; color:#999;">
                        Thanks,<br>{{ config('app.name') }}
                    </p>

                </div>

                <!-- Copyright -->
                <p style="text-align:center; margin-top:15px; font-size:12px; color:#999;">
                    © {{ date('Y') }} {{ config('app.name') }}. All rights reserved.
                </p>

            </td>
            <td></td>
        </tr>
    </table>
</body>
</html>
