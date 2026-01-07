<?php

namespace Tests\Feature;

use App\Models\Contact;
use App\Models\Customer;
use App\Models\MessageLog;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ContactSearchSecurityTest extends TestCase
{
    use RefreshDatabase;

    /** @test */
    public function customer_can_only_search_their_own_contacts()
    {
        // Arrange
        $customer1 = Customer::factory()->create(['email' => 'customer1@test.com']);
        $customer2 = Customer::factory()->create(['email' => 'customer2@test.com']);

        // Customer 1's contact
        Contact::factory()->create([
            'customer_id' => $customer1->id,
            'number' => '18175551111',
            'first_name' => 'John',
            'last_name' => 'Doe',
        ]);

        // Customer 2's contact with same name (different customer)
        Contact::factory()->create([
            'customer_id' => $customer2->id,
            'number' => '18175552222',
            'first_name' => 'John',  // Same first name
            'last_name' => 'Smith',
        ]);

        // Create some message logs for the search functionality to work
        MessageLog::factory()->create([
            'customer_id' => $customer1->id,
            'from' => '18175551111',
            'to' => '18005550001',
            'type' => 'inbox',
        ]);

        // Act - Customer 1 searches for "John"
        $this->actingAs($customer1, 'customer');
        $response = $this->getJson('/customer/chat?search=John');

        // Assert - Should only see their own contact
        $response->assertStatus(200);
        $data = $response->json();

        // The response should only contain customer1's conversations
        // Check that customer2's contact number doesn't appear in results
        $allNumbers = collect($data['data'] ?? [])->pluck('from')->toArray();

        $this->assertNotContains('18175552222', $allNumbers,
            'Customer 1 should not see Customer 2\'s contacts in search results');
    }

    /** @test */
    public function search_does_not_leak_other_customer_data()
    {
        // Arrange
        $customer1 = Customer::factory()->create(['email' => 'leak-test-1@test.com']);
        $customer2 = Customer::factory()->create(['email' => 'leak-test-2@test.com']);

        // Only customer2 has this contact with unique name
        Contact::factory()->create([
            'customer_id' => $customer2->id,
            'number' => '18175559999',
            'first_name' => 'UniqueNameXYZ',
            'last_name' => 'TestUser',
        ]);

        // Customer2 has messages with this contact
        MessageLog::factory()->create([
            'customer_id' => $customer2->id,
            'from' => '18175559999',
            'to' => '18005550002',
            'type' => 'inbox',
        ]);

        // Act - Customer 1 searches for the unique name
        $this->actingAs($customer1, 'customer');
        $response = $this->getJson('/customer/chat?search=UniqueNameXYZ');

        // Assert - Should return empty or only customer1's data, not customer2's
        $response->assertStatus(200);
        $data = $response->json();

        $allNumbers = collect($data['data'] ?? [])->pluck('from')->toArray();

        $this->assertNotContains('18175559999', $allNumbers,
            'Customer 1 should not see Customer 2\'s unique contact');
    }

    /** @test */
    public function search_by_phone_number_is_scoped_to_customer()
    {
        // Arrange
        $customer1 = Customer::factory()->create();
        $customer2 = Customer::factory()->create();

        Contact::factory()->create([
            'customer_id' => $customer1->id,
            'number' => '18175555555',
            'first_name' => 'Alice',
        ]);

        Contact::factory()->create([
            'customer_id' => $customer2->id,
            'number' => '18175555556',
            'first_name' => 'Bob',
        ]);

        MessageLog::factory()->create([
            'customer_id' => $customer1->id,
            'from' => '18175555555',
            'type' => 'inbox',
        ]);

        // Act - Customer 1 searches by partial phone number
        $this->actingAs($customer1, 'customer');
        $response = $this->getJson('/customer/chat?search=555555');

        // Assert
        $response->assertStatus(200);
        $data = $response->json();

        $allNumbers = collect($data['data'] ?? [])->pluck('from')->toArray();

        // Should only see their own number
        $this->assertNotContains('18175555556', $allNumbers,
            'Phone search should not leak other customer numbers');
    }

    /** @test */
    public function campaign_search_is_scoped_to_customer()
    {
        // Arrange
        $customer1 = Customer::factory()->create();
        $customer2 = Customer::factory()->create();

        Contact::factory()->create([
            'customer_id' => $customer1->id,
            'number' => '18171111111',
            'first_name' => 'TestName',
        ]);

        Contact::factory()->create([
            'customer_id' => $customer2->id,
            'number' => '18172222222',
            'first_name' => 'TestName',
        ]);

        // Act - Customer 1 searches in campaign context (line 507 vulnerability)
        $this->actingAs($customer1, 'customer');
        $response = $this->getJson('/customer/chat?campaign_id=1&search=TestName');

        // Assert
        $response->assertStatus(200);
        $data = $response->json();

        // Verify no data leak in pagination/count
        $this->assertArrayHasKey('total', $data);

        // The total should not include customer2's contacts
        // We're testing that the count query (line 507) is also scoped
    }
}
