<!doctype html>
<html>
<head>
    <meta name="viewport" content="width=device-width" />
    <meta http-equiv="Content-Type" content="text/html; charset=UTF-8" />
    <title>Billing Plan Request Received</title>
    <style>
        body { background-color: #f6f6f6; font-family: sans-serif; font-size: 14px; line-height: 1.4; margin: 0; padding: 0; }
        .container { display: block; margin: 0 auto; max-width: 580px; padding: 20px; }
        .main { background: #ffffff; border-radius: 3px; padding: 30px; }
        h1 { font-size: 24px; margin: 0 0 20px; }
        p { margin: 0 0 15px; }
        .plan-details { background: #f9f9f9; padding: 15px; border-left: 4px solid #3498db; margin: 20px 0; }
        .footer { color: #999999; font-size: 12px; text-align: center; margin-top: 20px; }
    </style>
</head>
<body>
    <div class="container">
        <div class="main">
            <h1>Billing Plan Request Received</h1>
            <p>Hello {{ $customerName }},</p>
            <p>We have received your request to change your billing plan. Our team will review your request and contact you shortly.</p>
            <div class="plan-details">
                <strong>Requested Plan:</strong> {{ $planName }}<br>
                <strong>Price:</strong> ${{ number_format($planPrice, 2) }}<br>
                @if($planDescription)
                <strong>Description:</strong> {{ $planDescription }}
                @endif
            </div>
            <p>You will receive an email notification once your plan change has been processed.</p>
            <p>If you have any questions, please don't hesitate to contact our support team.</p>
            <p>Best regards,<br>Nexus SMS Team</p>
        </div>
        <div class="footer">
            <p>&copy; {{ date('Y') }} Nexus SMS. All rights reserved.</p>
        </div>
    </div>
</body>
</html>
