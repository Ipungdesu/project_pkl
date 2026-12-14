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

class EmailVerificationController extends Controller
{
    private const string SESSION_KEY = 'email_verification_user_id';

    public function show(Request $request, OtpService $otpService): View|RedirectResponse
    {
        $user = $this->pendingUser($request);

        if ($user === null) {
            return redirect()->route('register')
                ->withErrors(['email' => 'Silakan daftar atau masuk kembali untuk memverifikasi email.']);
        }

        $resendDelay = $otpService->resendDelaySeconds($user, 'email_verify');

        return view('auth.otp', [
            'title' => 'Verifikasi Email',
            'description' => 'Masukkan kode 6 digit yang dikirim ke alamat email Anda.',
            'maskedEmail' => $this->maskEmail($user->email),
            'verifyRoute' => route('email.verification.verify'),
            'resendRoute' => route('email.verification.resend'),
            'resendDelay' => $resendDelay,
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
            return redirect()->route('register')
                ->withErrors(['email' => 'Sesi verifikasi tidak berlaku. Silakan daftar kembali.']);
        }

        $verified = DB::transaction(function () use ($user, $validated, $request, $otpService, $activityLogger): bool {
            $lockedUser = User::query()->whereKey($user->getKey())->lockForUpdate()->first();

            if ($lockedUser === null || $lockedUser->email_verified_at !== null) {
                return false;
            }

            $otp = $lockedUser->otpCodes()
                ->where('purpose', 'email_verify')
                ->whereNull('used_at')
                ->latest('id')
                ->first();
            $attemptsBefore = $otp?->attempts ?? 0;

            if (! $otpService->verify($lockedUser, 'email_verify', $validated['code'])) {
                $activityLogger->record($lockedUser, 'security', 'otp_failed', $request->ip());
                $otp?->refresh();

                if ($attemptsBefore < 5 && $otp !== null && $otp->attempts >= 5) {
                    $activityLogger->record($lockedUser, 'security', 'otp_locked', $request->ip());
                }

                return false;
            }

            $lockedUser->forceFill(['email_verified_at' => now()])->save();
            $activityLogger->record($lockedUser, 'auth', 'otp_verified', $request->ip());
            $activityLogger->record($lockedUser, 'auth', 'email_verified', $request->ip());

            return true;
        });

        if (! $verified) {
            return back()->withErrors([
                'code' => 'Kode tidak valid, kedaluwarsa, atau sudah digunakan.',
            ]);
        }

        $user->refresh();
        $request->session()->forget(self::SESSION_KEY);
        Auth::login($user);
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
            return redirect()->route('register')
                ->withErrors(['email' => 'Sesi verifikasi tidak berlaku. Silakan daftar kembali.']);
        }

        try {
            $code = $otpService->issue($user, 'email_verify');
        } catch (OtpRateLimitException $exception) {
            return back()->withErrors(['code' => $exception->getMessage()]);
        }

        if (! $deliveryService->send($user, $code, 'email_verify')) {
            return back()->with('otp_delivery_error', 'Email belum dapat dikirim. Silakan coba lagi nanti.');
        }

        $activityLogger->record($user, 'auth', 'otp_sent', $request->ip(), [
            'purpose' => 'email_verify',
        ]);

        return back()->with('status', 'Kode verifikasi baru telah dikirim.');
    }

    private function pendingUser(Request $request): ?User
    {
        $userId = $request->session()->get(self::SESSION_KEY);

        if ($userId === null) {
            return null;
        }

        return User::query()
            ->whereKey($userId)
            ->where('status', 'active')
            ->whereNull('email_verified_at')
            ->first();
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
