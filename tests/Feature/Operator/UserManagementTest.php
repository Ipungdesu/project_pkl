<?php

namespace Tests\Feature\Operator;

use App\Models\ActivityLog;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Mail;

class UserManagementTest extends OperatorPortalTestCase
{
    private int $userSequence = 0;

    public function test_admin_creation_forces_admin_role_and_never_logs_temporary_password(): void
    {
        $operator = $this->createUser('operator');

        $response = $this->actingAs($operator)->post(route('operator.users.admins.store'), [
            '_form' => 'create-admin',
            'name' => 'Created Admin',
            'email' => 'created-admin@example.test',
            'role' => 'operator',
            'password' => 'request-controlled-password',
        ]);

        $response->assertRedirect(route('operator.users.index'))
            ->assertSessionHas('temporary_password');

        $admin = User::query()->where('email', 'created-admin@example.test')->firstOrFail();
        $temporaryPassword = (string) session('temporary_password');
        $log = ActivityLog::query()->where('action', 'admin_created')->firstOrFail();

        $this->assertSame('admin', $admin->role);
        $this->assertSame($operator->getKey(), $admin->created_by);
        $this->assertNotSame('request-controlled-password', $temporaryPassword);
        $this->assertTrue(Hash::check($temporaryPassword, $admin->password));
        $this->assertSame(['role' => 'admin'], $log->metadata);
        $this->assertStringNotContainsString($temporaryPassword, json_encode($log->metadata));
    }

    public function test_operator_created_admin_can_sign_in_with_temporary_password_without_email_verification(): void
    {
        config(['otp.login_enabled' => false, 'otp.login_roles' => []]);
        Mail::fake();
        $operator = $this->createUser('operator');

        $response = $this->actingAs($operator)->post(route('operator.users.admins.store'), [
            '_form' => 'create-admin',
            'name' => 'Created Admin',
            'email' => 'onboarded-admin@example.test',
        ]);
        $response->assertRedirect(route('operator.users.index'))
            ->assertSessionHas('temporary_password');

        $admin = User::query()->where('email', 'onboarded-admin@example.test')->firstOrFail();
        $temporaryPassword = (string) session('temporary_password');

        $this->assertNotNull($admin->email_verified_at);

        $this->post(route('logout'))
            ->assertRedirect('/');
        $this->post(route('login'), [
            'email' => $admin->email,
            'password' => $temporaryPassword,
        ])->assertRedirect(route('admin.dashboard'));

        $this->assertAuthenticatedAs($admin);
        Mail::assertNothingSent();
    }

    public function test_duplicate_admin_email_reopens_the_creation_modal_with_validation_errors(): void
    {
        $operator = $this->createUser('operator');
        $admin = $this->createUser('admin');

        $this->actingAs($operator)->from(route('operator.users.index'))->post(route('operator.users.admins.store'), [
            '_form' => 'create-admin',
            'name' => 'Duplicate Admin',
            'email' => $admin->email,
        ])->assertRedirect(route('operator.users.index'));

        $this->get(route('operator.users.index'))
            ->assertOk()
            ->assertSee("document.getElementById('create-admin-dialog').showModal();", false)
            ->assertSee($admin->email);

        $this->assertSame(1, User::query()->where('role', 'admin')->count());
    }

    public function test_user_directory_filters_and_paginates_without_losing_query_parameters(): void
    {
        $operator = $this->createUser('operator');

        for ($index = 1; $index <= 12; $index++) {
            $this->createUser('admin', [
                'name' => 'Directory User '.$index,
                'status' => $index === 12 ? 'suspended' : 'active',
            ]);
        }

        $response = $this->actingAs($operator)->get(route('operator.users.index', [
            'search' => 'Directory',
            'role' => 'admin',
            'status' => 'active',
        ]));

        $response->assertOk()
            ->assertViewHas('users', function ($users): bool {
                return $users->count() === 10
                    && $users->total() === 11
                    && $users->items()[0]->name === 'Directory User 1';
            })
            ->assertSee('search=Directory&amp;role=admin&amp;status=active&amp;page=2', false);
    }

