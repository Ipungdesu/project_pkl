<?php

namespace Tests\Feature\Operator;

use App\Models\ActivityLog;
use App\Models\User;
use Illuminate\Support\Facades\DB;

class AuditTrailTest extends OperatorPortalTestCase
{
    private int $userSequence = 0;

    public function test_audit_filters_by_jakarta_day_category_and_search_and_escapes_metadata(): void
    {
        $this->travelTo('2026-11-26 12:00:00');
        $operator = $this->createUser('operator');
        $actor = $this->createUser('admin', [
            'name' => 'Alice <script>alert(1)</script>',
            'email' => 'alice@example.test',
        ]);

        $this->createLog(
            $actor,
            'admin',
            'admin_updated',
            '2026-11-25 17:00:00',
            ['title' => '<script>alert(1)</script>', 'password' => 'must-not-render'],
        );
        $this->createLog($actor, 'admin', 'admin_created', '2026-11-25 16:59:59');
        $this->createLog(null, 'security', 'lockout', '2026-11-26 08:00:00');

        $response = $this->actingAs($operator)->get(route('operator.audit.index', [
            'time' => 'today',
            'category' => 'admin',
            'search' => 'alice',
        ]));

        $response->assertOk()
            ->assertViewHas('logs', function ($logs): bool {
                return $logs->total() === 1
                    && $logs->first()->action === 'admin_updated';
            })
            ->assertSee('Alice &lt;script&gt;alert(1)&lt;/script&gt;', false)
            ->assertSee('&lt;script&gt;alert(1)&lt;/script&gt;', false)
            ->assertDontSee('<script>alert(1)</script>', false)
            ->assertDontSee('must-not-render')
            ->assertDontSee('metadata');
    }

    public function test_audit_paginates_fifteen_rows_and_keeps_filters_in_links(): void
    {
        $operator = $this->createUser('operator');

        for ($index = 1; $index <= 16; $index++) {
            $this->createLog(null, 'application', 'application_submitted', now()->subMinutes($index)->toDateTimeString());
        }

        $this->actingAs($operator)
            ->get(route('operator.audit.index', ['time' => '7d', 'category' => 'application']))
            ->assertOk()
            ->assertViewHas('logs', function ($logs): bool {
                return $logs->count() === 15 && $logs->total() === 16;
            })
            ->assertSee('Sistem/Anonim')
            ->assertSee('time=7d&amp;category=application&amp;page=2', false);
    }

    public function test_csv_export_uses_filters_logs_export_and_escapes_formula_cells(): void
    {
        $operator = $this->createUser('operator');
        $actor = $this->createUser('admin', [
            'name' => '=needle',
        ]);
        $this->createLog(
            $actor,
            'application',
            '=SUM(1,1)',
            now()->toDateTimeString(),
            ['title' => '+SUM(2,2)'],
            '@address',
            '=entity',
        );
        $unrelatedActor = $this->createUser('karyawan', ['name' => 'Different Actor']);
        $this->createLog($unrelatedActor, 'application', 'unrelated_action', now()->toDateTimeString());
        $this->createLog($actor, 'security', 'lockout', now()->toDateTimeString());

        $response = $this->actingAs($operator)->get(route('operator.audit.export', [
            'time' => 'all',
            'category' => 'application',
            'search' => 'needle',
        ]));

        $response->assertOk()
            ->assertStreamed()
            ->assertHeader('content-type', 'text/csv; charset=UTF-8');

        $csvRows = array_map(
            static fn (string $line): array => str_getcsv($line, ',', '"', '\\'),
            array_values(array_filter(explode("\n", trim($response->streamedContent())))),
        );
        $exportedRow = $csvRows[1];
        $exportLog = ActivityLog::query()->where('action', 'audit_exported')->firstOrFail();

        $this->assertCount(2, $csvRows);
        $this->assertSame("'=needle", $exportedRow[1]);
        $this->assertStringStartsWith("'=", $exportedRow[4]);
        $this->assertStringStartsWith("'=Entity", $exportedRow[5]);
        $this->assertSame("'@address", $exportedRow[6]);
        $this->assertSame('admin', $exportLog->category);
        $this->assertSame(['time' => 'all', 'category' => 'application', 'row_limit' => 10000], $exportLog->metadata);
        $this->assertStringNotContainsString('needle', json_encode($exportLog->metadata));
    }

    public function test_csv_export_is_capped_at_ten_thousand_rows(): void
    {
        $operator = $this->createUser('operator');
        $createdAt = now()->toDateTimeString();

        foreach (array_chunk(range(1, 10001), 200) as $batch) {
            $rows = array_map(static fn (int $_): array => [
                'category' => 'auth',
                'action' => 'login_success',
                'created_at' => $createdAt,
            ], $batch);
            DB::table('activity_logs')->insert($rows);
        }

        $response = $this->actingAs($operator)->get(route('operator.audit.export'));
        $csvLines = array_filter(explode("\n", trim($response->streamedContent())));

        $response->assertOk()->assertStreamed();
        $this->assertCount(10001, $csvLines);
    }

    /**
     * @param  array<string, mixed>  $attributes
     */
    private function createUser(string $role, array $attributes = []): User
    {
        $this->userSequence++;
        $sequence = $this->userSequence;

        return User::forceCreate([
            'name' => ucfirst($role).' User '.$sequence,
            'email' => $role.'-'.$sequence.'@example.test',
            'password' => 'test-password',
            'role' => $role,
            'status' => 'active',
            ...$attributes,
        ]);
    }

    /**
     * @param  array<string, mixed>  $metadata
     */
    private function createLog(
        ?User $actor,
        string $category,
        string $action,
        string $createdAt,
        array $metadata = [],
        ?string $ipAddress = null,
        ?string $entityType = 'users',
    ): ActivityLog {
        return ActivityLog::create([
            'user_id' => $actor?->getKey(),
            'category' => $category,
            'action' => $action,
            'entity_type' => $entityType,
            'ip_address' => $ipAddress,
            'metadata' => $metadata,
            'created_at' => $createdAt,
        ]);
    }
}
