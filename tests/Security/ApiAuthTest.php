<?php

namespace Tests\Security;

use App\Models\Customer;
use App\Models\AuthorizationToken;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * API Authentication Security Tests
 *
 * Phase 7: Security Hardening
 * Tests API token validation and security
 *
 * @package Tests\Security
 */
class ApiAuthTest extends TestCase
{
    use RefreshDatabase;

    /**
     * Test API requires authentication
     *
     * @test
     */
    public function api_requires_authentication()
    {
        $response = $this->getJson(route('api.campaigns.index'));

        $response->assertStatus(401);
    }

    /**
     * Test invalid API token is rejected
     *
     * @test
     */
    public function it_rejects_invalid_api_tokens()
    {
        $response = $this->withHeaders([
            'Authorization' => 'Bearer invalid-token-12345',
        ])->getJson(route('api.campaigns.index'));

        $response->assertStatus(401);
    }

    /**
     * Test valid API token grants access
     *
     * @test
     */
    public function it_accepts_valid_api_tokens()
    {
        $customer = Customer::factory()->create();

        $token = AuthorizationToken::create([
            'customer_id' => $customer->id,
            'token' => 'valid-token-' . uniqid(),
            'status' => 'active',
        ]);

        $response = $this->withHeaders([
            'Authorization' => 'Bearer ' . $token->token,
        ])->getJson(route('api.campaigns.index'));

        $response->assertStatus(200);
    }

    /**
     * Test expired tokens are rejected
     *
     * @test
     */
    public function it_rejects_expired_tokens()
    {
        $customer = Customer::factory()->create();

        $token = AuthorizationToken::create([
            'customer_id' => $customer->id,
            'token' => 'expired-token-' . uniqid(),
            'status' => 'inactive',
        ]);

        $response = $this->withHeaders([
            'Authorization' => 'Bearer ' . $token->token,
        ])->getJson(route('api.campaigns.index'));

        $response->assertStatus(401);
    }
}