    public function test_user_directory_filters_accounts_locked_by_lockout(): void
    {
        $operator = $this->createUser('operator');
        $this->createUser('admin');
        $lockedUser = $this->createUser('karyawan', [
            'locked_until' => now()->addMinutes(10),
        ]);
        $this->createUser('magang', ['status' => 'suspended']);

        $this->actingAs($operator)
            ->get(route('operator.users.index', ['status' => 'locked']))
            ->assertOk()
            ->assertViewHas('users', function ($users) use ($lockedUser): bool {
                return $users->total() === 1
                    && $users->first()->is($lockedUser);
            });
    }

    public function test_operator_can_update_admin_and_cannot_change_operator_accounts(): void
    {
        $operator = $this->createUser('operator');
        $admin = $this->createUser('admin');
        $otherOperator = $this->createUser('operator');

        $this->actingAs($operator)->put(route('operator.users.update', $admin), [
            'name' => 'Updated Admin',
            'email' => $admin->email,
        ])->assertRedirect(route('operator.users.index'));

        $this->assertSame('Updated Admin', $admin->fresh()->name);
        $this->assertSame('admin', $admin->fresh()->role);
        $this->assertDatabaseHas('activity_logs', [
            'action' => 'admin_updated',
            'entity_id' => $admin->getKey(),
        ]);

        $this->put(route('operator.users.update', $otherOperator), [
            'name' => 'Changed Operator',
            'email' => 'changed-operator@example.test',
        ])->assertForbidden();
        $this->patch(route('operator.users.suspend', $otherOperator))->assertForbidden();

        $this->assertSame('operator', $otherOperator->fresh()->role);
        $this->assertSame('active', $otherOperator->fresh()->status);
        $this->assertSame('Portal operator', $operator->name);
    }

    public function test_operator_cannot_suspend_self_and_can_suspend_and_reactivate_other_users(): void
    {
        $operator = $this->createUser('operator');
        $admin = $this->createUser('admin', [
            'locked_until' => now()->addMinutes(10),
            'failed_login_count' => 4,
        ]);

        $this->actingAs($operator)->patch(route('operator.users.suspend', $operator))->assertForbidden();
        $this->patch(route('operator.users.suspend', $admin))->assertRedirect(route('operator.users.index'));

        $this->assertSame('suspended', $admin->fresh()->status);
        $this->assertDatabaseHas('activity_logs', [
            'category' => 'admin',
            'action' => 'user_suspended',
            'entity_id' => $admin->getKey(),
        ]);

        $this->patch(route('operator.users.activate', $admin))->assertRedirect(route('operator.users.index'));

        $admin->refresh();
        $this->assertSame('active', $admin->status);
        $this->assertNull($admin->locked_until);
        $this->assertSame(0, $admin->failed_login_count);
        $this->assertDatabaseHas('activity_logs', [
            'action' => 'user_activated',
            'entity_id' => $admin->getKey(),
        ]);
        $this->delete('/operator/admins/'.$admin->getKey())->assertNotFound();
    }

    public function test_password_reset_hashes_temporary_password_logs_no_secret_and_removes_database_sessions(): void
    {
        $operator = $this->createUser('operator');
        $admin = $this->createUser('admin');
        DB::table('sessions')->insert([
            'id' => 'admin-session',
            'user_id' => $admin->getKey(),
            'ip_address' => '127.0.0.1',
            'user_agent' => 'test',
            'payload' => '{}',
            'last_activity' => now()->timestamp,
        ]);
        config(['session.driver' => 'database']);

        $response = $this->actingAs($operator)->post(route('operator.users.reset-password', $admin));

        $response->assertRedirect(route('operator.users.index'))
            ->assertSessionHas('temporary_password');

        $temporaryPassword = (string) session('temporary_password');
        $admin->refresh();
        $log = ActivityLog::query()->where('action', 'password_reset_issued')->firstOrFail();

        $this->assertTrue(Hash::check($temporaryPassword, $admin->password));
        $this->assertNotSame($temporaryPassword, $admin->password);
        $this->assertSame(['target_role' => 'admin'], $log->metadata);
        $this->assertStringNotContainsString($temporaryPassword, json_encode($log->metadata));
        $this->assertDatabaseMissing('sessions', ['id' => 'admin-session']);
    }

    private function createUser(string $role, array $attributes = []): User
    {
        $this->userSequence++;
        $sequence = $this->userSequence;

        return User::forceCreate([
            'name' => 'Portal operator',
            'email' => $role.'-'.$sequence.'@example.test',
            'password' => 'original-password',
            'role' => $role,
            'status' => 'active',
            ...$attributes,
        ]);
    }
}
