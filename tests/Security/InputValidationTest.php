<?php

namespace Tests\Security;

use App\Models\Customer;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * Input Validation Security Tests
 *
 * Phase 7: Security Hardening
 * Tests XSS and SQL injection prevention
 *
 * @package Tests\Security
 */
class InputValidationTest extends TestCase
{
    use RefreshDatabase;

    /**
     * Test XSS prevention in campaign messages
     *
     * @test
     */
    public function it_prevents_xss_in_campaign_messages()
    {
        $customer = Customer::factory()->create();

        $xssPayload = '<script>alert("XSS")</script>';

        $response = $this->actingAs($customer, 'customer')
            ->post(route('customer.campaign.store'), [
                'name' => 'Test Campaign',
                'message' => $xssPayload,
            ]);

        // XSS should be escaped or rejected
        $this->assertDatabaseMissing('campaigns', [
            'message' => $xssPayload,
        ]);
    }

    /**
     * Test SQL injection prevention
     *
     * @test
     */
    public function it_prevents_sql_injection()
    {
        $customer = Customer::factory()->create();

        $sqlPayload = "1' OR '1'='1";

        $response = $this->actingAs($customer, 'customer')
            ->get(route('customer.contacts.index', ['search' => $sqlPayload]));

        // Should not cause SQL error
        $response->assertStatus(200);
    }

    /**
     * Test HTML sanitization
     *
     * @test
     */
    public function it_sanitizes_html_input()
    {
        $customer = Customer::factory()->create();

        $htmlPayload = '<img src=x onerror=alert(1)>';

        $response = $this->actingAs($customer, 'customer')
            ->post(route('customer.profile.update'), [
                'first_name' => $htmlPayload,
            ]);

        // HTML should be sanitized
        $customer->refresh();
        $this->assertNotEquals($htmlPayload, $customer->first_name);
    }

    /**
     * Test file upload validation
     *
     * @test
     */
    public function it_validates_file_uploads()
    {
        $customer = Customer::factory()->create();

        // Attempt to upload PHP file
        $file = \Illuminate\Http\UploadedFile::fake()->create('malicious.php', 100);

        $response = $this->actingAs($customer, 'customer')
            ->post(route('customer.contacts.import'), [
                'file' => $file,
            ]);

        // Should be rejected
        $response->assertSessionHasErrors();
    }
}
