<?php

namespace Tests\Feature\Auth;

use App\Models\User;
use App\Services\OtpDeliveryService;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;
use Mockery;
use RuntimeException;
use Tests\TestCase;

class OtpDeliveryServiceTest extends TestCase
{
    public function test_delivery_failure_is_logged_without_the_otp_code(): void
    {
        $code = '123456';
        $user = new User(['email' => 'delivery@example.test']);
        $user->setAttribute('id', 42);

        Mail::shouldReceive('to')
            ->once()
            ->with($user->email)
            ->andThrow(new RuntimeException('Transport failure for code '.$code));
        Log::shouldReceive('error')
            ->once()
            ->with('OTP email delivery failed.', Mockery::on(function (array $context) use ($code): bool {
                return $context['user_id'] === 42
                    && $context['purpose'] === 'email_verify'
                    && $context['exception'] === RuntimeException::class
                    && ! str_contains(json_encode($context), $code);
            }));

        $this->assertFalse(app(OtpDeliveryService::class)->send($user, $code, 'email_verify'));
    }
}
