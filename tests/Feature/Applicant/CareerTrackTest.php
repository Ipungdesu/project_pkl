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

    public function test_applicant_cannot_manually_select_a_track(): void
    {
        $user = $this->applicant();

        $this->actingAs($user)
            ->postJson(route('applicant.track.update'), ['track' => 'magang'])
            ->assertStatus(410)
            ->assertJson([
                'message' => 'Jalur pelamar ditentukan dari lowongan pertama yang dilamar.',
            ]);

        $this->assertNull($user->fresh()->role);
    }

    public function test_applicant_cannot_set_a_track_while_saving_a_profile_draft(): void
    {
        $user = $this->applicant();

        $this->actingAs($user)
            ->putJson(route('applicant.profile.career-data.update'), [
                'profile' => [
                    'track' => 'magang',
                ],
            ])
            ->assertUnprocessable()
            ->assertJsonValidationErrors('profile.track');

        $this->assertNull($user->fresh()->role);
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
