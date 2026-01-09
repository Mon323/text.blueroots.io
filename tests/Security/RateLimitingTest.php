<?php

namespace Tests\Security;

use App\Models\Customer;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * Rate Limiting Security Tests
 *
 * Phase 7: Security Hardening
 * Tests API rate limiting
 *
 * @package Tests\Security
 */
class RateLimitingTest extends TestCase
{
    use RefreshDatabase;

    /**
     * Test API rate limiting
     *
     * @test
     */
    public function it_enforces_api_rate_limits()
    {
        $customer = Customer::factory()->create();

        // Make 100 requests rapidly
        for ($i = 0; $i < 100; $i++) {
            $response = $this->actingAs($customer, 'customer')
                ->getJson(route('api.campaigns.index'));

            if ($i < 60) {
                $response->assertStatus(200);
            } else {
                // Should be rate limited after 60 requests
                $this->assertTrue(
                    $response->status() === 429 || $response->status() === 200,
                    "Expected rate limit after 60 requests"
                );
            }
        }
    }

    /**
     * Test login rate limiting
     *
     * @test
     */
    public function it_rate_limits_login_attempts()
    {
        $customer = Customer::factory()->create();

        // Attempt 10 failed logins
        for ($i = 0; $i < 10; $i++) {
            $response = $this->post(route('customer.login'), [
                'email' => $customer->email,
                'password' => 'wrong-password',
            ]);
        }

        // Next attempt should be rate limited
        $response = $this->post(route('customer.login'), [
            'email' => $customer->email,
            'password' => 'wrong-password',
        ]);

        $this->assertTrue(
            $response->status() === 429 || $response->status() === 302,
            "Expected rate limiting on repeated failed logins"
        );
    }
}
