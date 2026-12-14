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
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

class LoginOtpController extends Controller
{
    private const string USER_SESSION_KEY = 'login_2fa_user_id';

    private const string EXPIRES_SESSION_KEY = 'login_2fa_expires_at';

    private const string REMEMBER_SESSION_KEY = 'login_2fa_remember';

    public function show(Request $request, OtpService $otpService): View|RedirectResponse
    {
        $user = $this->pendingUser($request);

        if ($user === null) {
            $this->forgetPendingLogin($request);

            return redirect()->route('login');
        }

        return view('auth.otp', [
            'title' => 'Verifikasi Login',
            'description' => 'Masukkan kode OTP untuk menyelesaikan proses masuk.',
            'maskedEmail' => $this->maskEmail($user->email),
            'verifyRoute' => route('login.otp.verify'),
            'resendRoute' => route('login.otp.resend'),
            'resendDelay' => $otpService->resendDelaySeconds($user, 'login_2fa'),
        ]);
    }

    public function verify(
        Request $request,
        OtpService $otpService,
        AuthActivityLogger $activityLogger,
    ): RedirectResponse {
        $validated = $request->validate([
            'code' => ['required', 'digits:6'],
        ]);
        $user = $this->pendingUser($request);

        if ($user === null) {
            $this->forgetPendingLogin($request);

            return redirect()->route('login')
                ->withErrors(['email' => 'Sesi login kedaluwarsa. Silakan masuk kembali.']);
        }

        $result = DB::transaction(function () use ($user, $validated, $request, $otpService, $activityLogger): string {
            $lockedUser = User::query()->whereKey($user->getKey())->lockForUpdate()->first();

            if ($lockedUser === null || $lockedUser->status !== 'active') {
                return 'invalid';
            }

            if ($lockedUser->locked_until !== null && $lockedUser->locked_until->isFuture()) {
                $activityLogger->record($lockedUser, 'security', 'lockout', $request->ip());

                return 'locked';
            }

            $otp = $lockedUser->otpCodes()
                ->where('purpose', 'login_2fa')
                ->whereNull('used_at')
                ->latest('id')
                ->first();
            $attemptsBefore = $otp?->attempts ?? 0;

            if (! $otpService->verify($lockedUser, 'login_2fa', $validated['code'])) {
                $activityLogger->record($lockedUser, 'security', 'otp_failed', $request->ip());

                if ($otp !== null && $otp->expires_at->isFuture() && $attemptsBefore < 5) {
                    $failedLoginCount = $lockedUser->failed_login_count + 1;
                    $lockedUntil = $failedLoginCount >= 5 ? now()->addMinutes(15) : null;

                    $lockedUser->forceFill([
                        'failed_login_count' => $failedLoginCount,
                        'locked_until' => $lockedUntil,
                    ])->save();
                    $activityLogger->record($lockedUser, 'auth', 'login_failed', $request->ip());
                    $otp->refresh();

                    if ($otp->attempts >= 5) {
                        $activityLogger->record($lockedUser, 'security', 'otp_locked', $request->ip());
                    }

                    if ($lockedUntil !== null) {
                        $activityLogger->record($lockedUser, 'security', 'lockout', $request->ip());

                        return 'locked';
                    }
                }

                return 'invalid';
            }

            $lockedUser->forceFill([
                'failed_login_count' => 0,
                'locked_until' => null,
            ])->save();
            $activityLogger->record($lockedUser, 'auth', 'otp_verified', $request->ip());
            $activityLogger->record($lockedUser, 'auth', 'login_2fa_passed', $request->ip());
            $activityLogger->record($lockedUser, 'auth', 'login_success', $request->ip());

            return 'passed';
        });

        if ($result !== 'passed') {
            if ($result === 'locked') {
                $this->forgetPendingLogin($request);

                return redirect()->route('login')
                    ->withErrors(['email' => 'Akun terkunci sementara. Silakan coba lagi nanti.']);
            }

            return back()->withErrors([
                'code' => 'Kode OTP tidak valid atau kedaluwarsa.',
            ]);
        }

        $user->refresh();
        $remember = (bool) $request->session()->get(self::REMEMBER_SESSION_KEY, false);
        $this->forgetPendingLogin($request);
        Auth::login($user, $remember);
        $request->session()->regenerate();

        return redirect()->route($this->authenticatedLandingRoute($user));
    }

    public function resend(
        Request $request,
        OtpService $otpService,
        OtpDeliveryService $deliveryService,
        AuthActivityLogger $activityLogger,
    ): RedirectResponse {
        $user = $this->pendingUser($request);

        if ($user === null) {
            $this->forgetPendingLogin($request);

            return redirect()->route('login');
        }

        try {
            $code = $otpService->issue($user, 'login_2fa');
        } catch (OtpRateLimitException $exception) {
            return back()->withErrors(['code' => $exception->getMessage()]);
        }

        if (! $deliveryService->send($user, $code, 'login_2fa')) {
            return back()->with('otp_delivery_error', 'Email belum dapat dikirim. Silakan coba lagi nanti.');
        }

        $activityLogger->record($user, 'auth', 'otp_sent', $request->ip(), [
            'purpose' => 'login_2fa',
        ]);

        return back()->with('status', 'Kode OTP baru telah dikirim.');
    }

    private function pendingUser(Request $request): ?User
    {
        $userId = $request->session()->get(self::USER_SESSION_KEY);
        $expiresAt = $request->session()->get(self::EXPIRES_SESSION_KEY);

        if ($userId === null || ! is_numeric($expiresAt) || (int) $expiresAt <= now()->timestamp) {
            return null;
        }

        return User::query()
            ->whereKey($userId)
            ->where('status', 'active')
            ->whereNotNull('email_verified_at')
            ->first();
    }

    private function forgetPendingLogin(Request $request): void
    {
        $request->session()->forget([
            self::USER_SESSION_KEY,
            self::EXPIRES_SESSION_KEY,
            self::REMEMBER_SESSION_KEY,
        ]);
    }

    private function maskEmail(string $email): string
    {
        [$localPart, $domain] = explode('@', $email, 2);

        return mb_substr($localPart, 0, 1).'***@'.$domain;
    }

    private function authenticatedLandingRoute(User $user): string
    {
        return match ($user->role) {
            'operator' => 'operator.dashboard',
            'admin' => 'admin.dashboard',
            null => 'beranda',
            'magang', 'karyawan' => 'karir',
            default => 'karyawan.dashboard',
        };
    }
}
