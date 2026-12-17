<?php

namespace Tests\Feature\Auth;

use App\Models\User;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Mail;
use Tests\Feature\Models\PostgresFeatureTestCase;

class RegistrationTest extends PostgresFeatureTestCase
{
    public function test_registration_page_presents_a_regular_account_registration(): void
    {
        $this->get(route('register'))
            ->assertOk()
            ->assertViewIs('auth.register')
            ->assertSee('Buat Akun')
            ->assertDontSee('name="track"', false)
            ->assertSee('data-r="len"', false)
            ->assertSee('data-r="up"', false)
            ->assertSee('data-r="num"', false)
            ->assertSee('data-r="sym"', false)
            ->assertDontSee('name="role"', false)
            ->assertDontSee('Demo');
    }

    public function test_registration_creates_an_unverified_account_without_assigning_track(): void
    {
        Mail::fake();
        $response = $this->post(route('register'), [
            'name' => 'New Intern',
            'email' => 'new-intern@example.test',
            'agree' => '1',
            'password' => 'strong-password',
            'password_confirmation' => 'strong-password',
        ]);

        $user = User::query()->where('email', 'new-intern@example.test')->firstOrFail();

        $response->assertRedirect(route('verifikasi'));
        $this->assertNull($user->role);
        $this->assertSame('New Intern', $user->profile->full_name);
        $this->assertNull($user->profile->nik_encrypted);
        $this->assertNull($user->email_verified_at);
        $this->assertGuest();
    }

    public function test_registration_ignores_a_client_supplied_role_or_track(): void
    {
        Mail::fake();
        $response = $this->post(route('register'), [
            'name' => 'Forged Role',
            'email' => 'forged-role@example.test',
            'track' => 'kerja',
            'role' => 'admin',
            'agree' => '1',
            'password' => 'strong-password',
            'password_confirmation' => 'strong-password',
        ]);

        $response->assertRedirect(route('verifikasi'));
        $user = User::query()->where('email', 'forged-role@example.test')->firstOrFail();
        $this->assertNull($user->role);
        $this->assertGuest();
    }

    public function test_registration_password_is_hashed(): void
    {
        Mail::fake();
        $this->post(route('register'), [
            'name' => 'Password Test',
            'email' => 'password-test@example.test',
            'agree' => '1',
            'password' => 'strong-password',
            'password_confirmation' => 'strong-password',
        ]);

        $user = User::query()->where('email', 'password-test@example.test')->firstOrFail();
        $this->assertTrue(Hash::check('strong-password', $user->password));
    }

    public function test_registration_resumes_verification_for_an_existing_unverified_applicant(): void
    {
        Mail::fake();
        $user = User::factory()->create([
            'email' => 'pending-registration@example.test',
            'email_verified_at' => null,
            'role' => null,
            'status' => 'active',
        ]);
        $originalPassword = $user->password;

        $this->post(route('register'), [
            'name' => 'Pending Applicant',
            'email' => $user->email,
            'password' => 'another-strong-password',
            'password_confirmation' => 'another-strong-password',
        ])
            ->assertRedirect(route('verifikasi'))
            ->assertSessionHas('status', 'Akun ini sudah dibuat, tetapi email belum diverifikasi. Masukkan kode atau minta kode baru.')
            ->assertSessionHas('email_verification_user_id', $user->getKey());

        $this->assertSame($originalPassword, $user->fresh()->password);
        $this->assertNull($user->fresh()->role);
        Mail::assertNothingSent();
    }

    public function test_registration_preserves_existing_role_on_legacy_unverified_applicant(): void
    {
        Mail::fake();
        $user = User::factory()->create([
            'email' => 'legacy-pending@example.test',
            'email_verified_at' => null,
            'role' => 'magang',
            'status' => 'active',
        ]);

        $this->post(route('register'), [
            'name' => 'Legacy Pending',
            'email' => $user->email,
            'password' => 'another-strong-password',
            'password_confirmation' => 'another-strong-password',
        ])
            ->assertRedirect(route('verifikasi'))
            ->assertSessionHas('email_verification_user_id', $user->getKey());

        $this->assertSame('magang', $user->fresh()->role);
        Mail::assertNothingSent();
    }

    public function test_registration_still_rejects_an_existing_verified_email(): void
    {
        Mail::fake();
        User::factory()->create([
            'email' => 'verified-registration@example.test',
            'email_verified_at' => now(),
            'role' => null,
        ]);

        $this->post(route('register'), [
            'name' => 'Duplicate Applicant',
            'email' => 'verified-registration@example.test',
            'password' => 'strong-password',
            'password_confirmation' => 'strong-password',
        ])->assertSessionHasErrors('email');

        Mail::assertNothingSent();
    }
}
