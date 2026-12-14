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
                'message' => 'Jalur karir dipilih saat pendaftaran dan tidak dapat diubah.',
            ]);

        $this->assertNull($user->fresh()->role);
    }

    public function test_applicant_selects_a_track_once_and_cannot_switch_afterward(): void
    {
        $user = $this->applicant();

        $this->actingAs($user)
            ->putJson(route('applicant.profile.career-data.update'), [
                'profile' => [
                    'track' => 'magang',
                ],
            ])
            ->assertOk()
            ->assertExactJson(['status' => 'saved']);

        $this->assertSame('magang', $user->fresh()->role);
        $this->assertDatabaseHas('profiles', [
            'user_id' => $user->getKey(),
            'full_name' => $user->name,
        ]);
        $this->get(route('profil'))->assertOk();

        $this->putJson(route('applicant.profile.career-data.update'), [
            'profile' => [
                'track' => 'kerja',
            ],
        ])
            ->assertUnprocessable()
            ->assertJsonValidationErrors('profile.track');

        $this->assertSame('magang', $user->fresh()->role);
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
