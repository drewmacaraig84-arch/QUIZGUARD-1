<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>DWCC QuizGuard Verification Code</title>
</head>
<body style="margin:0; padding:0; background-color:#f1f5f9; font-family:-apple-system, BlinkMacSystemFont, 'Segoe UI', Roboto, Helvetica, Arial, sans-serif; color:#0f172a;">
    <table role="presentation" width="100%" cellspacing="0" cellpadding="0" border="0" style="background-color:#f1f5f9; padding:32px 16px;">
        <tr>
            <td align="center">
                <table role="presentation" width="100%" cellspacing="0" cellpadding="0" border="0" style="max-width:480px; background-color:#ffffff; border-radius:16px; border:1px solid #e2e8f0; overflow:hidden;">
                    <!-- Header -->
                    <tr>
                        <td style="background-color:#11422d; padding:24px 32px; text-align:center;">
                            <p style="margin:0; font-size:11px; font-weight:700; letter-spacing:1.5px; text-transform:uppercase; color:#a7f3d0;">
                                Divine Word College of Calapan
                            </p>
                            <h1 style="margin:6px 0 0; font-size:22px; font-weight:800; color:#ffffff; letter-spacing:-0.3px;">
                                DWCC QuizGuard
                            </h1>
                        </td>
                    </tr>

                    <!-- Body -->
                    <tr>
                        <td style="padding:32px;">
                            <p style="margin:0 0 12px; font-size:15px; font-weight:600; color:#0f172a;">
                                Hello{{ !empty($user->first_name) ? ' ' . $user->first_name : '' }},
                            </p>
                            <p style="margin:0 0 24px; font-size:14px; line-height:1.6; color:#475569;">
                                Use the verification code below to activate your DWCC QuizGuard account. This code will expire in <strong style="color:#0f172a;">10 minutes</strong>.
                            </p>

                            <!-- OTP Box -->
                            <table role="presentation" width="100%" cellspacing="0" cellpadding="0" border="0">
                                <tr>
                                    <td align="center" style="background-color:#f0fdf4; border:1px dashed #11422d; border-radius:12px; padding:20px 16px;">
                                        <p style="margin:0 0 6px; font-size:11px; font-weight:700; letter-spacing:1.2px; text-transform:uppercase; color:#11422d;">
                                            Verification Code
                                        </p>
                                        <p style="margin:0; font-size:32px; font-weight:800; letter-spacing:8px; color:#11422d; font-family:'Courier New', Courier, monospace;">
                                            {{ $otp }}
                                        </p>
                                    </td>
                                </tr>
                            </table>

                            <p style="margin:24px 0 0; font-size:12px; line-height:1.6; color:#64748b;">
                                For your security, never share this code with anyone. If you did not request this verification code, you can safely ignore this email.
                            </p>
                        </td>
                    </tr>

                    <!-- Footer -->
                    <tr>
                        <td style="background-color:#f8fafc; border-top:1px solid #e2e8f0; padding:16px 32px; text-align:center;">
                            <p style="margin:0; font-size:11px; color:#94a3b8;">
                                &copy; {{ date('Y') }} DWCC QuizGuard &middot; Automated message, please do not reply.
                            </p>
                        </td>
                    </tr>
                </table>
            </td>
        </tr>
    </table>
</body>
</html>
