<!doctype html>
<html>
<head>
    <meta name="viewport" content="width=device-width" />
    <meta http-equiv="Content-Type" content="text/html; charset=UTF-8" />
    <title>Verify Your Email Address</title>
    <style>
        body { background-color: #f6f6f6; font-family: sans-serif; font-size: 14px; line-height: 1.4; margin: 0; padding: 0; }
        .container { display: block; margin: 0 auto; max-width: 580px; padding: 20px; }
        .main { background: #ffffff; border-radius: 3px; padding: 30px; }
        h1 { font-size: 24px; margin: 0 0 20px; }
        p { margin: 0 0 15px; }
        .btn { background-color: #2ecc71; color: #ffffff; padding: 12px 25px; text-decoration: none; border-radius: 5px; display: inline-block; margin: 20px 0; }
        .footer { color: #999999; font-size: 12px; text-align: center; margin-top: 20px; }
    </style>
</head>
<body>
    <div class="container">
        <div class="main">
            <h1>Verify Your Email Address</h1>
            <p>Hello {{ $userName }},</p>
            <p>Please verify your new email address by clicking the button below:</p>
            <p style="text-align: center;">
                <a href="{{ $verificationUrl }}" class="btn">Verify Email Address</a>
            </p>
            <p>Or copy and paste this URL into your browser:</p>
            <p><a href="{{ $verificationUrl }}">{{ $verificationUrl }}</a></p>
            <p>This verification link will expire in 24 hours.</p>
            <p>If you didn't change your email address, please contact support immediately.</p>
            <p>Best regards,<br>Nexus SMS Team</p>
        </div>
        <div class="footer">
            <p>&copy; {{ date('Y') }} Nexus SMS. All rights reserved.</p>
        </div>
    </div>
</body>
</html>
