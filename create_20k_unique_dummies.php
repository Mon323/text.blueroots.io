<?php
require_once 'vendor/autoload.php';

// Load Laravel environment
$app = require_once 'bootstrap/app.php';
$kernel = $app->make(Illuminate\Contracts\Console\Kernel::class);
$kernel->bootstrap();

use Illuminate\Support\Facades\DB;

echo "Creating 20,000 UNIQUE dummy contacts for speed testing...\n";
echo "Using 555 reserved range for safe testing\n\n";

// Create new group first
DB::table('groups')->insert([
    'customer_id' => 9,
    'name' => 'Speed Test 20K UNIQUE Numbers',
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

for ($i = 1; $i <= $totalNumbers; $i++) {
    // Generate UNIQUE 555 numbers with broader range
    $uniqueNumber = null;
    $attempts = 0;

    do {
        // Use 555-0xxx to 555-9xxx range for more variety
        $exchange = str_pad(rand(0, 999), 3, '0', STR_PAD_LEFT);
        $lineNumber = str_pad(rand(0, 9999), 4, '0', STR_PAD_LEFT);
        $phoneNumber = '555' . $exchange . $lineNumber;

        $attempts++;
        if ($attempts > 100) {
            // If we can't find unique in 100 tries, use sequential
            $phoneNumber = '555' . str_pad($i, 7, '0', STR_PAD_LEFT);
            break;
        }
    } while (in_array($phoneNumber, $generatedNumbers));

    $generatedNumbers[] = $phoneNumber;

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

echo "\n✅ Successfully generated $totalNumbers UNIQUE dummy contacts!\n";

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
    echo "✅ PERFECT: All 20,000 numbers are unique!\n";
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

echo "\n✅ Ready for 20K speed test with UNIQUE numbers!\n";
echo "✅ All numbers use safe 555 reserved range\n";
echo "✅ Group ID: $groupId\n";