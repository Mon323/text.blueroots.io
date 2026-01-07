<?php
require_once 'vendor/autoload.php';

// Load Laravel environment
$app = require_once 'bootstrap/app.php';
$kernel = $app->make(Illuminate\Contracts\Console\Kernel::class);
$kernel->bootstrap();

use Illuminate\Support\Facades\DB;

echo "Creating 20,000 GUARANTEED UNIQUE dummy contacts...\n";
echo "Using sequential 555 numbers for 100% uniqueness\n\n";

// Create new group first
DB::table('groups')->insert([
    'customer_id' => 9,
    'name' => 'GUARANTEED 20K UNIQUE Sequential',
    'status' => 'active',
    'created_at' => now(),
    'updated_at' => now()
]);

$groupId = DB::getPdo()->lastInsertId();
echo "Created new group ID: $groupId\n\n";

$batchSize = 1000;
$totalNumbers = 20000;

$contacts = [];
$batch = 0;

for ($i = 1; $i <= $totalNumbers; $i++) {
    // Sequential unique numbers: 5550000001, 5550000002, etc.
    $phoneNumber = '555' . str_pad($i, 7, '0', STR_PAD_LEFT);

    // Generate unique names
    $firstNames = ['john', 'jane', 'mike', 'sarah', 'alex', 'emily', 'david', 'lisa', 'chris', 'anna'];
    $lastNames = ['smith', 'johnson', 'williams', 'brown', 'jones', 'garcia', 'miller', 'davis', 'rodriguez', 'martinez'];

    $firstName = $firstNames[($i - 1) % count($firstNames)] . $i;
    $lastName = $lastNames[($i - 1) % count($lastNames)] . $i;

    $contacts[] = [
        'customer_id' => 9,
        'number' => $phoneNumber,
        'contact_dial_code' => '1',
        'first_name' => $firstName,
        'last_name' => $lastName,
        'label_id' => 1,
        'created_at' => now(),
        'updated_at' => now()
    ];

    // Insert in batches
    if (count($contacts) >= $batchSize) {
        $batch++;
        echo "Inserting batch $batch (" . count($contacts) . " sequential contacts)...\n";

        // Insert contacts
        DB::table('contacts')->insert($contacts);

        // Get contact IDs for the batch
        $lastContactId = DB::getPdo()->lastInsertId();
        $firstContactId = $lastContactId - count($contacts) + 1;

        // Create contact_groups relationships
        $contactGroups = [];
        for ($j = 0; $j < count($contacts); $j++) {
            $contactGroups[] = [
                'customer_id' => 9,
                'contact_id' => $firstContactId + $j,
                'group_id' => $groupId,
                'created_at' => now(),
                'updated_at' => now()
            ];
        }

        DB::table('contact_groups')->insert($contactGroups);
        $contacts = []; // Reset

        echo "Batch $batch completed. Progress: " . ($batch * $batchSize) . "/$totalNumbers\n";
    }
}

echo "\n✅ Successfully generated $totalNumbers GUARANTEED UNIQUE dummy contacts!\n";

// Verify uniqueness
$totalInserted = DB::table('contact_groups')->where('group_id', $groupId)->count();
$uniqueNumbers = DB::table('contacts')
    ->join('contact_groups', 'contacts.id', '=', 'contact_groups.contact_id')
    ->where('contact_groups.group_id', $groupId)
    ->distinct('contacts.number')
    ->count();

echo "Final Verification:\n";
echo "- Total contacts: $totalInserted\n";
echo "- Unique numbers: $uniqueNumbers\n";

if ($totalInserted == $uniqueNumbers && $uniqueNumbers == 20000) {
    echo "✅ PERFECT: All 20,000 numbers are 100% unique!\n";
} else {
    echo "❌ ISSUE: Found duplicates!\n";
}

// Show sample numbers
$samples = DB::table('contacts')
    ->join('contact_groups', 'contacts.id', '=', 'contact_groups.contact_id')
    ->where('contact_groups.group_id', $groupId)
    ->orderBy('contacts.number')
    ->limit(5)
    ->get(['contacts.number', 'contacts.contact_dial_code', 'contacts.first_name', 'contacts.last_name']);

echo "\nFirst 5 sample numbers:\n";
echo "number\t\tcountry_code\tFirst_name\tLast_name\n";
echo "----------------------------------------\n";
foreach($samples as $contact) {
    echo $contact->number . "\t" . $contact->contact_dial_code . "\t\t" . $contact->first_name . "\t" . $contact->last_name . "\n";
}

// Show last 5 numbers
$lastSamples = DB::table('contacts')
    ->join('contact_groups', 'contacts.id', '=', 'contact_groups.contact_id')
    ->where('contact_groups.group_id', $groupId)
    ->orderBy('contacts.number', 'desc')
    ->limit(5)
    ->get(['contacts.number', 'contacts.contact_dial_code', 'contacts.first_name', 'contacts.last_name']);

echo "\nLast 5 sample numbers:\n";
echo "number\t\tcountry_code\tFirst_name\tLast_name\n";
echo "----------------------------------------\n";
foreach($lastSamples as $contact) {
    echo $contact->number . "\t" . $contact->contact_dial_code . "\t\t" . $contact->first_name . "\t" . $contact->last_name . "\n";
}

echo "\n✅ Ready for 20K speed test!\n";
echo "✅ All numbers use 555 reserved range (sequential 5550000001-5550020000)\n";
echo "✅ Group ID: $groupId\n";
echo "✅ Group Name: 'GUARANTEED 20K UNIQUE Sequential'\n";