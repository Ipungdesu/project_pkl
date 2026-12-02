<?php

namespace Tests\Feature\Auth;

use App\Mail\OtpMail;
use App\Models\ActivityLog;
use App\Models\OtpCode;
use App\Models\User;
use App\Services\OtpService;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Mail;
use Tests\Feature\Models\PostgresFeatureTestCase;

class PasswordOtpTest extends PostgresFeatureTestCase
{
    public function test_valid_otp_resets_password_and_is_consumed_once(): void
    {
        $this->freezeTime();
        Mail::fake();
        $user = User::factory()->create(['email' => 'otp-valid@example.test']);
        $otherOtpService = app(OtpService::class);
        $otherOtpService->issue($user, 'login_2fa');
        $otherOtp = OtpCode::query()
            ->where('user_id', $user->id)
            ->where('purpose', 'login_2fa')
            ->firstOrFail();

        $this->post(route('password.otp.send'), ['email' => $user->email])
            ->assertRedirect(route('password.otp.form'));
        $otp = OtpCode::query()
            ->where('user_id', $user->id)
            ->where('purpose', 'forgot_password')
            ->firstOrFail();
        $this->assertNotSame('123456', $otp->code_hash);
        $this->assertSame(now()->addMinutes(10)->timestamp, $otp->expires_at->timestamp);

        $code = null;
        Mail::assertSent(OtpMail::class, function (OtpMail $mail) use ($user, &$code): bool {
            $code = $mail->code;

            return $mail->hasTo($user->email)
                && $mail->purpose === 'forgot_password'
                && preg_match('/^\d{6}$/', $code) === 1;
        });
        $this->assertSame(
            hash_hmac('sha256', $code.$user->id.'forgot_password', (string) config('app.key')),
            $otp->code_hash,
        );
        $this->assertStringNotContainsString($code, ActivityLog::query()
            ->where('user_id', $user->id)
            ->pluck('metadata')
            ->toJson());

        $this->post(route('password.otp.verify'), [
            'code' => $code,
        ])->assertRedirect(route('reset-password'));

        $otp->refresh();
        $this->assertNotNull($otp->used_at);
        $this->assertNotNull($otherOtp->fresh()->used_at);

        $resetToken = session('otp_password_reset.token');
        $this->assertIsString($resetToken);
        $this->get(route('reset-password'))
            ->assertOk()
            ->assertViewIs('auth.password-reset')
            ->assertSee('name="reset_token"', false);

        $this->post(route('password.update'), [
            'reset_token' => $resetToken,
            'password' => 'a-new-strong-password',
            'password_confirmation' => 'a-new-strong-password',
        ])->assertRedirect(route('login'));

        $this->assertTrue(Hash::check('a-new-strong-password', $user->fresh()->password));
        $this->assertSame(1, ActivityLog::query()
            ->where('user_id', $user->id)
            ->where('action', 'password_reset')
            ->count());
        $this->assertGuest();
        $this->post(route('password.update'), [
            'reset_token' => $resetToken,
            'password' => 'another-new-password',
            'password_confirmation' => 'another-new-password',
        ])->assertRedirect(route('lupa-password'));

        $this->withSession(['otp_email' => $user->email]);
        $this->post(route('password.otp.verify'), [
            'code' => $code,
        ])->assertSessionHasErrors('code');
    }

    public function test_expired_otp_is_rejected(): void
    {
        Mail::fake();
        $this->travelTo('2026-11-16 12:00:00');
        $user = User::factory()->create(['email' => 'otp-expired@example.test']);
        $this->post(route('password.otp.send'), ['email' => $user->email]);
        $mail = Mail::sent(OtpMail::class)->first();
        $this->assertNotNull($mail);
        $code = $mail->code;

        $this->travel(11)->minutes();
        $this->post(route('password.otp.verify'), [
            'code' => $code,
        ])->assertSessionHasErrors('code');

        $this->assertSame(0, (int) OtpCode::query()->where('user_id', $user->id)->value('attempts'));
        $this->assertSame(1, ActivityLog::query()
            ->where('user_id', $user->id)
            ->where('action', 'otp_failed')
            ->count());
    }

    public function test_wrong_otp_is_limited_to_five_attempts(): void
    {
        Mail::fake();
        $user = User::factory()->create(['email' => 'otp-wrong@example.test']);
        $this->post(route('password.otp.send'), ['email' => $user->email]);
        $mail = Mail::sent(OtpMail::class)->first();
        $this->assertNotNull($mail);
        $code = $mail->code;
        $wrongCode = str_pad((string) (((int) $code + 1) % 1000000), 6, '0', STR_PAD_LEFT);

        for ($attempt = 0; $attempt < 5; $attempt++) {
            $this->post(route('password.otp.verify'), [
                'code' => $wrongCode,
            ])->assertSessionHasErrors('code');
        }

        $otp = OtpCode::query()->where('user_id', $user->id)->firstOrFail();
        $this->assertSame(5, (int) $otp->attempts);
        $this->assertSame(1, ActivityLog::query()
            ->where('user_id', $user->id)
            ->where('action', 'otp_locked')
            ->count());
        $this->post(route('password.otp.verify'), [
            'code' => $wrongCode,
        ])->assertSessionHasErrors('code');
        $this->assertSame(5, (int) $otp->fresh()->attempts);
    }

    public function test_password_reset_otp_requests_are_rate_limited(): void
    {
        Mail::fake();
        $user = User::factory()->create(['email' => 'otp-throttle@example.test']);

        for ($attempt = 0; $attempt < 3; $attempt++) {
            if ($attempt > 0) {
                $this->travel(61)->seconds();
            }

            $this->post(route('password.otp.send'), ['email' => $user->email])
                ->assertRedirect(route('password.otp.form'))
                ->assertSessionHas('status', 'Jika email terdaftar, kode OTP telah dikirim.');
        }

        $this->post(route('password.otp.send'), ['email' => $user->email])
            ->assertTooManyRequests();

        Mail::assertSentTimes(OtpMail::class, 3);
    }

    public function test_known_and_unknown_email_get_the_same_password_reset_response(): void
    {
        Mail::fake();
        $user = User::factory()->create(['email' => 'otp-generic@example.test']);

        $knownResponse = $this->post(route('password.otp.send'), ['email' => $user->email])
            ->assertRedirect(route('password.otp.form'))
            ->assertSessionHas('status', 'Jika email terdaftar, kode OTP telah dikirim.');
        $this->flushSession();
        $unknownResponse = $this->post(route('password.otp.send'), ['email' => 'unknown@example.test'])
            ->assertRedirect(route('password.otp.form'))
            ->assertSessionHas('status', 'Jika email terdaftar, kode OTP telah dikirim.');

        $this->assertSame($knownResponse->getStatusCode(), $unknownResponse->getStatusCode());
        $this->assertSame(
            $knownResponse->headers->get('Location'),
            $unknownResponse->headers->get('Location'),
        );
        Mail::assertSentTimes(OtpMail::class, 1);
    }
}
