<?php

namespace Tests\Feature;

use App\Models\Campaign;
use App\Models\Customer;
use App\Models\SmsQueue;
use App\Models\Message;
use App\Models\CampaignStaff;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class CampaignBulkDeleteTest extends TestCase
{
    use RefreshDatabase;

    /** @test */
    public function bulk_delete_uses_efficient_queries()
    {
        // Arrange - Create 50 campaigns with related data
        $customer = Customer::factory()->create();

        $campaignIds = [];
        for ($i = 0; $i < 50; $i++) {
            $campaign = Campaign::factory()->create([
                'customer_id' => $customer->id,
                'title' => 'Campaign ' . $i,
                'status' => 'completed',
            ]);
            $campaignIds[] = $campaign->id;

            // Create related records for each campaign
            SmsQueue::factory()->count(10)->create([
                'campaign_id' => $campaign->id,
                'customer_id' => $customer->id,
            ]);

            Message::factory()->count(5)->create([
                'campaign_id' => $campaign->id,
                'customer_id' => $customer->id,
            ]);

            CampaignStaff::factory()->count(2)->create([
                'campaign_id' => $campaign->id,
            ]);
        }

        // Act - Count DELETE queries during bulk delete
        $this->actingAs($customer, 'customer');

        $deleteQueryCount = 0;
        DB::listen(function ($query) use (&$deleteQueryCount) {
            // Count only DELETE queries
            if (stripos($query->sql, 'delete') !== false) {
                $deleteQueryCount++;
                // dump($query->sql); // For debugging
            }
        });

        $response = $this->deleteJson('/customer/campaigns/bulk-delete', [
            'campaign_ids' => $campaignIds,
        ]);

        // Assert - Should use ~4 DELETE queries total, not 200
        // Expected: 1 for SmsQueue, 1 for Message, 1 for CampaignStaff, 1 for Campaign
        $this->assertLessThan(10, $deleteQueryCount,
            "Too many DELETE queries: {$deleteQueryCount}. Expected < 10 (4n problem detected)");

        $response->assertStatus(200);
    }

    /** @test */
    public function bulk_delete_removes_all_related_records()
    {
        // Arrange
        $customer = Customer::factory()->create();

        $campaign1 = Campaign::factory()->create([
            'customer_id' => $customer->id,
            'status' => 'completed',
        ]);
        $campaign2 = Campaign::factory()->create([
            'customer_id' => $customer->id,
            'status' => 'completed',
        ]);

        // Create related records
        SmsQueue::factory()->count(5)->create(['campaign_id' => $campaign1->id]);
        SmsQueue::factory()->count(5)->create(['campaign_id' => $campaign2->id]);

        Message::factory()->count(3)->create(['campaign_id' => $campaign1->id]);
        Message::factory()->count(3)->create(['campaign_id' => $campaign2->id]);

        CampaignStaff::factory()->count(2)->create(['campaign_id' => $campaign1->id]);
        CampaignStaff::factory()->count(2)->create(['campaign_id' => $campaign2->id]);

        // Act
        $this->actingAs($customer, 'customer');
        $response = $this->deleteJson('/customer/campaigns/bulk-delete', [
            'campaign_ids' => [$campaign1->id, $campaign2->id],
        ]);

        // Assert - All related records should be deleted
        $response->assertStatus(200);

        $this->assertEquals(0, Campaign::whereIn('id', [$campaign1->id, $campaign2->id])->count());
        $this->assertEquals(0, SmsQueue::whereIn('campaign_id', [$campaign1->id, $campaign2->id])->count());
        $this->assertEquals(0, Message::whereIn('campaign_id', [$campaign1->id, $campaign2->id])->count());
        $this->assertEquals(0, CampaignStaff::whereIn('campaign_id', [$campaign1->id, $campaign2->id])->count());
    }

    /** @test */
    public function bulk_delete_skips_running_campaigns()
    {
        // Arrange
        $customer = Customer::factory()->create();

        $completedCampaign = Campaign::factory()->create([
            'customer_id' => $customer->id,
            'status' => 'completed',
        ]);

        $runningCampaign = Campaign::factory()->create([
            'customer_id' => $customer->id,
            'status' => 'running',
        ]);

        // Act
        $this->actingAs($customer, 'customer');
        $response = $this->deleteJson('/customer/campaigns/bulk-delete', [
            'campaign_ids' => [$completedCampaign->id, $runningCampaign->id],
        ]);

        // Assert - Only completed campaign deleted
        $response->assertStatus(200);

        $this->assertNull(Campaign::find($completedCampaign->id));
        $this->assertNotNull(Campaign::find($runningCampaign->id));
    }

    /** @test */
    public function bulk_delete_only_deletes_customer_owned_campaigns()
    {
        // Arrange
        $customer1 = Customer::factory()->create();
        $customer2 = Customer::factory()->create();

        $customer1Campaign = Campaign::factory()->create([
            'customer_id' => $customer1->id,
            'status' => 'completed',
        ]);

        $customer2Campaign = Campaign::factory()->create([
            'customer_id' => $customer2->id,
            'status' => 'completed',
        ]);

        // Act - Customer 1 tries to delete both campaigns
        $this->actingAs($customer1, 'customer');
        $response = $this->deleteJson('/customer/campaigns/bulk-delete', [
            'campaign_ids' => [$customer1Campaign->id, $customer2Campaign->id],
        ]);

        // Assert - Only customer1's campaign should be deleted
        $response->assertStatus(200);

        $this->assertNull(Campaign::find($customer1Campaign->id));
        $this->assertNotNull(Campaign::find($customer2Campaign->id),
            'Customer should not be able to delete other customer campaigns');
    }
}
