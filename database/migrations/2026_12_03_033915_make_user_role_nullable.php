<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        DB::statement('ALTER TABLE users ALTER COLUMN role DROP DEFAULT');
        DB::statement('ALTER TABLE users ALTER COLUMN role DROP NOT NULL');
    }

    public function down(): void
    {
        if (DB::table('users')->whereNull('role')->exists()) {
            throw new LogicException('Assign a role to every user before rolling back this migration.');
        }

        DB::statement("ALTER TABLE users ALTER COLUMN role SET DEFAULT 'karyawan'");
        DB::statement('ALTER TABLE users ALTER COLUMN role SET NOT NULL');
    }
};
