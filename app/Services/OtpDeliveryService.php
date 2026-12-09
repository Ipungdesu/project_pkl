<?php

namespace App\Services;

use App\Mail\OtpMail;
use App\Models\User;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;
use Throwable;

class OtpDeliveryService
{
    public function send(User $user, string $code, string $purpose): bool
    {
        try {
            Mail::to($user->email)->send(new OtpMail($code, $purpose));

            return true;
        } catch (Throwable $exception) {
            Log::error('OTP email delivery failed.', [
                'user_id' => $user->getKey(),
                'purpose' => $purpose,
                'exception' => $exception::class,
                'code' => $exception->getCode(),
                'unauthorized_ip' => str_contains(strtolower($exception->getMessage()), 'unauthorized ip'),
            ]);

            return false;
        }
    }
}
