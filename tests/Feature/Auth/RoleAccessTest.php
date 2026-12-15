<?php

namespace Tests\Feature\Auth;

use App\Models\User;
use Tests\Feature\Models\PostgresFeatureTestCase;

class RoleAccessTest extends PostgresFeatureTestCase
{
    public function test_role_matrix_restricts_operator_and_admin_routes(): void
    {
        $routes = [
            'operator' => ['operator.dashboard' => true, 'operator.users.index' => true, 'operator.audit.index' => true, 'admin.dashboard' => false],
            'admin' => ['operator.dashboard' => false, 'operator.users.index' => false, 'operator.audit.index' => false, 'admin.dashboard' => true],
            'magang' => ['operator.dashboard' => false, 'operator.users.index' => false, 'operator.audit.index' => false, 'admin.dashboard' => false],
            'karyawan' => ['operator.dashboard' => false, 'operator.users.index' => false, 'operator.audit.index' => false, 'admin.dashboard' => false],
        ];

        foreach ($routes as $role => $expectedAccess) {
            $user = User::factory()->create();
            $user->forceFill(['role' => $role, 'status' => 'active'])->save();
            $this->actingAs($user);

            foreach ($expectedAccess as $route => $allowed) {
                $response = $this->get(route($route));

                if ($allowed) {
                    $response->assertOk();
                } else {
                    $response->assertForbidden();
                }
            }
        }
    }

    public function test_user_without_a_role_cannot_access_applicant_dashboards(): void
    {
        $user = User::factory()->create();
        $user->forceFill(['role' => null, 'status' => 'active'])->save();

        $this->actingAs($user)
            ->get(route('magang.dashboard'))
            ->assertForbidden();

        $this->get(route('karyawan.dashboard'))
            ->assertForbidden();

        $this->get(route('dashboard'))
            ->assertRedirect(route('beranda'));
    }

    public function test_applicant_dashboard_urls_return_to_the_public_career_landing(): void
    {
        foreach ([
            'magang' => 'magang.dashboard',
            'karyawan' => 'karyawan.dashboard',
        ] as $role => $route) {
            $user = User::factory()->create();
            $user->forceFill(['role' => $role, 'status' => 'active'])->save();

            $this->actingAs($user)
                ->get(route($route))
                ->assertRedirect(route('karir'));

            $this->get(route('dashboard'))
                ->assertRedirect(route('karir'));
        }
    }

    public function test_public_navbar_exposes_staff_panel_destinations_by_role(): void
    {
        foreach ([
            'admin' => 'admin.dashboard',
            'operator' => 'operator.dashboard',
        ] as $role => $panelRoute) {
            $user = User::factory()->create();
            $user->forceFill(['role' => $role, 'status' => 'active'])->save();

            $response = $this->actingAs($user)
                ->get(route('beranda'))
                ->assertOk();

            $response->assertSee('\u0022role\u0022:\u0022'.$role.'\u0022', false)
                ->assertSee('adminPanel: "'.route('admin.dashboard').'"', false)
                ->assertSee('operatorPanel: "'.route('operator.dashboard').'"', false)
                ->assertSee(route($panelRoute), false);
        }
    }

    public function test_dashboard_pages_include_logout_and_security_headers(): void
    {
        $operator = User::factory()->create();
        $operator->forceFill(['role' => 'operator', 'status' => 'active'])->save();

        $response = $this->actingAs($operator)->get(route('operator.dashboard'));

        $response->assertOk()
            ->assertSee('Overview')
            ->assertSee('Logout')
            ->assertSee('Kelola Akun User')
            ->assertSee('Audit Trail')
            ->assertDontSee('Kelola Lowongan')
            ->assertSee(route('beranda'))
            ->assertSee('action="'.route('logout').'"', false)
            ->assertHeader('X-Frame-Options', 'SAMEORIGIN')
            ->assertHeader('X-Content-Type-Options', 'nosniff')
            ->assertHeader('Referrer-Policy', 'strict-origin-when-cross-origin');
    }

    public function test_guest_requests_to_operator_pages_redirect_to_login(): void
    {
        $this->get(route('operator.dashboard'))->assertRedirect(route('login'));
        $this->get(route('operator.users.index'))->assertRedirect(route('login'));
        $this->get(route('operator.audit.index'))->assertRedirect(route('login'));
    }

    public function test_operator_can_create_update_and_suspend_admins_without_deleting_them(): void
    {
        $operator = User::factory()->create();
        $operator->forceFill(['role' => 'operator', 'status' => 'active'])->save();
        $this->actingAs($operator);

        $this->post(route('operator.users.admins.store'), [
            '_form' => 'create-admin',
            'name' => 'Created Admin',
            'email' => 'created-admin@example.test',
            'role' => 'operator',
        ])->assertRedirect(route('operator.users.index'))
            ->assertSessionHas('temporary_password');

        $admin = User::query()->where('email', 'created-admin@example.test')->firstOrFail();
        $this->assertSame('admin', $admin->role);
        $this->assertSame((int) $operator->id, (int) $admin->created_by);

        $this->put(route('operator.users.update', $admin), [
            'name' => 'Updated Admin',
            'email' => $admin->email,
        ])->assertRedirect(route('operator.users.index'));
        $this->assertSame('Updated Admin', $admin->fresh()->name);
        $this->assertSame('admin', $admin->fresh()->role);

        $this->patch(route('operator.users.suspend', $admin))
            ->assertRedirect(route('operator.users.index'));
        $this->assertSame('suspended', $admin->fresh()->status);
        $this->assertModelExists($admin);
    }
}
