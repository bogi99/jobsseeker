<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Auth\Notifications\VerifyEmail;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\URL;
use Tests\TestCase;

class RegistrationEmailVerificationTest extends TestCase
{
    use RefreshDatabase;

    public function test_registration_rejects_invalid_name_format(): void
    {
        $response = $this->from(route('customer.register'))->post(route('customer.register.store'), [
            'name' => 'John123',
            'email' => 'invalid-name@example.com',
            'password' => 'password',
            'password_confirmation' => 'password',
        ]);

        $response->assertRedirect(route('customer.register'));
        $response->assertSessionHasErrors(['name']);

        $this->assertDatabaseMissing('users', ['email' => 'invalid-name@example.com']);
    }

    public function test_registration_sends_verification_notification(): void
    {
        Notification::fake();

        $response = $this->post(route('customer.register.store'), [
            'name' => 'Test User',
            'email' => 'verify@example.com',
            'password' => 'password',
            'password_confirmation' => 'password',
        ]);

        $user = User::where('email', 'verify@example.com')->first();

        $this->assertNotNull($user);
        $this->assertNull($user->email_verified_at);

        Notification::assertSentTo($user, VerifyEmail::class);

        $response->assertRedirect(route('verification.notice'));
    }

    public function test_email_can_be_verified_with_signed_url(): void
    {
        $user = User::factory()->create(['email_verified_at' => null]);

        $url = URL::temporarySignedRoute(
            'verification.verify',
            now()->addMinutes(60),
            ['id' => $user->id, 'hash' => sha1($user->email)]
        );

        $this->actingAs($user)->get($url)->assertRedirect(route('jobs.index'));

        $this->assertNotNull($user->fresh()->email_verified_at);
    }

    public function test_email_can_be_verified_with_signed_url_without_existing_session(): void
    {
        $user = User::factory()->create(['email_verified_at' => null]);

        $url = URL::temporarySignedRoute(
            'verification.verify',
            now()->addMinutes(60),
            ['id' => $user->id, 'hash' => sha1($user->email)]
        );

        $this->get($url)->assertRedirect(route('jobs.index'));

        $this->assertNotNull($user->fresh()->email_verified_at);
    }
}
