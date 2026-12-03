<?php

namespace Tests\Feature\Applicant;

use App\Models\User;
use Tests\Feature\Models\PostgresFeatureTestCase;

class CareerTrackTest extends PostgresFeatureTestCase
{
    public function test_guest_receives_401_when_selecting_a_track(): void
    {
        $this->postJson(route('applicant.track.update'), ['track' => 'magang'])
            ->assertUnauthorized();
    }

    public function test_applicant_can_select_the_internship_track(): void
    {
        $user = $this->applicant();

        $this->actingAs($user)
            ->postJson(route('applicant.track.update'), ['track' => 'magang'])
            ->assertOk()
            ->assertJson(['status' => 'updated']);

        $this->assertSame('magang', $user->fresh()->role);
    }

    public function test_applicant_can_select_the_worker_track(): void
    {
        $user = $this->applicant();

        $this->actingAs($user)
            ->postJson(route('applicant.track.update'), ['track' => 'kerja'])
            ->assertOk()
            ->assertJson(['status' => 'updated']);

        $this->assertSame('karyawan', $user->fresh()->role);
    }

    public function test_returns_422_when_track_is_invalid_and_role_remains_unchanged(): void
    {
        $user = $this->applicant();

        $this->actingAs($user)
            ->postJson(route('applicant.track.update'), ['track' => 'admin'])
            ->assertUnprocessable()
            ->assertInvalid(['track' => 'Pilih jalur magang atau kerja.']);

        $this->assertNull($user->fresh()->role);
    }

    public function test_returns_403_when_privileged_user_attempts_track_selection(): void
    {
        $user = $this->userWithRole('admin');

        $this->actingAs($user)
            ->postJson(route('applicant.track.update'), ['track' => 'magang'])
            ->assertForbidden();

        $this->assertSame('admin', $user->fresh()->role);
    }

    private function applicant(): User
    {
        $user = User::factory()->create();
        $user->forceFill([
            'role' => null,
            'status' => 'active',
        ])->save();

        return $user;
    }
}
