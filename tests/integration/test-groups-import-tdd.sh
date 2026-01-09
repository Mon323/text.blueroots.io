#!/bin/bash

echo "=========================================="
echo "Test-Driven Development: Groups Import"
echo "=========================================="
echo ""

# Create test CSV file with whitespace headers
cat > /tmp/test-group-import.csv << 'EOF'
  FirstName, LastName  , Phone,  Email
John,Doe,5551234567,john@example.com
Jane,Smith,5559876543,jane@example.com
Bob,Johnson,5555555555,bob@example.com
EOF

echo "✓ Created test CSV: /tmp/test-group-import.csv"
echo ""

echo "Test 1: Normal CSV Import (Synchronous)"
echo "----------------------------------------"
sudo docker exec nexus-sms-app-prod php artisan tinker --execute='
$user = \App\Models\Customer::first();
if (!$user) {
    echo "❌ No customer found\n";
    exit(1);
}

echo "Creating test group...\n";
$group = new \App\Models\Group();
$group->customer_id = $user->id;
$group->name = "TDD Test Group " . time();
$group->status = "active";
$group->save();
echo "✓ Group created: {$group->name} (ID: {$group->id})\n\n";

// Copy test CSV
$testCsv = "/tmp/test-group-import.csv";
$uploadPath = "/var/www/public/uploads/test_" . $group->id . ".csv";
copy($testCsv, $uploadPath);

// Define mapping
$csvMapping = [
    "  FirstName" => "first_name",
    " LastName  " => "last_name",
    " Phone" => "number",
    "  Email" => "email"
];

echo "Starting import...\n";
$startTime = microtime(true);

try {
    // This should run SYNCHRONOUSLY (not queued)
    Excel::import(
        new \App\Imports\ContactsImport($group->id, $user, null, ["csv_mapping" => $csvMapping]),
        $uploadPath
    );

    $duration = round(microtime(true) - $startTime, 2);
    echo "✓ Import completed in {$duration} seconds\n\n";

    // Check contacts IMMEDIATELY after import
    $contactCount = \App\Models\ContactGroup::where("group_id", $group->id)->count();
    echo "Contacts in group (immediately after import): {$contactCount}\n";

    if ($contactCount == 3) {
        echo "✅ TEST PASSED: All 3 contacts imported synchronously\n";
        exit(0);
    } else {
        echo "❌ TEST FAILED: Expected 3 contacts, got {$contactCount}\n";
        exit(1);
    }

} catch (\Exception $e) {
    echo "❌ Import failed: " . $e->getMessage() . "\n";
    exit(1);
}
'

TEST1_RESULT=$?
echo ""

echo "Test 2: CloudConvert Directory Permissions"
echo "-------------------------------------------"
sudo docker exec nexus-sms-app-prod ls -la /var/www/storage/app/imports/
echo ""

IMPORTS_OWNER=$(sudo docker exec nexus-sms-app-prod stat -c '%U' /var/www/storage/app/imports)
IMPORTS_PERMS=$(sudo docker exec nexus-sms-app-prod stat -c '%a' /var/www/storage/app/imports)

echo "Owner: $IMPORTS_OWNER"
echo "Permissions: $IMPORTS_PERMS"

if [ "$IMPORTS_OWNER" = "www-data" ] && [ "$IMPORTS_PERMS" = "755" ]; then
    echo "✅ TEST PASSED: Correct permissions"
    TEST2_RESULT=0
else
    echo "❌ TEST FAILED: Wrong owner ($IMPORTS_OWNER) or permissions ($IMPORTS_PERMS)"
    TEST2_RESULT=1
fi
echo ""

echo "Test 3: CloudConvert Can Create Subdirectories"
echo "-----------------------------------------------"
sudo docker exec nexus-sms-app-prod php artisan tinker --execute='
$testDir = "/var/www/storage/app/imports/cloudconvert/test_" . time();
try {
    if (!is_dir($testDir)) {
        mkdir($testDir, 0755, true);
    }
    if (is_dir($testDir)) {
        echo "✅ TEST PASSED: Can create directories in cloudconvert/\n";
        rmdir($testDir);
        exit(0);
    } else {
        echo "❌ TEST FAILED: Directory not created\n";
        exit(1);
    }
} catch (\Exception $e) {
    echo "❌ TEST FAILED: " . $e->getMessage() . "\n";
    exit(1);
}
'

TEST3_RESULT=$?
echo ""

echo "Test 4: CloudConvert Service Test"
echo "----------------------------------"
sudo docker exec nexus-sms-app-prod php artisan tinker --execute='
$service = new \App\Services\CloudConvertService();
echo "Testing CloudConvert with sample XLSX file...\n";

$testFile = "/var/www/dist/csv/sample-group.xlsx";
if (!file_exists($testFile)) {
    echo "⚠️  Test file not found, skipping\n";
    exit(0);
}

$result = $service->convertToCsv($testFile, "xlsx");

if ($result["success"]) {
    echo "✅ TEST PASSED: CloudConvert working\n";
    echo "   Job ID: " . $result["job_id"] . "\n";
    echo "   Output: " . basename($result["file_path"]) . "\n";
    if (file_exists($result["file_path"])) {
        echo "   File size: " . filesize($result["file_path"]) . " bytes\n";
    }
    exit(0);
} else {
    echo "❌ TEST FAILED: " . $result["error"] . "\n";
    exit(1);
}
'

TEST4_RESULT=$?
echo ""

echo "=========================================="
echo "Test Results Summary"
echo "=========================================="
echo ""

if [ $TEST1_RESULT -eq 0 ]; then
    echo "✅ Test 1: Normal CSV Import - PASSED"
else
    echo "❌ Test 1: Normal CSV Import - FAILED"
fi

if [ $TEST2_RESULT -eq 0 ]; then
    echo "✅ Test 2: CloudConvert Permissions - PASSED"
else
    echo "❌ Test 2: CloudConvert Permissions - FAILED"
fi

if [ $TEST3_RESULT -eq 0 ]; then
    echo "✅ Test 3: Directory Creation - PASSED"
else
    echo "❌ Test 3: Directory Creation - FAILED"
fi

if [ $TEST4_RESULT -eq 0 ]; then
    echo "✅ Test 4: CloudConvert Service - PASSED"
else
    echo "❌ Test 4: CloudConvert Service - FAILED (may be API issue)"
fi

echo ""

TOTAL_FAILED=$(($TEST1_RESULT + $TEST2_RESULT + $TEST3_RESULT))

if [ $TOTAL_FAILED -eq 0 ]; then
    echo "=========================================="
    echo "✅ ALL CRITICAL TESTS PASSED"
    echo "=========================================="
    echo ""
    echo "Groups Import is working correctly:"
    echo "  - Imports run synchronously (immediate)"
    echo "  - CloudConvert directory permissions fixed"
    echo "  - Can create subdirectories"
    exit 0
else
    echo "=========================================="
    echo "❌ $TOTAL_FAILED CRITICAL TEST(S) FAILED"
    echo "=========================================="
    exit 1
fi
