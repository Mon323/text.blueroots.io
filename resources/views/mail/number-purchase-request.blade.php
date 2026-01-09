<!doctype html>
<html>
<head>
    <meta name="viewport" content="width=device-width" />
    <meta http-equiv="Content-Type" content="text/html; charset=UTF-8" />
    <title>Number Purchase Request Received</title>
    <style>
        body { background-color: #f6f6f6; font-family: sans-serif; font-size: 14px; line-height: 1.4; margin: 0; padding: 0; }
        .container { display: block; margin: 0 auto; max-width: 580px; padding: 20px; }
        .main { background: #ffffff; border-radius: 3px; padding: 30px; }
        h1 { font-size: 24px; margin: 0 0 20px; }
        p { margin: 0 0 15px; }
        .number-details { background: #f0f8ff; padding: 15px; border-left: 4px solid #2ecc71; margin: 20px 0; }
        .footer { color: #999999; font-size: 12px; text-align: center; margin-top: 20px; }
    </style>
</head>
<body>
    <div class="container">
        <div class="main">
            <h1>Number Purchase Request Received</h1>
            <p>Hello {{ $customerName }},</p>
            <p>We have received your request to purchase a phone number. Our team will process your request shortly.</p>
            <div class="number-details">
                <strong>Number:</strong> {{ $number }}<br>
                <strong>Price:</strong> ${{ $numberPrice }}
            </div>
            <p>You will receive an email notification once your number has been activated and is ready to use.</p>
            <p>Thank you for choosing Nexus SMS!</p>
            <p>Best regards,<br>Nexus SMS Team</p>
        </div>
        <div class="footer">
            <p>&copy; {{ date('Y') }} Nexus SMS. All rights reserved.</p>
        </div>
    </div>
</body>
</html>
