<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        $driver = DB::getDriverName();

        if ($driver === 'pgsql') {
            DB::statement('ALTER TABLE application_documents DROP CONSTRAINT IF EXISTS application_documents_doc_type_check');
            DB::statement(
                "ALTER TABLE application_documents ADD CONSTRAINT application_documents_doc_type_check CHECK (doc_type IN ('cv', 'ktp', 'transkrip', 'surat_pengantar', 'proposal_magang'))",
            );

            return;
        }

        if ($driver === 'mysql') {
            DB::statement(
                "ALTER TABLE application_documents MODIFY COLUMN doc_type ENUM('cv', 'ktp', 'transkrip', 'surat_pengantar', 'proposal_magang') NOT NULL",
            );

            return;
        }

        if ($driver === 'sqlite') {
            Schema::table('application_documents', function (Blueprint $table): void {
                $table->string('doc_type')->change();
            });

            return;
        }

        throw new RuntimeException("Unsupported database driver for application document types: {$driver}");
    }

    public function down(): void
    {
        if (DB::table('application_documents')->where('doc_type', 'proposal_magang')->exists()) {
            throw new RuntimeException('Cannot remove proposal_magang while application documents still use it.');
        }

        $driver = DB::getDriverName();

        if ($driver === 'pgsql') {
            DB::statement('ALTER TABLE application_documents DROP CONSTRAINT IF EXISTS application_documents_doc_type_check');
            DB::statement(
                "ALTER TABLE application_documents ADD CONSTRAINT application_documents_doc_type_check CHECK (doc_type IN ('cv', 'ktp', 'transkrip', 'surat_pengantar'))",
            );

            return;
        }

        if ($driver === 'mysql') {
            DB::statement(
                "ALTER TABLE application_documents MODIFY COLUMN doc_type ENUM('cv', 'ktp', 'transkrip', 'surat_pengantar') NOT NULL",
            );

            return;
        }

        if ($driver === 'sqlite') {
            Schema::table('application_documents', function (Blueprint $table): void {
                $table->enum('doc_type', ['cv', 'ktp', 'transkrip', 'surat_pengantar'])->change();
            });

            return;
        }

        throw new RuntimeException("Unsupported database driver for application document types: {$driver}");
    }
};
