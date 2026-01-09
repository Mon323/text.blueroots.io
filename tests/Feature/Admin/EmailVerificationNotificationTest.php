<?php

namespace Tests\Feature\Admin;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Mail;
use Tests\TestCase;

/**
 * Test Email Verification Notifications for Admin Settings
 *
 * Tests for Phase 2: Email Notifications System
 * TDD Red Phase - Tests written first
 *
 * @package Tests\Feature\Admin
 */
class EmailVerificationNotificationTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        Mail::fake();
    }

    /**
     * Test email verification is sent when admin updates email
     *
     * @test
     */
    public function it_sends_email_verification_when_admin_updates_email()
    {
        // Arrange
        $admin = User::factory()->create([
            'email' => 'old@test.com',
            'name' => 'Test Admin',
        ]);

        // Act
        $response = $this->actingAs($admin)
            ->post(route('admin.settings.profile.update'), [
                'name' => 'Test Admin',
                'email' => 'new@test.com',
            ]);

        // Assert
        Mail::assertSent(\App\Mail\EmailVerificationMail::class, function ($mail) {
            return $mail->hasTo('new@test.com');
        });
    }

    /**
     * Test verification email contains verification token
     *
     * @test
     */
    public function email_verification_contains_verification_token()
    {
        // Arrange
        $admin = User::factory()->create();

        // Act
        $this->actingAs($admin)
            ->post(route('admin.settings.profile.update'), [
                'name' => $admin->name,
                'email' => 'newemail@test.com',
            ]);

        // Assert
        Mail::assertSent(\App\Mail\EmailVerificationMail::class, function ($mail) {
            $rendered = $mail->render();

            return str_contains($rendered, 'verify') &&
                   str_contains($rendered, 'token');
        });
    }

    /**
     * Test no verification email sent if email unchanged
     *
     * @test
     */
    public function it_does_not_send_verification_if_email_unchanged()
    {
        // Arrange
        $admin = User::factory()->create([
            'email' => 'same@test.com',
            'name' => 'Test Admin',
        ]);

        Mail::fake(); // Reset after factory

        // Act
        $this->actingAs($admin)
            ->post(route('admin.settings.profile.update'), [
                'name' => 'Updated Name',
                'email' => 'same@test.com', // Same email
            ]);

        // Assert
        Mail::assertNothingSent();
    }
}
