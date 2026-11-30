<?php

namespace Tests\Feature\Auth;

use App\Exceptions\OtpRateLimitException;
use App\Mail\OtpMail;
use App\Models\OtpCode;
use App\Models\User;
use App\Services\OtpService;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

class OtpServiceTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        Schema::dropIfExists('otp_codes');
        Schema::dropIfExists('users');

        Schema::create('users', function (Blueprint $table): void {
            $table->id();
            $table->string('name');
            $table->string('email')->unique();
            $table->string('password');
            $table->timestamps();
        });

        Schema::create('otp_codes', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('user_id');
            $table->string('purpose');
            $table->string('code_hash');
            $table->unsignedTinyInteger('attempts')->default(0);
            $table->timestamp('expires_at');
            $table->timestamp('used_at')->nullable();
            $table->timestamps();
        });

        config(['app.key' => 'otp-service-test-key']);
    }

    protected function tearDown(): void
    {
        Schema::dropIfExists('otp_codes');
        Schema::dropIfExists('users');

        parent::tearDown();
    }

    public function test_issued_code_is_hmac_hashed_and_only_verifies_once(): void
    {
        $user = $this->createUser();
        $service = app(OtpService::class);
        $code = $service->issue($user, 'email_verify');
        $otp = OtpCode::query()->firstOrFail();

        $this->assertMatchesRegularExpression('/^\d{6}$/', $code);
        $this->assertNotSame($code, $otp->code_hash);
        $this->assertSame(
            hash_hmac('sha256', $code.$user->getKey().'email_verify', 'otp-service-test-key'),
            $otp->code_hash,
        );
        $this->assertSame(now()->addMinutes(10)->timestamp, $otp->expires_at->timestamp);
        $this->assertTrue($service->verify($user, 'email_verify', $code));
        $this->assertFalse($service->verify($user, 'email_verify', $code));
        $this->assertNotNull($otp->fresh()->used_at);
    }

    public function test_expired_code_is_rejected_and_marked_used(): void
    {
        $user = $this->createUser();
        $service = app(OtpService::class);
        $code = $service->issue($user, 'forgot_password');

        $this->travel(10)->minutes();

        $this->assertFalse($service->verify($user, 'forgot_password', $code));
        $this->assertNotNull(OtpCode::query()->firstOrFail()->used_at);
    }

    public function test_fifth_incorrect_attempt_consumes_the_code(): void
    {
        $user = $this->createUser();
        $service = app(OtpService::class);
        $validCode = $service->issue($user, 'login_2fa');
        $wrongCode = sprintf('%06d', (((int) $validCode + 1) % 1000000));

        for ($attempt = 0; $attempt < 5; $attempt++) {
            $this->assertFalse($service->verify($user, 'login_2fa', $wrongCode));
        }

        $otp = OtpCode::query()->firstOrFail();
        $this->assertSame(5, $otp->attempts);
        $this->assertNotNull($otp->used_at);
        $this->assertFalse($service->verify($user, 'login_2fa', $validCode));
    }

    public function test_new_code_invalidates_previous_code_after_cooldown(): void
    {
        $user = $this->createUser();
        $service = app(OtpService::class);
        $firstCode = $service->issue($user, 'forgot_password');

        $this->travel(61)->seconds();
        $secondCode = $service->issue($user, 'forgot_password');

        $this->assertFalse($service->verify($user, 'forgot_password', $firstCode));
        $this->assertTrue($service->verify($user, 'forgot_password', $secondCode));
    }

    public function test_resend_cooldown_is_applied(): void
    {
        $user = $this->createUser();
        $service = app(OtpService::class);
        $service->issue($user, 'email_verify');

        $this->assertFalse($service->canResend($user, 'email_verify'));
        $this->assertSame(60, $service->resendDelaySeconds($user, 'email_verify'));
        $this->expectException(OtpRateLimitException::class);
        $service->issue($user, 'email_verify');
    }

    public function test_five_requests_per_user_and_purpose_are_allowed_per_hour(): void
    {
        $this->travelTo('2026-11-30 12:00:00');
        $user = $this->createUser();
        $service = app(OtpService::class);

        for ($request = 0; $request < 5; $request++) {
            if ($request > 0) {
                $this->travel(61)->seconds();
            }

            $service->issue($user, 'email_verify');
        }

        $this->assertFalse($service->canResend($user, 'email_verify'));
        $this->assertSame(3356, $service->resendDelaySeconds($user, 'email_verify'));

        $this->travel(3356)->seconds();

        $this->assertTrue($service->canResend($user, 'email_verify'));
        $this->assertMatchesRegularExpression('/^\d{6}$/', $service->issue($user, 'email_verify'));
    }

    public function test_otp_mail_includes_the_code_and_is_sent_to_the_requested_address(): void
    {
        Mail::fake();
        $user = $this->createUser();
        $code = '012345';

        Mail::to($user->email)->send(new OtpMail($code, 'email_verify'));

        Mail::assertSent(OtpMail::class, function (OtpMail $mail) use ($user, $code): bool {
            return $mail->hasTo($user->email)
                && $mail->code === $code
                && str_contains($mail->render(), $code)
                && str_contains($mail->render(), '10 menit');
        });
    }

    private function createUser(): User
    {
        return User::query()->create([
            'name' => 'OTP Test',
            'email' => fake()->unique()->safeEmail(),
            'password' => 'test-password',
        ]);
    }
}
