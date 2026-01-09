<!doctype html>
<html>
<head>
    <meta name="viewport" content="width=device-width" />
    <meta http-equiv="Content-Type" content="text/html; charset=UTF-8" />
    <title>Number Removed</title>
    <style>
        body { background-color: #f6f6f6; font-family: sans-serif; font-size: 14px; line-height: 1.4; margin: 0; padding: 0; }
        .container { display: block; margin: 0 auto; max-width: 580px; padding: 20px; }
        .main { background: #ffffff; border-radius: 3px; padding: 30px; }
        h1 { font-size: 24px; margin: 0 0 20px; }
        p { margin: 0 0 15px; }
        .removal-details { background: #fff9e6; padding: 15px; border-left: 4px solid #f39c12; margin: 20px 0; }
        .footer { color: #999999; font-size: 12px; text-align: center; margin-top: 20px; }
    </style>
</head>
<body>
    <div class="container">
        <div class="main">
            <h1>Number Removed from Your Account</h1>
            <p>Hello {{ $customerName }},</p>
            <p>This email confirms that the following number has been removed from your Nexus SMS account:</p>
            <div class="removal-details">
                <strong>Number:</strong> {{ $number }}<br>
                <strong>Removal Date:</strong> {{ $removalDate }}
            </div>
            <p>If you didn't request this removal or believe this was done in error, please contact our support team immediately.</p>
            <p>Best regards,<br>Nexus SMS Team</p>
        </div>
        <div class="footer">
            <p>&copy; {{ date('Y') }} Nexus SMS. All rights reserved.</p>
        </div>
    </div>
</body>
</html>
