<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        DB::statement('ALTER TABLE otp_codes DROP CONSTRAINT IF EXISTS otp_codes_purpose_check');
        DB::statement("ALTER TABLE otp_codes ADD CONSTRAINT otp_codes_purpose_check CHECK (purpose::text IN ('forgot_password', 'login_2fa', 'email_verify'))");
    }

    public function down(): void
    {
        DB::statement('ALTER TABLE otp_codes DROP CONSTRAINT IF EXISTS otp_codes_purpose_check');
        DB::statement("ALTER TABLE otp_codes ADD CONSTRAINT otp_codes_purpose_check CHECK (purpose::text IN ('forgot_password', 'login_2fa'))");
    }
};
