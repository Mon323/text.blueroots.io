<?php
require_once 'vendor/autoload.php';

// Load Laravel environment
$app = require_once 'bootstrap/app.php';
$kernel = $app->make(Illuminate\Contracts\Console\Kernel::class);
$kernel->bootstrap();

use Illuminate\Support\Facades\DB;

echo "Creating 20,000 PERFECTLY UNIQUE dummy contacts for speed testing...\n";
echo "Using 555 reserved range for safe testing\n\n";

// Create new group first
DB::table('groups')->insert([
    'customer_id' => 9,
    'name' => 'PERFECT 20K UNIQUE Test Numbers',
    'status' => 'active',
    'created_at' => now(),
    'updated_at' => now()
]);

$groupId = DB::getPdo()->lastInsertId();
echo "Created new group ID: $groupId\n\n";

$batchSize = 1000;
$totalNumbers = 20000;
$generatedNumbers = []; // Track to ensure uniqueness

$contacts = [];
$batch = 0;

// Pre-generate ALL unique numbers first to guarantee uniqueness
echo "Pre-generating 20,000 unique numbers...\n";
$baseNumber = 5550000000; // Start from 555-000-0000

for ($i = 0; $i < $totalNumbers; $i++) {
    $phoneNumber = strval($baseNumber + $i);
    $generatedNumbers[] = $phoneNumber;
}

echo "✅ Generated " . count($generatedNumbers) . " unique numbers\n";
echo "✅ Verification: " . count(array_unique($generatedNumbers)) . " are actually unique\n\n";

// Now create contacts using the pre-generated unique numbers
for ($i = 1; $i <= $totalNumbers; $i++) {
    $phoneNumber = $generatedNumbers[$i - 1];

    // Generate unique names
    $firstNames = ['john', 'jane', 'mike', 'sarah', 'alex', 'emily', 'david', 'lisa', 'chris', 'anna', 'james', 'mary', 'robert', 'patricia', 'michael', 'jennifer', 'william', 'linda', 'richard', 'elizabeth'];
    $lastNames = ['smith', 'johnson', 'williams', 'brown', 'jones', 'garcia', 'miller', 'davis', 'rodriguez', 'martinez', 'hernandez', 'lopez', 'gonzalez', 'wilson', 'anderson', 'thomas', 'taylor', 'moore', 'jackson', 'martin'];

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
        echo "Inserting batch $batch (" . count($contacts) . " unique contacts)...\n";

        // Insert contacts
        DB::table('contacts')->insert($contacts);

        // Get contact IDs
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

// Insert remaining contacts
if (!empty($contacts)) {
    $batch++;
    echo "Inserting final batch $batch (" . count($contacts) . " unique contacts)...\n";

    DB::table('contacts')->insert($contacts);
    $lastContactId = DB::getPdo()->lastInsertId();
    $firstContactId = $lastContactId - count($contacts) + 1;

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
    echo "Final batch completed.\n";
}

echo "\n✅ Successfully generated $totalNumbers PERFECTLY UNIQUE dummy contacts!\n";

// Verify uniqueness
$totalInserted = DB::table('contact_groups')->where('group_id', $groupId)->count();
$uniqueNumbers = DB::table('contacts')
    ->join('contact_groups', 'contacts.id', '=', 'contact_groups.contact_id')
    ->where('contact_groups.group_id', $groupId)
    ->distinct('contacts.number')
    ->count();

echo "Verification:\n";
echo "- Total contacts: $totalInserted\n";
echo "- Unique numbers: $uniqueNumbers\n";

if ($totalInserted == $uniqueNumbers && $uniqueNumbers == 20000) {
    echo "✅ PERFECT: All 20,000 numbers are 100% unique!\n";
} else {
    echo "❌ ISSUE: Numbers are not all unique!\n";
}

// Show samples
$samples = DB::table('contacts')
    ->join('contact_groups', 'contacts.id', '=', 'contact_groups.contact_id')
    ->where('contact_groups.group_id', $groupId)
    ->limit(10)
    ->get(['contacts.number', 'contacts.contact_dial_code', 'contacts.first_name', 'contacts.last_name']);

echo "\nSample Excel format data:\n";
echo "number\t\tcountry_code\tFirst_name\tLast_name\n";
echo "----------------------------------------\n";
foreach($samples as $contact) {
    echo $contact->number . "\t" . $contact->contact_dial_code . "\t\t" . $contact->first_name . "\t" . $contact->last_name . "\n";
}

echo "\n✅ Ready for 20K speed test with 100% UNIQUE numbers!\n";
echo "✅ All numbers use safe 555 reserved range (555-000-0000 to 555-199-9999)\n";
echo "✅ Group ID: $groupId\n";
echo "✅ Group Name: 'PERFECT 20K UNIQUE Test Numbers'\n";