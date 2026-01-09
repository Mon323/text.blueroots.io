<?php

namespace Tests\Feature\Customer;

use App\Models\Customer;
use App\Models\Plan;
use App\Models\BillingRequest;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Mail;
use Tests\TestCase;

/**
 * Test Billing Request Email Notifications
 *
 * Tests for Phase 2: Email Notifications System
 * TDD Red Phase - Tests written first
 *
 * @package Tests\Feature\Customer
 */
class BillingNotificationTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        Mail::fake();
    }

    /**
     * Test billing request confirmation email is sent to customer
     *
     * @test
     */
    public function it_sends_billing_request_confirmation_email_to_customer()
    {
        // Arrange
        $customer = Customer::factory()->create([
            'email' => 'customer@test.com',
        ]);

        $plan = Plan::factory()->create([
            'name' => 'Premium Plan',
            'price' => 99.99,
            'status' => 'active',
            'added_by' => 'admin',
        ]);

        // Act
        $response = $this->actingAs($customer, 'customer')
            ->post(route('customer.billing.update'), [
                'id' => $plan->id,
            ]);

        // Assert
        $response->assertRedirect();
        $response->assertSessionHas('success');

        Mail::assertSent(\App\Mail\BillingRequestMail::class, function ($mail) use ($customer, $plan) {
            return $mail->hasTo($customer->email) &&
                   $mail->customer->id === $customer->id &&
                   $mail->plan->id === $plan->id;
        });
    }

    /**
     * Test billing request notification email is sent to admin
     *
     * @test
     */
    public function it_sends_billing_request_notification_to_admin()
    {
        // Arrange
        $customer = Customer::factory()->create();
        $plan = Plan::factory()->create([
            'status' => 'active',
            'added_by' => 'admin',
        ]);

        // Act
        $this->actingAs($customer, 'customer')
            ->post(route('customer.billing.update'), [
                'id' => $plan->id,
            ]);

        // Assert - Admin should receive notification
        Mail::assertSent(\App\Mail\BillingRequestAdminNotificationMail::class, function ($mail) use ($customer, $plan) {
            return $mail->customer->id === $customer->id &&
                   $mail->plan->id === $plan->id;
        });
    }

    /**
     * Test email contains plan details
     *
     * @test
     */
    public function billing_request_email_contains_plan_details()
    {
        // Arrange
        $customer = Customer::factory()->create();
        $plan = Plan::factory()->create([
            'name' => 'Enterprise Plan',
            'price' => 199.99,
            'status' => 'active',
            'added_by' => 'admin',
        ]);

        // Act
        $this->actingAs($customer, 'customer')
            ->post(route('customer.billing.update'), [
                'id' => $plan->id,
            ]);

        // Assert
        Mail::assertSent(\App\Mail\BillingRequestMail::class, function ($mail) use ($plan) {
            $rendered = $mail->render();

            return str_contains($rendered, $plan->name) &&
                   str_contains($rendered, (string)$plan->price);
        });
    }

    /**
     * Test no email sent if billing request already pending
     *
     * @test
     */
    public function it_does_not_send_email_if_request_already_pending()
    {
        // Arrange
        $customer = Customer::factory()->create();
        $plan = Plan::factory()->create([
            'status' => 'active',
            'added_by' => 'admin',
        ]);

        // Create existing pending request
        BillingRequest::create([
            'customer_id' => $customer->id,
            'plan_id' => $plan->id,
            'admin_id' => $plan->admin_id,
            'status' => 'pending',
        ]);

        Mail::fake(); // Reset mail fake after setup

        // Act
        $response = $this->actingAs($customer, 'customer')
            ->post(route('customer.billing.update'), [
                'id' => $plan->id,
            ]);

        // Assert
        $response->assertSessionHas('fail');
        Mail::assertNothingSent();
    }

    /**
     * Test billing request email includes customer information
     *
     * @test
     */
    public function billing_request_email_includes_customer_information()
    {
        // Arrange
        $customer = Customer::factory()->create([
            'first_name' => 'John',
            'last_name' => 'Doe',
            'email' => 'john.doe@test.com',
        ]);

        $plan = Plan::factory()->create([
            'status' => 'active',
            'added_by' => 'admin',
        ]);

        // Act
        $this->actingAs($customer, 'customer')
            ->post(route('customer.billing.update'), [
                'id' => $plan->id,
            ]);

        // Assert
        Mail::assertSent(\App\Mail\BillingRequestMail::class, function ($mail) use ($customer) {
            $rendered = $mail->render();

            return (str_contains($rendered, $customer->first_name) ||
                    str_contains($rendered, $customer->full_name));
        });
    }
}
