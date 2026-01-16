<!DOCTYPE html>
<html>
<head>
    <meta charset="UTF-8">
    <title>OTP Verification</title>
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
                        🔐 OTP Verification
                    </h2>

                    <p style="margin:0 0 10px 0; color:#444; font-size:15px;">
                        Hello <strong>{{ $name }}</strong>,
                    </p>

                    <p style="margin:0 0 20px 0; color:#444; font-size:15px;">
                        Your One-Time Password (OTP) for verification is:
                    </p>

                    <!-- OTP Box -->
                    <div style="background:#fafafa; border-radius:8px; padding:20px; text-align:center; margin-bottom:20px; border: 1px dashed #ccc;">
                        <span style="font-size:32px; font-weight:700; letter-spacing:5px; color:#333; display:block;">
                            {{ $otp }}
                        </span>
                    </div>

                    <!-- Expiry Warning -->
                    <p style="margin:0 0 10px 0; font-size:14px; color:#666;">
                        This code is valid for <strong>10 minutes</strong>.
                    </p>

                    <!-- Security Warning -->
                    <p style="margin:0 0 5px; font-size:14px; color:#d9534f;">
                        <strong>Note:</strong> Do not share this code with anyone.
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
