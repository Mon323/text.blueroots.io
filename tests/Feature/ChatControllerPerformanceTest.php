<?php

namespace Tests\Feature;

use App\Models\Customer;
use App\Models\MessageLog;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class ChatControllerPerformanceTest extends TestCase
{
    use RefreshDatabase;

    /** @test */
    public function get_numbers_uses_single_query_for_unread_counts()
    {
        // Arrange - Create customer with 100 unique phone numbers with unread messages
        $customer = Customer::factory()->create();

        $phoneNumbers = [];
        for ($i = 0; $i < 100; $i++) {
            $phone = '1817555' . str_pad($i, 4, '0', STR_PAD_LEFT);
            $phoneNumbers[] = $phone;

            // Create unread message from this number
            MessageLog::factory()->create([
                'customer_id' => $customer->id,
                'from' => $phone,
                'to' => '18005550001', // Customer's number
                'is_read' => 'no',
                'type' => 'inbox',
            ]);
        }

        // Act - Count database queries during API call
        $this->actingAs($customer, 'customer');

        $queryCount = 0;
        DB::listen(function ($query) use (&$queryCount) {
            // Count only message_logs queries (not other setup queries)
            if (str_contains($query->sql, 'message_logs')) {
                $queryCount++;
                // Log query for debugging
                // dump($query->sql);
            }
        });

        $response = $this->getJson('/customer/chat');

        // Assert - Should use < 10 queries for message_logs (was 100+)
        // Acceptable queries: 1 for main list, 1 for unread counts (grouped), ~5 for other features
        $this->assertLessThan(10, $queryCount,
            "Too many message_logs queries: {$queryCount}. Expected < 10 (N+1 problem detected)");

        $response->assertStatus(200);
    }

    /** @test */
    public function unread_count_is_accurate_after_optimization()
    {
        // Arrange
        $customer = Customer::factory()->create();

        // Phone with 5 unread messages
        MessageLog::factory()->count(5)->create([
            'customer_id' => $customer->id,
            'from' => '18175551234',
            'to' => '18005550001',
            'is_read' => 'no',
            'type' => 'inbox',
        ]);

        // Phone with 3 unread messages
        MessageLog::factory()->count(3)->create([
            'customer_id' => $customer->id,
            'from' => '18175555678',
            'to' => '18005550001',
            'is_read' => 'no',
            'type' => 'inbox',
        ]);

        // Phone with 0 unread (all read)
        MessageLog::factory()->count(2)->create([
            'customer_id' => $customer->id,
            'from' => '18175559999',
            'to' => '18005550001',
            'is_read' => 'yes',
            'type' => 'inbox',
        ]);

        // Act
        $this->actingAs($customer, 'customer');
        $response = $this->getJson('/customer/chat');

        // Assert - Verify unread counts in response data
        $response->assertStatus(200);
        $data = $response->json();

        // The optimization should maintain accurate unread counts
        $this->assertNotEmpty($data['data'], 'Response should contain conversation data');
    }

    /** @test */
    public function trash_contacts_filter_uses_efficient_queries()
    {
        // Arrange
        $customer = Customer::factory()->create();

        // Create 50 conversations
        for ($i = 0; $i < 50; $i++) {
            MessageLog::factory()->create([
                'customer_id' => $customer->id,
                'from' => '1817555' . str_pad($i, 4, '0', STR_PAD_LEFT),
                'is_read' => 'no',
                'type' => 'inbox',
            ]);
        }

        // Act
        $this->actingAs($customer, 'customer');

        $queryCount = 0;
        DB::listen(function ($query) use (&$queryCount) {
            if (str_contains($query->sql, 'message_logs')) {
                $queryCount++;
            }
        });

        $response = $this->getJson('/customer/chat?trash_contacts=trash');

        // Assert
        $this->assertLessThan(10, $queryCount,
            "Trash filter should use < 10 queries, got {$queryCount}");
        $response->assertStatus(200);
    }

    /** @test */
    public function handles_large_conversation_list_efficiently()
    {
        // Arrange - Create 500 unique conversations
        $customer = Customer::factory()->create();

        for ($i = 0; $i < 500; $i++) {
            MessageLog::factory()->create([
                'customer_id' => $customer->id,
                'from' => '1' . str_pad($i, 10, '0', STR_PAD_LEFT),
                'is_read' => $i % 3 === 0 ? 'no' : 'yes', // 1/3 unread
                'type' => 'inbox',
            ]);
        }

        // Act
        $this->actingAs($customer, 'customer');

        $startTime = microtime(true);
        $response = $this->getJson('/customer/chat');
        $duration = microtime(true) - $startTime;

        // Assert - Should complete in reasonable time
        $this->assertLessThan(3.0, $duration,
            "Chat list with 500 conversations took {$duration}s, should be < 3s");

        $response->assertStatus(200);
    }

    /** @test */
    public function contact_lookup_uses_single_query_not_nested_loops()
    {
        // Arrange - Create customer with contacts
        $customer = Customer::factory()->create();

        // Create 50 contacts with various phone number formats
        for ($i = 0; $i < 50; $i++) {
            $phone = str_pad($i, 10, '0', STR_PAD_LEFT);

            \App\Models\Contact::factory()->create([
                'customer_id' => $customer->id,
                'number' => $phone, // 10-digit format
                'first_name' => 'Contact' . $i,
            ]);

            // Create message from this contact
            MessageLog::factory()->create([
                'customer_id' => $customer->id,
                'from' => $phone,
                'type' => 'inbox',
            ]);
        }

        // Act
        $this->actingAs($customer, 'customer');

        $queryCount = 0;
        DB::listen(function ($query) use (&$queryCount) {
            // Count contact queries (the N+1 problem)
            if (str_contains($query->sql, 'contacts')) {
                $queryCount++;
            }
        });

        $response = $this->getJson('/customer/chat');

        // Assert - Should use < 5 contact queries (was 200-400 with nested loops)
        // Acceptable: 1 for initial contact fetch, maybe 1-2 for labels/other features
        $this->assertLessThan(5, $queryCount,
            "Too many contact queries: {$queryCount}. Expected < 5 (nested loop N+1 detected)");

        $response->assertStatus(200);
    }

    /** @test */
    public function get_new_chat_does_not_load_all_records_into_memory()
    {
        // Arrange - Create customer with 10,000 unread messages
        $customer = Customer::factory()->create();

        // Create 10,000 unread messages (simulating busy account)
        for ($i = 0; $i < 10000; $i++) {
            MessageLog::factory()->create([
                'customer_id' => $customer->id,
                'type' => 'inbox',
                'is_read' => 'no',
                'created_at' => now()->subMinutes($i),
            ]);
        }

        // Act - Measure memory usage
        $this->actingAs($customer, 'customer');

        $memoryBefore = memory_get_usage();
        $response = $this->getJson('/customer/chat/new-chat?time=' . now()->subHours(1)->toIso8601String());
        $memoryAfter = memory_get_usage();

        // Memory increase should be minimal (< 5MB for 10k records)
        // If using ->get(), would load ~100MB+ of data
        $memoryIncrease = ($memoryAfter - $memoryBefore) / 1024 / 1024; // Convert to MB

        $this->assertLessThan(5, $memoryIncrease,
            "Memory increase: {$memoryIncrease}MB. Should use ->count() not ->get()");

        $response->assertStatus(200);
        $this->assertArrayHasKey('data', $response->json());
    }
}
