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
use Illuminate\Support\Facades\Hash;
use Illuminate\View\View;

class AuthenticatedSessionController extends Controller
{
    public function create(): View
    {
        return view('auth.login');
    }

    public function store(
        Request $request,
        AuthActivityLogger $activityLogger,
        OtpService $otpService,
        OtpDeliveryService $deliveryService,
    ): RedirectResponse {
        $credentials = $request->validate([
            'email' => ['required', 'string', 'email', 'max:255'],
            'password' => ['required', 'string'],
        ]);

        $email = mb_strtolower($credentials['email']);
        $user = User::query()->where('email', $email)->first();

        /** @var array{status: string, user: User|null} $result */
        $result = DB::transaction(function () use ($user, $credentials, $request, $activityLogger): array {
            $user = $user === null
                ? null
                : User::query()->whereKey($user->getKey())->lockForUpdate()->first();

            if ($user === null) {
                $activityLogger->record(null, 'auth', 'login_failed', $request->ip());

                return ['status' => 'invalid', 'user' => null];
            }

            if ($user->status !== 'active') {
                $activityLogger->record($user, 'security', 'login_failed', $request->ip(), [
                    'reason' => 'suspended',
                ]);

                return ['status' => 'invalid', 'user' => null];
            }

            if ($user->locked_until !== null && $user->locked_until->isFuture()) {
                $activityLogger->record($user, 'security', 'lockout', $request->ip());

                return ['status' => 'invalid', 'user' => null];
            }

            if (! Hash::check($credentials['password'], $user->password)) {
                $failedLoginCount = $user->failed_login_count + 1;
                $lockedUntil = $failedLoginCount >= 5 ? now()->addMinutes(15) : null;

                $user->forceFill([
                    'failed_login_count' => $failedLoginCount,
                    'locked_until' => $lockedUntil,
                ])->save();

                $activityLogger->record($user, 'auth', 'login_failed', $request->ip());

                if ($lockedUntil !== null) {
                    $activityLogger->record($user, 'security', 'lockout', $request->ip());
                }

                return ['status' => 'invalid', 'user' => null];
            }

            $user->forceFill([
                'failed_login_count' => 0,
                'locked_until' => null,
            ])->save();

            if ($user->email_verified_at === null) {
                return ['status' => 'email_verification_required', 'user' => $user];
            }

            $loginOtpRoles = config('otp.login_roles', []);

            if (
                config('otp.login_enabled', false)
                && is_array($loginOtpRoles)
                && in_array($user->role, $loginOtpRoles, true)
            ) {
                return ['status' => 'login_otp_required', 'user' => $user];
            }

            $activityLogger->record($user, 'auth', 'login_success', $request->ip());

            return ['status' => 'authenticated', 'user' => $user];
        });

        if ($result['status'] === 'email_verification_required' && $result['user'] !== null) {
            $user = $result['user'];
            $request->session()->regenerate();
            $request->session()->put('email_verification_user_id', $user->getKey());

            try {
                $code = $otpService->issue($user, 'email_verify');
            } catch (OtpRateLimitException) {
                return redirect()->route('verifikasi')
                    ->with('otp_delivery_error', 'Silakan tunggu sebelum meminta kode verifikasi berikutnya.');
            }

            if ($deliveryService->send($user, $code, 'email_verify')) {
                $activityLogger->record($user, 'auth', 'otp_sent', $request->ip(), [
                    'purpose' => 'email_verify',
                ]);
            } else {
                $request->session()->flash(
                    'otp_delivery_error',
                    'Email verifikasi belum dapat dikirim. Silakan coba lagi nanti.',
                );
            }

            return redirect()->route('verifikasi');
        }

        if ($result['status'] === 'login_otp_required' && $result['user'] !== null) {
            $user = $result['user'];
            $request->session()->regenerate();
            $request->session()->put([
                'login_2fa_user_id' => $user->getKey(),
                'login_2fa_expires_at' => now()->addMinutes(10)->timestamp,
                'login_2fa_remember' => $request->boolean('remember'),
            ]);

            try {
                $code = $otpService->issue($user, 'login_2fa');
            } catch (OtpRateLimitException) {
                return redirect()->route('login.otp.form')
                    ->with('otp_delivery_error', 'Silakan gunakan kode yang masih berlaku atau tunggu sebelum meminta kode baru.');
            }

            if ($deliveryService->send($user, $code, 'login_2fa')) {
                $activityLogger->record($user, 'auth', 'otp_sent', $request->ip(), [
                    'purpose' => 'login_2fa',
                ]);
            } else {
                $request->session()->flash(
                    'otp_delivery_error',
                    'Email OTP belum dapat dikirim. Silakan coba lagi nanti.',
                );
            }

            return redirect()->route('login.otp.form');
        }

        if ($result['status'] !== 'authenticated' || $result['user'] === null) {
            return back()
                ->withInput($request->only('email'))
                ->withErrors(['email' => 'Email atau password tidak valid, atau akun tidak tersedia.']);
        }

        $user = $result['user'];
        Auth::login($user, $request->boolean('remember'));
        $request->session()->regenerate();

        return redirect()->route($this->authenticatedLandingRoute($user));
    }

    public function destroy(Request $request): RedirectResponse
    {
        Auth::guard('web')->logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect('/');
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
