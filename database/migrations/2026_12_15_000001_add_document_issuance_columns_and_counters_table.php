<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('issued_documents', function (Blueprint $table): void {
            if (! Schema::hasColumn('issued_documents', 'release_at')) {
                $table->timestamp('release_at')->nullable()->after('issued_at');
            }

            if (! Schema::hasColumn('issued_documents', 'data_snapshot')) {
                $table->jsonb('data_snapshot')->nullable()->after('release_at');
            }

            if (! Schema::hasColumn('issued_documents', 'revoked_at')) {
                $table->timestamp('revoked_at')->nullable()->after('data_snapshot');
            }

            if (! Schema::hasColumn('issued_documents', 'revoked_by')) {
                $table->foreignId('revoked_by')
                    ->nullable()
                    ->after('revoked_at')
                    ->constrained('users')
                    ->nullOnDelete();
            }

            if (! Schema::hasColumn('issued_documents', 'revocation_reason')) {
                $table->text('revocation_reason')->nullable()->after('revoked_by');
            }

            if (! Schema::hasIndex('issued_documents', 'issued_documents_status_release_at_index')) {
                $table->index(['status', 'release_at'], 'issued_documents_status_release_at_index');
            }
        });

        if (! Schema::hasTable('document_number_counters')) {
            Schema::create('document_number_counters', function (Blueprint $table): void {
                $table->id();
                $table->string('type', 30);
                $table->unsignedSmallInteger('year');
                $table->unsignedInteger('last_number')->default(0);
                $table->timestamps();

                $table->unique(['type', 'year'], 'document_number_counters_type_year_unique');
            });

            if (DB::getDriverName() === 'pgsql') {
                $role = DB::selectOne('select rolbypassrls, rolsuper from pg_roles where rolname = current_user');
                if ($role && ($role->rolbypassrls || $role->rolsuper)) {
                    DB::statement('ALTER TABLE "public"."document_number_counters" ENABLE ROW LEVEL SECURITY');
                }
            }
        }
    }

    public function down(): void
    {
        if (Schema::hasTable('document_number_counters')) {
            if (DB::getDriverName() === 'pgsql') {
                $role = DB::selectOne('select rolbypassrls, rolsuper from pg_roles where rolname = current_user');
                if ($role && ($role->rolbypassrls || $role->rolsuper)) {
                    DB::statement('ALTER TABLE "public"."document_number_counters" DISABLE ROW LEVEL SECURITY');
                }
            }

            Schema::dropIfExists('document_number_counters');
        }

        Schema::table('issued_documents', function (Blueprint $table): void {
            if (Schema::hasIndex('issued_documents', 'issued_documents_status_release_at_index')) {
                $table->dropIndex('issued_documents_status_release_at_index');
            }

            if (Schema::hasColumn('issued_documents', 'revocation_reason')) {
                $table->dropColumn('revocation_reason');
            }

            if (Schema::hasColumn('issued_documents', 'revoked_by')) {
                $table->dropConstrainedForeignId('revoked_by');
            }

            if (Schema::hasColumn('issued_documents', 'revoked_at')) {
                $table->dropColumn('revoked_at');
            }

            if (Schema::hasColumn('issued_documents', 'data_snapshot')) {
                $table->dropColumn('data_snapshot');
            }

            if (Schema::hasColumn('issued_documents', 'release_at')) {
                $table->dropColumn('release_at');
            }
        });
    }
};
