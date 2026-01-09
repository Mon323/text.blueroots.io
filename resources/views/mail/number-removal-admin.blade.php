<!doctype html>
<html>
<head>
    <meta name="viewport" content="width=device-width" />
    <meta http-equiv="Content-Type" content="text/html; charset=UTF-8" />
    <title>Customer Removed Number</title>
    <style>
        body { background-color: #f6f6f6; font-family: sans-serif; font-size: 14px; line-height: 1.4; margin: 0; padding: 0; }
        .container { display: block; margin: 0 auto; max-width: 580px; padding: 20px; }
        .main { background: #ffffff; border-radius: 3px; padding: 30px; }
        h1 { font-size: 24px; margin: 0 0 20px; color: #e74c3c; }
        p { margin: 0 0 15px; }
        .removal-details { background: #fff5f5; padding: 15px; border-left: 4px solid #e74c3c; margin: 20px 0; }
        .footer { color: #999999; font-size: 12px; text-align: center; margin-top: 20px; }
    </style>
</head>
<body>
    <div class="container">
        <div class="main">
            <h1>Customer Removed Number</h1>
            <p>A customer has removed a phone number from their account.</p>
            <div class="removal-details">
                <strong>Customer:</strong> {{ $customerName }}<br>
                <strong>Email:</strong> {{ $customerEmail }}<br>
                <strong>Number:</strong> {{ $number }}<br>
                <strong>Removal Date:</strong> {{ $removalDate }}
            </div>
            <p>The number should now be available for other customers to purchase.</p>
            <p>Nexus SMS Admin System</p>
        </div>
        <div class="footer">
            <p>&copy; {{ date('Y') }} Nexus SMS. All rights reserved.</p>
        </div>
    </div>
</body>
</html>
