<?php

namespace Tests\Feature\Applicant;

use App\Models\User;
use Illuminate\Support\Facades\Hash;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\Feature\Models\PostgresFeatureTestCase;

class PasswordControllerTest extends PostgresFeatureTestCase
{
    #[DataProvider('applicantRoles')]
    public function test_applicants_can_change_their_password(string $role): void
    {
        $user = User::factory()->create([
            'email_verified_at' => now(),
        ]);
        $user->forceFill([
            'role' => $role,
            'status' => 'active',
        ])->save();

        $this->actingAs($user)
            ->get(route('applicant.password.edit'))
            ->assertOk()
            ->assertSee('Ubah Sandi')
            ->assertSee('id="fChangePassword"', false)
            ->assertSee('class="pw" data-n="password"', false)
            ->assertSee('data-r="len"', false)
            ->assertSee('data-r="up"', false)
            ->assertSee('data-r="num"', false)
            ->assertSee('data-r="sym"', false)
            ->assertSee('data-pw', false)
            ->assertSee('data-cf', false)
            ->assertSee('assets/js/auth.js?v=', false)
            ->assertSee('Minimal 8 karakter')
            ->assertSee('Huruf kapital (A–Z)')
            ->assertSee('Angka (0–9)')
            ->assertSee('Simbol (! @ # $ …)');

        $this->put(route('applicant.password.update'), [
            'current_password' => 'password',
            'password' => 'NewPassword123!',
            'password_confirmation' => 'NewPassword123!',
        ])->assertRedirect(route('applicant.password.edit'))
            ->assertSessionHas('success', 'Kata sandi Anda berhasil diperbarui.');

        $this->assertTrue(Hash::check('NewPassword123!', $user->fresh()->password));
        $this->assertDatabaseHas('activity_logs', [
            'user_id' => $user->id,
            'category' => 'security',
            'action' => 'password_updated',
        ]);
    }

    public static function applicantRoles(): array
    {
        return [
            'intern' => ['magang'],
            'employee' => ['karyawan'],
        ];
    }

    #[DataProvider('nonApplicantRoles')]
    public function test_non_applicants_cannot_access_password_change(string $role): void
    {
        $user = User::factory()->create([
            'email_verified_at' => now(),
        ]);
        $user->forceFill([
            'role' => $role,
            'status' => 'active',
        ])->save();

        $this->actingAs($user)
            ->get(route('applicant.password.edit'))
            ->assertForbidden();

        $this->put(route('applicant.password.update'), [
            'current_password' => 'password',
            'password' => 'NewPassword123!',
            'password_confirmation' => 'NewPassword123!',
        ])->assertForbidden();

        $this->assertTrue(Hash::check('password', $user->fresh()->password));
    }

    public static function nonApplicantRoles(): array
    {
        return [
            'admin' => ['admin'],
            'operator' => ['operator'],
        ];
    }

    public function test_guest_is_redirected_to_login_from_password_change(): void
    {
        $this->get(route('applicant.password.edit'))
            ->assertRedirect(route('login'));
    }

    public function test_incorrect_current_password_does_not_change_password(): void
    {
        $user = User::factory()->create([
            'email_verified_at' => now(),
        ]);
        $user->forceFill([
            'role' => 'magang',
            'status' => 'active',
        ])->save();

        $this->actingAs($user)
            ->put(route('applicant.password.update'), [
                'current_password' => 'incorrect-current-password',
                'password' => 'NewPassword123!',
                'password_confirmation' => 'NewPassword123!',
            ])
            ->assertSessionHasErrors('current_password');

        $this->assertTrue(Hash::check('password', $user->fresh()->password));
    }

    #[DataProvider('invalidNewPasswords')]
    public function test_new_password_must_meet_each_complexity_requirement(
        string $newPassword,
        string $expectedError,
    ): void {
        $user = User::factory()->create([
            'email_verified_at' => now(),
        ]);
        $user->forceFill([
            'role' => 'magang',
            'status' => 'active',
        ])->save();

        $this->actingAs($user)
            ->put(route('applicant.password.update'), [
                'current_password' => 'password',
                'password' => $newPassword,
                'password_confirmation' => $newPassword,
            ])
            ->assertSessionHasErrors(['password' => $expectedError]);

        $this->assertTrue(Hash::check('password', $user->fresh()->password));
        $this->assertDatabaseMissing('activity_logs', [
            'user_id' => $user->id,
            'action' => 'password_updated',
        ]);
    }

    public static function invalidNewPasswords(): array
    {
        return [
            'too short' => ['aB1!cde', 'Sandi baru minimal 8 karakter.'],
            'no uppercase' => ['newpass123!', 'Sandi baru harus mengandung huruf kapital, angka, dan simbol.'],
            'no number' => ['NewPassword!', 'Sandi baru harus mengandung huruf kapital, angka, dan simbol.'],
            'no symbol' => ['NewPassword123', 'Sandi baru harus mengandung huruf kapital, angka, dan simbol.'],
        ];
    }
}
