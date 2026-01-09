<!doctype html>
<html>
<head>
    <meta name="viewport" content="width=device-width" />
    <meta http-equiv="Content-Type" content="text/html; charset=UTF-8" />
    <title>New Number Purchase Request</title>
    <style>
        body { background-color: #f6f6f6; font-family: sans-serif; font-size: 14px; line-height: 1.4; margin: 0; padding: 0; }
        .container { display: block; margin: 0 auto; max-width: 580px; padding: 20px; }
        .main { background: #ffffff; border-radius: 3px; padding: 30px; }
        h1 { font-size: 24px; margin: 0 0 20px; color: #e74c3c; }
        p { margin: 0 0 15px; }
        .request-details { background: #fff5f5; padding: 15px; border-left: 4px solid #e74c3c; margin: 20px 0; }
        .footer { color: #999999; font-size: 12px; text-align: center; margin-top: 20px; }
    </style>
</head>
<body>
    <div class="container">
        <div class="main">
            <h1>New Number Purchase Request</h1>
            <p>A customer has requested to purchase a phone number.</p>
            <div class="request-details">
                <strong>Customer:</strong> {{ $customerName }}<br>
                <strong>Email:</strong> {{ $customerEmail }}<br>
                <strong>Number:</strong> {{ $number }}<br>
                <strong>Price:</strong> ${{ $numberPrice }}<br>
                <strong>Request Date:</strong> {{ $requestDate }}
            </div>
            <p>Please review and process this number purchase request in the admin panel.</p>
            <p>Nexus SMS Admin System</p>
        </div>
        <div class="footer">
            <p>&copy; {{ date('Y') }} Nexus SMS. All rights reserved.</p>
        </div>
    </div>
</body>
</html>
