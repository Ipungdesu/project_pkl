<?php

namespace Tests\Feature\Operator;

use App\Models\ActivityLog;
use App\Models\EtlRun;
use App\Models\JobOpening;
use App\Models\User;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

class DashboardMetricsTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        Schema::create('users', function (Blueprint $table): void {
            $table->id();
            $table->string('name');
            $table->string('email')->unique();
            $table->string('password');
            $table->string('role');
            $table->string('status');
            $table->timestamp('locked_until')->nullable();
            $table->timestamps();
        });

        Schema::create('activity_logs', function (Blueprint $table): void {
            $table->id();
            $table->unsignedBigInteger('user_id')->nullable();
            $table->string('category');
            $table->string('action');
            $table->string('entity_type')->nullable();
            $table->unsignedBigInteger('entity_id')->nullable();
            $table->string('ip_address', 45)->nullable();
            $table->json('metadata')->nullable();
            $table->timestamp('created_at')->useCurrent();
        });

        Schema::create('applications', function (Blueprint $table): void {
            $table->id();
            $table->string('status');
        });

        Schema::create('job_openings', function (Blueprint $table): void {
            $table->id();
            $table->string('title');
            $table->string('type');
            $table->text('description');
            $table->text('requirements')->nullable();
            $table->date('deadline')->nullable();
            $table->boolean('is_active')->default(true);
            $table->timestamps();
        });

        Schema::create('etl_runs', function (Blueprint $table): void {
            $table->id();
            $table->timestamp('started_at');
            $table->timestamp('finished_at')->nullable();
            $table->unsignedInteger('rows_loaded')->default(0);
            $table->string('status');
            $table->text('error_message')->nullable();
            $table->timestamps();
        });
    }

    public function test_overview_kpis_match_database_records_and_jakarta_day_bounds(): void
    {
        $this->travelTo('2026-11-26 12:00:00');

        $operator = $this->createUser('operator', '2026-11-26 11:00:00');
        $this->createUser('admin', '2026-11-24 11:00:00');
        $this->createUser('magang', '2026-11-17 11:00:00');
        $this->createUser('karyawan', '2026-11-24 11:00:00');

        $this->createLog($operator, 'auth', 'login_success', '2026-11-25 17:00:00');
        $this->createLog($operator, 'auth', 'login_success', '2026-11-26 16:59:59');
        $this->createLog($operator, 'auth', 'login_success', '2026-11-25 16:59:59');
        $this->createLog($operator, 'security', 'login_failed', '2026-11-26 08:00:00');
        $this->createLog($operator, 'security', 'lockout', '2026-11-26 09:00:00');
        $this->createLog($operator, 'security', 'otp_failed', '2026-11-26 10:00:00');
        $this->createLog($operator, 'auth', 'password_reset', '2026-11-26 11:00:00');

        DB::table('applications')->insert([
            ['status' => 'submitted'],
            ['status' => 'in_review'],
            ['status' => 'draft'],
        ]);

        JobOpening::create([
            'title' => 'Lowongan aktif',
            'type' => 'magang',
            'description' => 'Deskripsi',
            'deadline' => '2026-11-27',
            'is_active' => true,
        ]);
        JobOpening::create([
            'title' => 'Lowongan kedaluwarsa',
            'type' => 'kerja',
            'description' => 'Deskripsi',
            'deadline' => '2026-11-25',
            'is_active' => true,
        ]);
        JobOpening::create([
            'title' => 'Lowongan nonaktif',
            'type' => 'kerja',
            'description' => 'Deskripsi',
            'is_active' => false,
        ]);

        EtlRun::create([
            'started_at' => '2026-11-25 07:00:00',
            'finished_at' => '2026-11-25 07:01:00',
            'rows_loaded' => 12,
            'status' => 'success',
        ]);
        EtlRun::create([
            'started_at' => '2026-11-26 07:00:00',
            'rows_loaded' => 0,
            'status' => 'running',
        ]);

        $response = $this->actingAs($operator)->get(route('operator.dashboard'));

        $response->assertOk()
            ->assertViewHas('totalUsers', 4)
            ->assertViewHas('userRoleCounts', function (Collection $counts): bool {
                return (int) $counts['operator'] === 1
                    && (int) $counts['admin'] === 1
                    && (int) $counts['magang'] === 1
                    && (int) $counts['karyawan'] === 1;
            })
            ->assertViewHas('newUsersLastSevenDays', 3)
            ->assertViewHas('successfulLoginsToday', 2)
            ->assertViewHas('securityEventsToday', 3)
            ->assertViewHas('pendingApplications', 1)
            ->assertViewHas('activeJobOpenings', 1)
            ->assertViewHas('latestEtlRun', function (EtlRun $run): bool {
                return $run->status === 'running'
                    && $run->started_at->format('Y-m-d H:i:s') === '2026-11-26 07:00:00'
                    && $run->rows_loaded === 0;
            })
            ->assertSee('running');
    }

    private function createUser(string $role, string $createdAt): User
    {
        return User::forceCreate([
            'name' => ucfirst($role).' Test',
            'email' => $role.'@example.test',
            'password' => 'temporary-password',
            'role' => $role,
            'status' => 'active',
            'created_at' => $createdAt,
            'updated_at' => $createdAt,
        ]);
    }

    private function createLog(User $user, string $category, string $action, string $createdAt): void
    {
        ActivityLog::create([
            'user_id' => $user->getKey(),
            'category' => $category,
            'action' => $action,
            'created_at' => $createdAt,
        ]);
    }
}
