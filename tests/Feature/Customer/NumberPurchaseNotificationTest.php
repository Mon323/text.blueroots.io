<?php

namespace Tests\Feature\Customer;

use App\Models\Customer;
use App\Models\Number;
use App\Models\NumberRequest;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Mail;
use Tests\TestCase;

/**
 * Test Number Purchase Email Notifications
 *
 * Tests for Phase 2: Email Notifications System
 * TDD Red Phase - Tests written first
 *
 * @package Tests\Feature\Customer
 */
class NumberPurchaseNotificationTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        Mail::fake();
    }

    /**
     * Test number purchase request email is sent to customer
     *
     * @test
     */
    public function it_sends_number_purchase_request_email_to_customer()
    {
        // Arrange
        $customer = Customer::factory()->create([
            'email' => 'customer@test.com',
        ]);

        $number = Number::factory()->create([
            'number' => '+1234567890',
            'status' => 'active',
            'capabilities' => json_encode(['sms' => true]),
        ]);

        // Act
        $response = $this->actingAs($customer, 'customer')
            ->post(route('customer.number.purchase'), [
                'id' => $number->id,
            ]);

        // Assert
        $response->assertRedirect();
        $response->assertSessionHas('success');

        Mail::assertSent(\App\Mail\NumberPurchaseRequestMail::class, function ($mail) use ($customer, $number) {
            return $mail->hasTo($customer->email) &&
                   $mail->customer->id === $customer->id &&
                   $mail->number->id === $number->id;
        });
    }

    /**
     * Test number purchase notification email is sent to admin
     *
     * @test
     */
    public function it_sends_number_purchase_notification_to_admin()
    {
        // Arrange
        $customer = Customer::factory()->create();
        $number = Number::factory()->create([
            'status' => 'active',
        ]);

        // Act
        $this->actingAs($customer, 'customer')
            ->post(route('customer.number.purchase'), [
                'id' => $number->id,
            ]);

        // Assert
        Mail::assertSent(\App\Mail\NumberPurchaseAdminNotificationMail::class, function ($mail) use ($customer, $number) {
            return $mail->customer->id === $customer->id &&
                   $mail->number->id === $number->id;
        });
    }

    /**
     * Test number removal notification email is sent
     *
     * @test
     */
    public function it_sends_number_removal_notification_email()
    {
        // Arrange
        $customer = Customer::factory()->create();
        $number = Number::factory()->create([
            'customer_id' => $customer->id,
        ]);

        // Act
        $response = $this->actingAs($customer, 'customer')
            ->post(route('customer.number.purchase.remove'), [
                'id' => $number->id,
            ]);

        // Assert
        $response->assertRedirect();
        $response->assertSessionHas('success');

        Mail::assertSent(\App\Mail\NumberRemovalMail::class, function ($mail) use ($customer, $number) {
            return $mail->hasTo($customer->email) &&
                   $mail->customer->id === $customer->id &&
                   $mail->numberDetails['number'] === $number->number;
        });
    }

    /**
     * Test number removal notification is sent to admin
     *
     * @test
     */
    public function it_sends_number_removal_notification_to_admin()
    {
        // Arrange
        $customer = Customer::factory()->create();
        $number = Number::factory()->create([
            'customer_id' => $customer->id,
            'number' => '+1234567890',
        ]);

        // Act
        $this->actingAs($customer, 'customer')
            ->post(route('customer.number.purchase.remove'), [
                'id' => $number->id,
            ]);

        // Assert
        Mail::assertSent(\App\Mail\NumberRemovalAdminNotificationMail::class, function ($mail) use ($customer, $number) {
            return $mail->customer->id === $customer->id &&
                   $mail->numberDetails['number'] === $number->number;
        });
    }

    /**
     * Test email contains number details
     *
     * @test
     */
    public function number_purchase_email_contains_number_details()
    {
        // Arrange
        $customer = Customer::factory()->create();
        $number = Number::factory()->create([
            'number' => '+1234567890',
            'status' => 'active',
        ]);

        // Act
        $this->actingAs($customer, 'customer')
            ->post(route('customer.number.purchase'), [
                'id' => $number->id,
            ]);

        // Assert
        Mail::assertSent(\App\Mail\NumberPurchaseRequestMail::class, function ($mail) use ($number) {
            $rendered = $mail->render();
            return str_contains($rendered, $number->number);
        });
    }

    /**
     * Test no email sent if number request already exists
     *
     * @test
     */
    public function it_does_not_send_email_if_number_request_already_exists()
    {
        // Arrange
        $customer = Customer::factory()->create();
        $number = Number::factory()->create([
            'status' => 'active',
        ]);

        // Create existing request
        NumberRequest::create([
            'customer_id' => $customer->id,
            'number_id' => $number->id,
            'admin_id' => $number->admin_id,
        ]);

        Mail::fake(); // Reset mail fake after setup

        // Act
        $response = $this->actingAs($customer, 'customer')
            ->post(route('customer.number.purchase'), [
                'id' => $number->id,
            ]);

        // Assert
        $response->assertSessionHas('fail');
        Mail::assertNothingSent();
    }
}
