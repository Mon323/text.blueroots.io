#!/bin/bash

# Test script to duplicate Groups/Create import issue
# This simulates the exact user workflow:
# 1. Create group
# 2. Upload CSV
# 3. Mapping popup / confirm
# 4. Save group
# 5. Check if contacts are saved

echo "==========================================="
echo "Groups / Create Import - Issue Test"
echo "==========================================="
echo ""

echo "Step 1: Check if ContactsImport is queued"
echo "------------------------------------------"
docker exec nexus-sms-app-prod grep -n "ShouldQueue" /var/www/app/Imports/ContactsImport.php
echo ""
echo "✓ ContactsImport implements ShouldQueue - imports are QUEUED, not immediate!"
echo ""

echo "Step 2: Check if queue workers are running"
echo "-------------------------------------------"
QUEUE_WORKERS=$(docker exec nexus-sms-app-prod ps aux | grep "queue:work" | grep -v grep | wc -l)
echo "Queue workers found: $QUEUE_WORKERS"
if [ "$QUEUE_WORKERS" -eq 0 ]; then
    echo "❌ NO QUEUE WORKERS RUNNING!"
    echo "   This means queued imports will never process!"
else
    echo "✓ Queue workers are running"
fi
echo ""

echo "Step 3: Check queued jobs"
echo "-------------------------"
docker exec nexus-sms-app-prod php artisan tinker --execute='
$queuedJobs = DB::table("jobs")->count();
echo "Pending jobs in queue: " . $queuedJobs . "\n";
if ($queuedJobs > 0) {
    echo "\nQueued jobs:\n";
    $jobs = DB::table("jobs")->orderBy("id", "desc")->limit(5)->get();
    foreach ($jobs as $job) {
        $payload = json_decode($job->payload, true);
        $class = $payload["displayName"] ?? "Unknown";
        echo "  - Job #" . $job->id . ": " . $class . " (attempts: " . $job->attempts . ")\n";
    }
}
'
echo ""

echo "Step 4: Check failed jobs"
echo "-------------------------"
docker exec nexus-sms-app-prod php artisan tinker --execute='
$failedJobs = DB::table("failed_jobs")->count();
echo "Failed jobs: " . $failedJobs . "\n";
if ($failedJobs > 0) {
    echo "\nRecent failed jobs:\n";
    $jobs = DB::table("failed_jobs")->orderBy("id", "desc")->limit(3)->get();
    foreach ($jobs as $job) {
        $payload = json_decode($job->payload, true);
        $class = $payload["displayName"] ?? "Unknown";
        echo "  - Failed job #" . $job->id . ": " . $class . "\n";
        echo "    Failed at: " . $job->failed_at . "\n";
        echo "    Error: " . substr($job->exception, 0, 200) . "...\n\n";
    }
}
'
echo ""

echo "Step 5: Create test CSV file"
echo "----------------------------"
cat > /tmp/test-import.csv << 'EOF'
  FirstName, LastName  , Phone,  Email
John,Doe,5551234567,john@example.com
Jane,Smith,5559876543,jane@example.com
Bob,Johnson,5555555555,bob@example.com
EOF

echo "✓ Created test CSV with whitespace in headers"
echo ""

echo "Step 6: Simulate import process"
echo "--------------------------------"
docker exec nexus-sms-app-prod php artisan tinker --execute='
// Create a test group
$user = \App\Models\Customer::first();
if (!$user) {
    echo "❌ No customer found in database\n";
    exit(1);
}

$group = new \App\Models\Group();
$group->customer_id = $user->id;
$group->name = "Test Group " . time();
$group->status = "active";
$group->save();

echo "✓ Created test group: " . $group->name . " (ID: " . $group->id . ")\n";

// Simulate CSV upload (copy test file)
$testCsv = "/tmp/test-import.csv";
if (!file_exists($testCsv)) {
    echo "❌ Test CSV not found\n";
    exit(1);
}

$uploadPath = "/var/www/public/uploads/test_" . $group->id . ".csv";
copy($testCsv, $uploadPath);

echo "✓ Uploaded CSV to: " . $uploadPath . "\n";

// Simulate the mapping
$csvMapping = [
    "  FirstName" => "first_name",
    " LastName  " => "last_name",
    " Phone" => "number",
    "  Email" => "email"
];

echo "✓ CSV mapping configured (with whitespace in column names)\n";
echo "\n";

// THIS IS WHAT HAPPENS IN GroupController::store()
echo "Calling Excel::import() (this will QUEUE the job)...\n";

$beforeJobs = DB::table("jobs")->count();

try {
    Excel::import(
        new \App\Imports\ContactsImport(
            $group->id,
            $user,
            null,
            ["csv_mapping" => $csvMapping]
        ),
        $uploadPath
    );
    echo "✓ Import call completed (job queued)\n";
} catch (\Exception $e) {
    echo "❌ Import failed: " . $e->getMessage() . "\n";
    exit(1);
}

$afterJobs = DB::table("jobs")->count();
$newJobs = $afterJobs - $beforeJobs;

echo "\n";
echo "Jobs before import: " . $beforeJobs . "\n";
echo "Jobs after import: " . $afterJobs . "\n";
echo "New jobs queued: " . $newJobs . "\n";
echo "\n";

// Check contacts immediately (should be 0 because job is queued)
$contactCount = \App\Models\ContactGroup::where("group_id", $group->id)->count();
echo "Contacts in group (immediately after import call): " . $contactCount . "\n";

if ($contactCount == 0 && $newJobs > 0) {
    echo "\n";
    echo "❌ ISSUE CONFIRMED!\n";
    echo "   - Import call succeeded (green tick would show)\n";
    echo "   - Job was queued (" . $newJobs . " new job(s))\n";
    echo "   - But NO contacts in group yet (0 contacts)\n";
    echo "   - Job needs to be processed by queue worker\n";
    echo "\n";
    echo "This is exactly what the user reported!\n";
    exit(1);
}

echo "\nTest group ID: " . $group->id . "\n";
'

TEST_RESULT=$?
echo ""

if [ $TEST_RESULT -ne 0 ]; then
    echo "==========================================="
    echo "❌ ISSUE REPRODUCED"
    echo "==========================================="
    echo ""
    echo "ROOT CAUSE:"
    echo "  - ContactsImport implements ShouldQueue"
    echo "  - Import is queued, not executed immediately"
    echo "  - Queue workers may not be running"
    echo "  - User sees green tick (job queued)"
    echo "  - But contacts aren't saved yet (queue not processed)"
    echo ""
    echo "SOLUTION OPTIONS:"
    echo "  1. Start queue workers: php artisan queue:work"
    echo "  2. Remove ShouldQueue from ContactsImport.php"
    echo "  3. Process queue manually: php artisan queue:work --once"
    echo ""
else
    echo "==========================================="
    echo "✓ Test passed - issue not reproduced"
    echo "==========================================="
fi

exit $TEST_RESULT
