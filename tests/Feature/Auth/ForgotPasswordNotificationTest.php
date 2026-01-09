<?php

namespace Tests\Feature\Auth;

use App\Models\User;
use App\Models\Customer;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

/**
 * Test Forgot Password Email Notifications
 *
 * Tests for Phase 2: Email Notifications System
 * TDD Red Phase - Tests written first
 *
 * @package Tests\Feature\Auth
 */
class ForgotPasswordNotificationTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        Mail::fake();
    }

    /**
     * Test admin forgot password email is sent
     *
     * @test
     */
    public function it_sends_password_reset_email_to_admin()
    {
        // Arrange
        $admin = User::factory()->create([
            'email' => 'admin@test.com',
            'name' => 'Test Admin',
        ]);

        // Act
        $response = $this->post(route('admin.password.email'), [
            'email' => $admin->email,
        ]);

        // Assert
        $response->assertRedirect(route('admin.login'));
        $response->assertSessionHas('success');

        Mail::assertSent(\App\Mail\AdminPasswordResetMail::class, function ($mail) use ($admin) {
            return $mail->hasTo($admin->email) &&
                   $mail->user->id === $admin->id;
        });

        // Verify token was created in database
        $this->assertDatabaseHas('password_reset', [
            'user_id' => $admin->id,
        ]);
    }

    /**
     * Test customer forgot password email is sent
     *
     * @test
     */
    public function it_sends_password_reset_email_to_customer()
    {
        // Arrange
        $customer = Customer::factory()->create([
            'email' => 'customer@test.com',
            'first_name' => 'Test',
            'last_name' => 'Customer',
        ]);

        // Act
        $response = $this->post(route('customer.password.email'), [
            'email' => $customer->email,
        ]);

        // Assert
        $response->assertRedirect();
        $response->assertSessionHas('success');

        Mail::assertSent(\App\Mail\CustomerPasswordResetMail::class, function ($mail) use ($customer) {
            return $mail->hasTo($customer->email) &&
                   $mail->customer->id === $customer->id;
        });

        // Verify token was created
        $this->assertDatabaseHas('password_reset', [
            'user_id' => $customer->id,
        ]);
    }

    /**
     * Test password reset email contains valid reset link
     *
     * @test
     */
    public function password_reset_email_contains_valid_reset_link()
    {
        // Arrange
        $admin = User::factory()->create();

        // Act
        $this->post(route('admin.password.email'), [
            'email' => $admin->email,
        ]);

        // Assert
        Mail::assertSent(\App\Mail\AdminPasswordResetMail::class, function ($mail) {
            $rendered = $mail->render();

            return str_contains($rendered, 'reset') &&
                   str_contains($rendered, 'password') &&
                   str_contains($rendered, 'token=');
        });
    }

    /**
     * Test password reset fails for non-existent email
     *
     * @test
     */
    public function it_fails_for_non_existent_email()
    {
        // Act
        $response = $this->post(route('admin.password.email'), [
            'email' => 'nonexistent@test.com',
        ]);

        // Assert
        $response->assertSessionHas('fail');
        Mail::assertNothingSent();
    }

    /**
     * Test password reset token is unique and secure
     *
     * @test
     */
    public function password_reset_token_is_unique_and_secure()
    {
        // Arrange
        $admin = User::factory()->create();

        // Act
        $this->post(route('admin.password.email'), [
            'email' => $admin->email,
        ]);

        // Assert
        $token = DB::table('password_reset')
            ->where('user_id', $admin->id)
            ->value('token');

        $this->assertNotNull($token);
        $this->assertGreaterThanOrEqual(30, strlen($token));
        $this->assertMatchesRegularExpression('/^[a-f0-9]+$/', $token);
    }

    /**
     * Test old password reset tokens are deleted when new one is created
     *
     * @test
     */
    public function old_password_reset_tokens_are_deleted_on_new_request()
    {
        // Arrange
        $admin = User::factory()->create();

        // Create old token
        DB::table('password_reset')->insert([
            'user_id' => $admin->id,
            'token' => 'old_token_12345',
        ]);

        // Act
        $this->post(route('admin.password.email'), [
            'email' => $admin->email,
        ]);

        // Assert
        $tokens = DB::table('password_reset')
            ->where('user_id', $admin->id)
            ->pluck('token');

        $this->assertCount(1, $tokens);
        $this->assertNotContains('old_token_12345', $tokens);
    }
}
