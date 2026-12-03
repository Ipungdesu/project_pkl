<?php

namespace App\Exceptions;

use RuntimeException;

class OtpRateLimitException extends RuntimeException
{
    public function __construct()
    {
        parent::__construct('Kode OTP belum dapat dikirim. Silakan coba lagi nanti.');
    }
}
