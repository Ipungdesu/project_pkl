<?php

namespace App\Http\Controllers\Auth;

use App\Exceptions\OtpRateLimitException;
use App\Http\Controllers\Controller;
use App\Models\User;
use App\Services\AuthActivityLogger;
use App\Services\OtpDeliveryService;
use App\Services\OtpService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\Rules;
use Illuminate\View\View;

class PasswordOtpController extends Controller
{
    private const string EMAIL_SESSION_KEY = 'otp_email';

    private const string USER_SESSION_KEY = 'password_otp_user_id';

    private const string RESET_SESSION_KEY = 'otp_password_reset';

    private const string GENERIC_SENT_MESSAGE = 'Jika email terdaftar, kode OTP telah dikirim.';

    public function create(): View
    {
        return view('auth.forgot');
    }

    public function send(
        Request $request,
        OtpService $otpService,
        OtpDeliveryService $deliveryService,
        AuthActivityLogger $activityLogger,
    ): RedirectResponse {
        $validated = $request->validate([
            'email' => ['required', 'email', 'max:255'],
        ]);
        $email = mb_strtolower($validated['email']);
        $user = User::query()->where('email', $email)->where('status', 'active')->first();

        $request->session()->put(self::EMAIL_SESSION_KEY, $email);
        $request->session()->put(self::USER_SESSION_KEY, $user?->getKey());
        $request->session()->forget(self::RESET_SESSION_KEY);

        if ($user !== null) {
            try {
                $code = $otpService->issue($user, 'forgot_password');
                $this->scheduleDelivery(
                    $user,
                    $code,
                    $request->ip(),
                    $deliveryService,
                    $activityLogger,
                );
            } catch (OtpRateLimitException) {
                // Keep the response indistinguishable when this account is rate-limited.
            }
        }

        $activityLogger->record($user, 'auth', 'otp_requested', $request->ip());

        return redirect()->route('password.otp.form')
            ->with('status', self::GENERIC_SENT_MESSAGE);
    }

    public function showVerify(Request $request): View|RedirectResponse
    {
        $email = $request->session()->get(self::EMAIL_SESSION_KEY);

        if (! is_string($email) || $email === '') {
            return redirect()->route('lupa-password');
        }

        return view('auth.otp', [
            'title' => 'Reset Password',
            'description' => 'Masukkan kode OTP jika email tersebut terdaftar.',
            'maskedEmail' => $email,
            'verifyRoute' => route('password.otp.verify'),
            'resendRoute' => route('password.otp.resend'),
            'resendDelay' => 0,
        ]);
    }

    public function resend(
        Request $request,
        OtpService $otpService,
        OtpDeliveryService $deliveryService,
        AuthActivityLogger $activityLogger,
    ): RedirectResponse {
        $userId = $request->session()->get(self::USER_SESSION_KEY);
        $user = $userId === null
            ? null
            : User::query()->whereKey($userId)->where('status', 'active')->first();

        if ($user !== null) {
            try {
                $code = $otpService->issue($user, 'forgot_password');
                $this->scheduleDelivery(
                    $user,
                    $code,
                    $request->ip(),
                    $deliveryService,
                    $activityLogger,
                );
            } catch (OtpRateLimitException) {
                // The same response is returned for unknown and rate-limited addresses.
            }
        }

        $activityLogger->record($user, 'auth', 'otp_requested', $request->ip());

        return back()->with('status', self::GENERIC_SENT_MESSAGE);
    }

