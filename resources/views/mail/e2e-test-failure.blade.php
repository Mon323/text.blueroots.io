<!doctype html>
<html>
<head>
    <meta name="viewport" content="width=device-width" />
    <meta http-equiv="Content-Type" content="text/html; charset=UTF-8" />
    <title>E2E Tests Failed</title>
    <style>
        body { background-color: #f6f6f6; font-family: sans-serif; font-size: 14px; line-height: 1.4; margin: 0; padding: 0; }
        .body { background-color: #f6f6f6; width: 100%; }
        .container { display: block; margin: 0 auto; max-width: 580px; padding: 10px; width: 580px; }
        .content { box-sizing: border-box; display: block; margin: 0 auto; max-width: 580px; padding: 10px; }
        .main { background: #ffffff; border-radius: 3px; width: 100%; }
        .wrapper { box-sizing: border-box; padding: 20px; }
        h1 { font-size: 24px; font-weight: 400; margin: 0 0 30px; }
        h2 { font-size: 18px; font-weight: 400; margin: 20px 0 10px; }
        p { font-size: 14px; font-weight: normal; margin: 0 0 15px; }
        .alert { background-color: #dc3545; color: #ffffff; padding: 15px; border-radius: 5px; margin-bottom: 20px; }
        .alert.warning { background-color: #ffc107; color: #000000; }
        .info-table { width: 100%; border-collapse: collapse; margin-bottom: 20px; }
        .info-table td { padding: 8px; border-bottom: 1px solid #eee; }
        .info-table td:first-child { font-weight: bold; width: 40%; }
        .failed-test { background-color: #fff5f5; border-left: 4px solid #dc3545; padding: 10px; margin-bottom: 10px; }
        .failed-test .test-name { font-weight: bold; color: #dc3545; }
        .failed-test .error-message { color: #666; font-size: 12px; margin-top: 5px; }
        .failed-test .screenshot { color: #0066cc; font-size: 12px; margin-top: 5px; }
        .footer { clear: both; margin-top: 10px; text-align: center; width: 100%; }
        .footer td, .footer p, .footer span, .footer a { color: #999999; font-size: 12px; text-align: center; }
        .status-passed { color: #28a745; }
        .status-failed { color: #dc3545; }
        .status-error { color: #dc3545; font-weight: bold; }
    </style>
</head>
<body>
    <table role="presentation" border="0" cellpadding="0" cellspacing="0" class="body">
        <tr>
            <td>&nbsp;</td>
            <td class="container">
                <div class="content">
                    <table role="presentation" class="main">
                        <tr>
                            <td class="wrapper">
                                <table role="presentation" border="0" cellpadding="0" cellspacing="0">
                                    <tr>
                                        <td>
                                            <div class="alert{{ $status === 'error' ? '' : ' warning' }}">
                                                E2E Tests {{ strtoupper($status) }}
                                            </div>

                                            <h1>E2E Test Run Report</h1>

                                            <table class="info-table">
                                                <tr>
                                                    <td>Run ID</td>
                                                    <td>{{ $runId }}</td>
                                                </tr>
                                                <tr>
                                                    <td>Trigger Type</td>
                                                    <td>{{ ucfirst($triggerType) }}</td>
                                                </tr>
                                                <tr>
                                                    <td>Status</td>
                                                    <td class="status-{{ $status }}">{{ strtoupper($status) }}</td>
                                                </tr>
                                                <tr>
                                                    <td>Started At</td>
                                                    <td>{{ $startedAt->format('Y-m-d H:i:s') }} UTC</td>
                                                </tr>
                                                @if($completedAt)
                                                <tr>
                                                    <td>Completed At</td>
                                                    <td>{{ $completedAt->format('Y-m-d H:i:s') }} UTC</td>
                                                </tr>
                                                @endif
                                                <tr>
                                                    <td>Duration</td>
                                                    <td>{{ $durationSeconds }} seconds</td>
                                                </tr>
                                                <tr>
                                                    <td>Tests Passed</td>
                                                    <td class="status-passed">{{ $passedCount }}</td>
                                                </tr>
                                                <tr>
                                                    <td>Tests Failed</td>
                                                    <td class="status-failed">{{ $failedCount }}</td>
                                                </tr>
                                                @if($commitHash)
                                                <tr>
                                                    <td>Commit Hash</td>
                                                    <td><code>{{ $commitHash }}</code></td>
                                                </tr>
                                                @endif
                                            </table>

                                            @if(count($failedTests) > 0)
                                            <h2>Failed Tests</h2>
                                            @foreach($failedTests as $test)
                                            <div class="failed-test">
                                                <div class="test-name">{{ $test->testName }}</div>
                                                @if($test->errorMessage)
                                                <div class="error-message">{{ $test->errorMessage }}</div>
                                                @endif
                                                @if($test->screenshotPath)
                                                <div class="screenshot">Screenshot: {{ $test->screenshotPath }}</div>
                                                @endif
                                            </div>
                                            @endforeach
                                            @endif

                                            @if($artifactsPath)
                                            <p>Full artifacts available at: <code>{{ $artifactsPath }}</code></p>
                                            @endif

                                            <p>Please investigate and fix the failing tests.</p>
                                            <p>Best regards,<br>Nexus SMS Automation</p>
                                        </td>
                                    </tr>
                                </table>
                            </td>
                        </tr>
                    </table>
                    <div class="footer">
                        <table role="presentation" border="0" cellpadding="0" cellspacing="0">
                            <tr>
                                <td class="content-block">
                                    <span>&copy; {{ date('Y') }} Nexus SMS. All rights reserved.</span>
                                </td>
                            </tr>
                        </table>
                    </div>
                </div>
            </td>
            <td>&nbsp;</td>
        </tr>
    </table>
</body>
</html>
