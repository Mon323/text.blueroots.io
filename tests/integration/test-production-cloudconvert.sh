#!/bin/bash

# CloudConvert Production Test Script
# Run this on the production server (104.131.137.200)

echo "========================================="
echo "CloudConvert API - Production Test"
echo "========================================="
echo ""

echo "Test 1: Verify CloudConvert API Key"
echo "-----------------------------------"
API_KEY_LENGTH=$(docker exec nexus-sms-app-prod bash -c 'grep CLOUDCONVERT_API_KEY /var/www/.env | cut -d= -f2 | wc -c')
if [ "$API_KEY_LENGTH" -gt 1000 ]; then
    echo "✅ API Key present ($API_KEY_LENGTH chars)"
else
    echo "❌ API Key missing or invalid ($API_KEY_LENGTH chars)"
    exit 1
fi
echo ""

echo "Test 2: Check Service Permissions"
echo "----------------------------------"
docker exec nexus-sms-app-prod ls -la /var/www/app/Services/CloudConvertService.php
echo ""

echo "Test 3: Test CloudConvert API with sample file"
echo "-----------------------------------------------"
docker exec nexus-sms-app-prod php artisan tinker --execute='
$service = new \App\Services\CloudConvertService();
echo "Converting sample-group.xlsx to CSV...\n";
$startTime = microtime(true);
$result = $service->convertToCsv("/var/www/dist/csv/sample-group.xlsx", "xlsx");
$duration = round(microtime(true) - $startTime, 2);
echo "\n";
if ($result["success"]) {
    echo "✅ SUCCESS: CloudConvert API is working!\n\n";
    echo "Details:\n";
    echo "  Job ID: " . $result["job_id"] . "\n";
    echo "  Duration: " . $duration . " seconds\n";
    echo "  Original: " . $result["original_format"] . "\n";
    echo "  Output: " . basename($result["file_path"]) . "\n";
    if (file_exists($result["file_path"])) {
        echo "  Size: " . number_format(filesize($result["file_path"])) . " bytes\n\n";
        echo "--- First 3 lines of converted CSV ---\n";
        $lines = array_slice(file($result["file_path"]), 0, 3);
        foreach ($lines as $line) echo $line;
        exit(0);
    }
} else {
    echo "❌ FAILED: " . $result["error"] . "\n";
    exit(1);
}
'

TEST_RESULT=$?
echo ""
echo "========================================="
if [ $TEST_RESULT -eq 0 ]; then
    echo "✅ ALL TESTS PASSED"
    echo "CloudConvert is ready for production use"
else
    echo "❌ TEST FAILED"
    echo "Check the error messages above"
fi
echo "========================================="

exit $TEST_RESULT
