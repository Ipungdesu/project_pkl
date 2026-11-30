<?php

namespace App\Services;

use App\Exceptions\OtpRateLimitException;
use App\Models\OtpCode;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use InvalidArgumentException;
use LogicException;

class OtpService
{
    private const array PURPOSES = ['forgot_password', 'login_2fa', 'email_verify'];

    public function issue(User $user, string $purpose): string
    {
        $this->assertPurpose($purpose);

        return DB::transaction(function () use ($user, $purpose): string {
            $lockedUser = User::query()
                ->whereKey($user->getKey())
                ->lockForUpdate()
                ->firstOrFail();

            if (! $this->canResend($lockedUser, $purpose)) {
                throw new OtpRateLimitException;
            }

            $this->invalidate($lockedUser, $purpose);

            $code = sprintf('%06d', random_int(0, 999999));

            $lockedUser->otpCodes()->create([
                'purpose' => $purpose,
                'code_hash' => $this->hash($code, $lockedUser, $purpose),
                'attempts' => 0,
                'expires_at' => now()->addMinutes(10),
            ]);

            return $code;
        });
    }

    public function verify(User $user, string $purpose, string $code): bool
    {
        $this->assertPurpose($purpose);

        return DB::transaction(function () use ($user, $purpose, $code): bool {
            $otp = OtpCode::query()
                ->where('user_id', $user->getKey())
                ->where('purpose', $purpose)
                ->whereNull('used_at')
                ->latest('id')
                ->lockForUpdate()
                ->first();

            if ($otp === null) {
                return false;
            }

            if ($otp->expires_at->lte(now()) || $otp->attempts >= 5) {
                $otp->forceFill(['used_at' => now()])->save();

                return false;
            }

            if (! hash_equals($otp->code_hash, $this->hash($code, $user, $purpose))) {
                $attempts = $otp->attempts + 1;
                $otp->forceFill([
                    'attempts' => $attempts,
                    'used_at' => $attempts >= 5 ? now() : null,
                ])->save();

                return false;
            }

            $otp->forceFill(['used_at' => now()])->save();

            return true;
        });
    }

    public function invalidate(User $user, string $purpose): void
    {
        $this->assertPurpose($purpose);

        $user->otpCodes()
            ->where('purpose', $purpose)
            ->whereNull('used_at')
            ->update(['used_at' => now()]);
    }

    public function canResend(User $user, string $purpose): bool
    {
        return $this->resendDelaySeconds($user, $purpose) === 0;
    }

    public function resendDelaySeconds(User $user, string $purpose): int
    {
        $this->assertPurpose($purpose);

        $now = now();
        $requests = $user->otpCodes()
            ->where('purpose', $purpose)
            ->where('created_at', '>', $now->copy()->subHour());
        $requestCount = $requests->count();

        $latestRequest = $user->otpCodes()
            ->where('purpose', $purpose)
            ->latest('created_at')
            ->first(['created_at']);
        $availableAt = $latestRequest === null
            ? $now->timestamp
            : $latestRequest->created_at->copy()->addSeconds(60)->timestamp;

        if ($requestCount >= 5) {
            $oldestRecentRequest = $user->otpCodes()
                ->where('purpose', $purpose)
                ->where('created_at', '>', $now->copy()->subHour())
                ->oldest('created_at')
                ->first(['created_at']);

            if ($oldestRecentRequest !== null) {
                $availableAt = max($availableAt, $oldestRecentRequest->created_at->copy()->addHour()->timestamp);
            }
        }

        return max(0, $availableAt - $now->timestamp);
    }

    private function assertPurpose(string $purpose): void
    {
        if (! in_array($purpose, self::PURPOSES, true)) {
            throw new InvalidArgumentException('Purpose OTP tidak dikenal.');
        }
    }

    private function hash(string $code, User $user, string $purpose): string
    {
        $key = (string) config('app.key');

        if ($key === '') {
            throw new LogicException('Kunci aplikasi diperlukan untuk mengamankan OTP.');
        }

        return hash_hmac('sha256', $code.$user->getKey().$purpose, $key);
    }
}
