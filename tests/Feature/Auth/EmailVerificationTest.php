<?php

namespace Tests\Feature\Auth;

use App\Mail\OtpMail;
use App\Models\ActivityLog;
use App\Models\OtpCode;
use App\Models\User;
use Illuminate\Support\Facades\Mail;
use Tests\Feature\Models\PostgresFeatureTestCase;

class EmailVerificationTest extends PostgresFeatureTestCase
{
    public function test_registration_requires_privacy_consent(): void
    {
        $this->post(route('register.store'), [
            'name' => 'New Intern',
            'email' => 'consent-registration@example.test',
            'track' => 'magang',
            'password' => 'strong-password',
            'password_confirmation' => 'strong-password',
        ])->assertSessionHasErrors('agree');

        $this->assertDatabaseMissing('users', [
            'email' => 'consent-registration@example.test',
        ]);
    }

    public function test_registration_creates_unverified_user_and_sends_hashed_otp_without_logging_in(): void
    {
        Mail::fake();

        $response = $this->post(route('register.store'), [
            'name' => 'New Intern',
            'email' => 'verification-registration@example.test',
            'track' => 'magang',
            'password' => 'strong-password',
            'password_confirmation' => 'strong-password',
            'agree' => '1',
        ]);
        $user = User::query()->where('email', 'verification-registration@example.test')->firstOrFail();
        $otp = OtpCode::query()->where('user_id', $user->id)->firstOrFail();
        $code = '';

        $response->assertRedirect(route('verifikasi'));
        $this->assertSame('magang', $user->role);
        $this->assertNull($user->email_verified_at);
        $this->assertGuest();
        $this->assertSame(0, $otp->attempts);
        Mail::assertSent(OtpMail::class, function (OtpMail $mail) use ($user, &$code): bool {
            $code = $mail->code;

            return $mail->hasTo($user->email) && preg_match('/^\d{6}$/', $code) === 1;
        });
        $this->assertSame(
            hash_hmac('sha256', $code.$user->id.'email_verify', (string) config('app.key')),
            $otp->code_hash,
        );
        $this->assertSame(1, ActivityLog::query()
            ->where('user_id', $user->id)
            ->where('action', 'otp_sent')
            ->count());
        $this->assertStringNotContainsString($code, ActivityLog::query()
            ->where('user_id', $user->id)
            ->where('action', 'otp_sent')
            ->pluck('metadata')
            ->toJson());
    }

    public function test_valid_email_verification_code_verifies_and_logs_in_the_user(): void
    {
        Mail::fake();
        $this->post(route('register.store'), [
            'name' => 'Verified Intern',
            'email' => 'verification-success@example.test',
            'track' => 'magang',
            'password' => 'strong-password',
            'password_confirmation' => 'strong-password',
            'agree' => '1',
        ]);
        $user = User::query()->where('email', 'verification-success@example.test')->firstOrFail();
        $mail = Mail::sent(OtpMail::class)->first();
        $this->assertNotNull($mail);

        $this->post(route('email.verification.verify'), ['code' => $mail->code])
            ->assertRedirect(route('beranda'));

        $this->assertNotNull($user->fresh()->email_verified_at);
        $this->assertAuthenticatedAs($user);
        $this->assertSame('magang', $user->fresh()->role);
        $this->get(route('beranda'))
            ->assertOk()
            ->assertSee($user->name, false)
            ->assertSee($user->email, false)
            ->assertSee('action="'.route('logout').'"', false)
            ->assertSee('name="_token"', false);
        $this->assertSame(1, ActivityLog::query()
            ->where('user_id', $user->id)
            ->where('action', 'email_verified')
            ->count());
    }

    public function test_unverified_user_login_requires_email_verification_before_authentication(): void
    {
        Mail::fake();
        $user = User::factory()->unverified()->create([
            'email' => 'verification-login@example.test',
        ]);
        $user->forceFill(['role' => 'karyawan', 'status' => 'active'])->save();

        $this->post(route('login'), [
            'email' => $user->email,
            'password' => 'password',
        ])->assertRedirect(route('verifikasi'));

        $this->assertGuest();
        $this->assertSame(0, ActivityLog::query()
            ->where('user_id', $user->id)
            ->where('action', 'login_success')
            ->count());
        Mail::assertSent(OtpMail::class, fn (OtpMail $mail): bool => $mail->hasTo($user->email));
    }

    public function test_unverified_authenticated_user_is_redirected_to_verification_but_can_logout(): void
    {
        $user = User::factory()->unverified()->create();
        $user->forceFill(['role' => 'magang', 'status' => 'active'])->save();

        $this->actingAs($user)
            ->get(route('magang.dashboard'))
            ->assertRedirect(route('verifikasi'));

        $this->assertGuest();
        $this->assertSame($user->id, session('email_verification_user_id'));

        $this->actingAs($user)
            ->post(route('logout'))
            ->assertRedirect('/');

        $this->assertGuest();
    }
}
