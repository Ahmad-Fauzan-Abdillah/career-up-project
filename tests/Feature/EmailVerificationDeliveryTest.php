<?php

namespace Tests\Feature;

use App\Models\User;
use App\Support\EmailVerificationSender;
use Illuminate\Auth\Notifications\ResetPassword;
use Illuminate\Auth\Notifications\VerifyEmail;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\URL;
use Mockery\MockInterface;
use Tests\TestCase;

class EmailVerificationDeliveryTest extends TestCase
{
    use RefreshDatabase;

    public function test_email_verification_returns_to_the_saved_intended_page(): void
    {
        $user = User::factory()->unverified()->create();
        $target = route('lowongan.show', 'tujuan-tersimpan');
        $verificationUrl = URL::temporarySignedRoute(
            'verification.verify',
            now()->addMinutes(30),
            ['id' => $user->getKey(), 'hash' => sha1($user->getEmailForVerification())],
        );

        $this->actingAs($user)
            ->withSession(['url.intended' => $target])
            ->get($verificationUrl)
            ->assertRedirect($target);

        $this->assertTrue($user->fresh()->hasVerifiedEmail());
    }

    public function test_registration_sends_exactly_one_verification_to_the_users_own_email(): void
    {
        Notification::fake();

        $response = $this->post(route('register'), [
            'name' => 'Budi Santoso',
            'email' => 'budi@example.com',
            'password' => 'Rahasia123!',
            'password_confirmation' => 'Rahasia123!',
            'role' => 'pengguna',
        ]);

        $user = User::where('email', 'budi@example.com')->firstOrFail();

        $response->assertRedirect(route('verification.notice'));
        $this->assertSame($user->email, $user->routeNotificationFor('mail'));
        $this->assertFalse(is_subclass_of(VerifyEmail::class, ShouldQueue::class));
        $this->assertFalse(is_subclass_of(ResetPassword::class, ShouldQueue::class));
        Notification::assertSentTo($user, VerifyEmail::class);
        Notification::assertCount(1);
    }

    public function test_failed_verification_delivery_shows_an_error_without_a_success_claim(): void
    {
        Notification::fake();
        $user = User::factory()->unverified()->create();

        $this->mock(EmailVerificationSender::class, function (MockInterface $mock): void {
            $mock->shouldReceive('send')->once()->andReturnFalse();
        });

        $this->actingAs($user)
            ->patch(route('pengaturan.email.update'), ['email' => 'baru@example.com'])
            ->assertRedirect(route('verification.notice'))
            ->assertSessionHas('error', EmailVerificationSender::FAILURE_MESSAGE)
            ->assertSessionHas('verification_email_sent', false);

        $this->get(route('verification.notice'))
            ->assertDontSee('Kami telah mengirim link verifikasi ke');
    }

    public function test_resend_is_limited_to_one_attempt_per_minute_per_user(): void
    {
        Notification::fake();
        $user = User::factory()->unverified()->create();
        $this->travelTo(now()->startOfDay()->addHours(12));

        $this->actingAs($user)
            ->post(route('verification.send'))
            ->assertSessionHas('verification_email_sent', true);

        $this->post(route('verification.send'))
            ->assertSessionHas('error', fn (string $message): bool => str_contains($message, 'Tunggu'));

        for ($attempt = 2; $attempt <= 5; $attempt++) {
            $this->travel(61)->seconds();
            $this->post(route('verification.send'))
                ->assertSessionHas('verification_email_sent', true);
        }

        $this->travel(61)->seconds();
        $this->post(route('verification.send'))
            ->assertSessionHas('error', fn (string $message): bool => str_contains($message, 'Batas harian'));

        Notification::assertSentTo($user, VerifyEmail::class);
        Notification::assertCount(5);
    }
}
