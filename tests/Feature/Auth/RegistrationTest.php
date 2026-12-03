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
            ->assertSee('Buat akun terlebih dahulu')
            ->assertDontSee('name="role"', false)
            ->assertDontSee('Demo');
    }

    public function test_registration_creates_an_applicant_without_requesting_a_role(): void
    {
        Mail::fake();
        $response = $this->post(route('register'), [
            'name' => 'New Intern',
            'email' => 'new-intern@example.test',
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

    public function test_registration_ignores_a_client_supplied_role(): void
    {
        Mail::fake();
        $response = $this->post(route('register'), [
            'name' => 'Forged Role',
            'email' => 'forged-role@example.test',
            'role' => 'admin',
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
            'password' => 'strong-password',
            'password_confirmation' => 'strong-password',
        ]);

        $user = User::query()->where('email', 'password-test@example.test')->firstOrFail();
        $this->assertTrue(Hash::check('strong-password', $user->password));
    }
}