    public function verify(
        Request $request,
        OtpService $otpService,
        AuthActivityLogger $activityLogger,
    ): RedirectResponse {
        $validated = $request->validate([
            'code' => ['required', 'digits:6'],
        ]);
        $userId = $request->session()->get(self::USER_SESSION_KEY);
        $user = $userId === null
            ? null
            : User::query()->whereKey($userId)->where('status', 'active')->first();

        if ($user === null) {
            $activityLogger->record(null, 'security', 'otp_failed', $request->ip());

            return back()->withErrors([
                'code' => 'Kode OTP tidak valid atau kedaluwarsa.',
            ]);
        }

        $verified = DB::transaction(function () use ($user, $validated, $request, $otpService, $activityLogger): bool {
            $lockedUser = User::query()->whereKey($user->getKey())->lockForUpdate()->first();

            if ($lockedUser === null || $lockedUser->status !== 'active') {
                return false;
            }

            $otp = $lockedUser->otpCodes()
                ->where('purpose', 'forgot_password')
                ->whereNull('used_at')
                ->latest('id')
                ->first();
            $attemptsBefore = $otp?->attempts ?? 0;

            if (! $otpService->verify($lockedUser, 'forgot_password', $validated['code'])) {
                $activityLogger->record($lockedUser, 'security', 'otp_failed', $request->ip());
                $otp?->refresh();

                if ($attemptsBefore < 5 && $otp !== null && $otp->attempts >= 5) {
                    $activityLogger->record($lockedUser, 'security', 'otp_locked', $request->ip());
                }

                return false;
            }

            foreach (['email_verify', 'login_2fa', 'forgot_password'] as $purpose) {
                $otpService->invalidate($lockedUser, $purpose);
            }

            $activityLogger->record($lockedUser, 'auth', 'otp_verified', $request->ip());

            return true;
        });

        if (! $verified) {
            return back()->withErrors([
                'code' => 'Kode OTP tidak valid atau kedaluwarsa.',
            ]);
        }

        $request->session()->put(self::RESET_SESSION_KEY, [
            'user_id' => $user->getKey(),
            'token' => Str::random(64),
            'expires_at' => now()->addMinutes(10)->timestamp,
        ]);

        return redirect()->route('reset-password');
    }

    public function showReset(Request $request): View|RedirectResponse
    {
        if (! $this->hasValidResetChallenge($request)) {
            $request->session()->forget(self::RESET_SESSION_KEY);

            return redirect()->route('lupa-password')
                ->withErrors(['email' => 'Verifikasi kode OTP sebelum mengatur ulang password.']);
        }

        return view('auth.password-reset', [
            'resetToken' => $request->session()->get(self::RESET_SESSION_KEY.'.token'),
        ]);
    }

    public function reset(
        Request $request,
        OtpService $otpService,
        AuthActivityLogger $activityLogger,
    ): RedirectResponse {
        if (! $this->hasValidResetChallenge($request)) {
            $request->session()->forget(self::RESET_SESSION_KEY);

            return redirect()->route('lupa-password')
                ->withErrors(['email' => 'Verifikasi kode OTP sebelum mengatur ulang password.']);
        }

        $validated = $request->validate([
            'password' => ['required', 'confirmed', Rules\Password::defaults()],
            'reset_token' => ['required', 'string', 'size:64'],
        ]);
        $challenge = $request->session()->get(self::RESET_SESSION_KEY);

        if (! hash_equals($challenge['token'], $validated['reset_token'])) {
            return back()->withErrors(['reset_token' => 'Sesi reset password tidak valid.']);
        }

        DB::transaction(function () use ($challenge, $validated, $otpService, $activityLogger, $request): void {
            $user = User::query()
                ->whereKey($challenge['user_id'])
                ->where('status', 'active')
                ->lockForUpdate()
                ->firstOrFail();

            $user->forceFill(['password' => $validated['password']])->save();

            foreach (['email_verify', 'login_2fa', 'forgot_password'] as $purpose) {
                $otpService->invalidate($user, $purpose);
            }

            $activityLogger->record($user, 'security', 'password_reset', $request->ip());
        });

        $request->session()->forget([
            self::RESET_SESSION_KEY,
            self::EMAIL_SESSION_KEY,
            self::USER_SESSION_KEY,
        ]);

        return redirect()->route('login')->with('status', 'Password berhasil diubah. Silakan masuk.');
    }

    private function hasValidResetChallenge(Request $request): bool
    {
        $challenge = $request->session()->get(self::RESET_SESSION_KEY);

        return is_array($challenge)
            && isset($challenge['user_id'], $challenge['token'], $challenge['expires_at'])
            && (int) $challenge['expires_at'] > now()->timestamp
            && User::query()
                ->whereKey($challenge['user_id'])
                ->where('status', 'active')
                ->exists();
    }

    private function scheduleDelivery(
        User $user,
        string $code,
        ?string $ipAddress,
        OtpDeliveryService $deliveryService,
        AuthActivityLogger $activityLogger,
    ): void {
        defer(function () use ($user, $code, $ipAddress, $deliveryService, $activityLogger): void {
            if ($deliveryService->send($user, $code, 'forgot_password')) {
                $activityLogger->record($user, 'auth', 'otp_sent', $ipAddress, [
                    'purpose' => 'forgot_password',
                ]);
            }
        });
    }
}
