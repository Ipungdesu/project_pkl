<?php

namespace Tests\Feature\Operator;

use App\Models\User;

class PortalAccessTest extends OperatorPortalTestCase
{
    public function test_operator_can_open_each_portal_page(): void
    {
        $this->actingAs($this->userWithRole('operator'));

        $this->get(route('operator.dashboard'))
            ->assertOk()
            ->assertDontSee('Halo,');
        $this->get(route('operator.users.index'))->assertOk();
        $this->get(route('operator.audit.index'))->assertOk();
        $this->get(route('admin.dashboard'))->assertForbidden();
        $this->get(route('admin.jobs.index'))->assertForbidden();
        $this->post(route('admin.jobs.store'), [])->assertForbidden();
    }

    public function test_non_operator_roles_are_forbidden_from_portal_pages(): void
    {
        foreach (['admin', 'magang', 'karyawan'] as $role) {
            $this->actingAs($this->userWithRole($role));

            $this->get(route('operator.dashboard'))->assertForbidden();
            $this->get(route('operator.users.index'))->assertForbidden();
            $this->get(route('operator.audit.index'))->assertForbidden();
        }
    }

    public function test_guest_is_redirected_to_login_from_portal_pages(): void
    {
        $this->get(route('operator.dashboard'))->assertRedirect(route('login'));
        $this->get(route('operator.users.index'))->assertRedirect(route('login'));
        $this->get(route('operator.audit.index'))->assertRedirect(route('login'));
    }

    public function test_legacy_admin_application_route_redirects_to_the_registered_applications_index(): void
    {
        $this->actingAs($this->userWithRole('operator'))
            ->get(route('admin.application.index'))
            ->assertRedirect(route('admin.applications.index'));
    }

    private function userWithRole(string $role): User
    {
        $user = new User;
        $user->forceFill([
            'name' => 'Portal Test User',
            'email_verified_at' => now(),
            'role' => $role,
            'status' => 'active',
        ]);

        return $user;
    }
}
