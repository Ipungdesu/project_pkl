<?php

namespace Tests\Feature\Auth;

use App\Mail\OtpMail;
use App\Models\ActivityLog;
use App\Models\OtpCode;
use App\Models\User;
use Illuminate\Support\Facades\Mail;
use Tests\Feature\Models\PostgresFeatureTestCase;

class LoginOtpTest extends PostgresFeatureTestCase
{
    public function test_operator_login_stays_guest_until_second_factor_is_verified(): void
    {
        config(['otp.login_enabled' => true, 'otp.login_roles' => ['operator', 'admin']]);
        Mail::fake();
        $user = User::factory()->create(['email' => 'login-otp-operator@example.test']);
        $user->forceFill(['role' => 'operator', 'status' => 'active'])->save();

        $this->post(route('login'), [
            'email' => $user->email,
            'password' => 'password',
            'remember' => '1',
        ])->assertRedirect(route('login.otp.form'));

        $this->assertGuest();
        $this->assertSame($user->id, session('login_2fa_user_id'));
        $this->assertSame(0, ActivityLog::query()
            ->where('user_id', $user->id)
            ->where('action', 'login_success')
            ->count());

        $code = '';
        Mail::assertSent(OtpMail::class, function (OtpMail $mail) use ($user, &$code): bool {
            $code = $mail->code;

            return $mail->hasTo($user->email)
                && $mail->purpose === 'login_2fa'
                && preg_match('/^\d{6}$/', $code) === 1;
        });

        $this->post(route('login.otp.verify'), ['code' => $code])
            ->assertRedirect(route('operator.dashboard'));

        $this->assertAuthenticatedAs($user);
        $this->assertSame(1, ActivityLog::query()
            ->where('user_id', $user->id)
            ->where('action', 'otp_verified')
            ->count());
        $this->assertSame(1, ActivityLog::query()
            ->where('user_id', $user->id)
            ->where('action', 'login_2fa_passed')
            ->count());
        $this->assertSame(1, ActivityLog::query()
            ->where('user_id', $user->id)
            ->where('action', 'login_success')
            ->count());
        $this->assertStringNotContainsString($code, ActivityLog::query()
            ->where('user_id', $user->id)
            ->pluck('metadata')
            ->toJson());
    }

    public function test_magang_login_with_otp_redirects_to_the_public_landing_page(): void
    {
        config(['otp.login_enabled' => true, 'otp.login_roles' => ['magang']]);
        Mail::fake();
        $user = User::factory()->create(['email' => 'login-otp-magang@example.test']);
        $user->forceFill(['role' => 'magang', 'status' => 'active'])->save();

        $this->post(route('login'), [
            'email' => $user->email,
            'password' => 'password',
        ])->assertRedirect(route('login.otp.form'));

        $mail = Mail::sent(OtpMail::class)->first();
        $this->assertNotNull($mail);

        $this->post(route('login.otp.verify'), ['code' => $mail->code])
            ->assertRedirect(route('beranda'));

        $this->assertAuthenticatedAs($user);
    }

    public function test_unassigned_user_login_with_otp_redirects_to_the_public_landing_page(): void
    {
        config(['otp.login_enabled' => true, 'otp.login_roles' => [null]]);
        Mail::fake();
        $user = User::factory()->create(['email' => 'login-otp-unassigned@example.test']);
        $user->forceFill(['role' => null, 'status' => 'active'])->save();

        $this->post(route('login'), [
            'email' => $user->email,
            'password' => 'password',
        ])->assertRedirect(route('login.otp.form'));

        $mail = Mail::sent(OtpMail::class)->first();
        $this->assertNotNull($mail);

        $this->post(route('login.otp.verify'), ['code' => $mail->code])
            ->assertRedirect(route('beranda'));

        $this->assertAuthenticatedAs($user);
    }

    public function test_operator_and_admin_require_otp_when_enabled_for_their_roles(): void
    {
        config(['otp.login_enabled' => true, 'otp.login_roles' => ['operator', 'admin']]);
        Mail::fake();

        foreach (['operator', 'admin'] as $index => $role) {
            $user = User::factory()->create([
                'email' => 'login-otp-'.$role.'-'.$index.'@example.test',
            ]);
            $user->forceFill(['role' => $role, 'status' => 'active'])->save();

            $this->post(route('login'), [
                'email' => $user->email,
                'password' => 'password',
            ])->assertRedirect(route('login.otp.form'));

            $this->assertGuest();
            $this->flushSession();
        }

        Mail::assertSentTimes(OtpMail::class, 2);
    }

    public function test_operator_and_admin_login_directly_with_default_otp_settings(): void
    {
        config(['otp.login_enabled' => false, 'otp.login_roles' => []]);
        Mail::fake();

        foreach (['operator', 'admin'] as $index => $role) {
            $user = User::factory()->create([
                'email' => 'login-otp-default-'.$role.'-'.$index.'@example.test',
            ]);
            $user->forceFill(['role' => $role, 'status' => 'active'])->save();

            $this->post(route('login'), [
                'email' => $user->email,
                'password' => 'password',
            ])->assertRedirect(route($role.'.dashboard'));

            $this->assertAuthenticatedAs($user);
            $this->post(route('logout'));
        }

        Mail::assertNothingSent();
    }

    public function test_expired_pending_login_cannot_be_used_to_verify_otp(): void
    {
        config(['otp.login_enabled' => true, 'otp.login_roles' => ['operator', 'admin']]);
        Mail::fake();
        $user = User::factory()->create(['email' => 'login-otp-expired@example.test']);
        $user->forceFill(['role' => 'operator', 'status' => 'active'])->save();

        $this->post(route('login'), [
            'email' => $user->email,
            'password' => 'password',
        ])->assertRedirect(route('login.otp.form'));

        $this->travel(10)->minutes();

        $this->get(route('login.otp.form'))->assertRedirect(route('login'));
        $this->post(route('login.otp.verify'), ['code' => '123456'])
            ->assertRedirect(route('login'))
            ->assertSessionHasErrors('email');

        $this->assertGuest();
        $this->assertNull(session('login_2fa_user_id'));
    }

    public function test_roles_outside_configuration_login_without_otp(): void
    {
        config(['otp.login_enabled' => true, 'otp.login_roles' => ['operator', 'admin']]);
        Mail::fake();

        foreach ([
            'magang' => 'beranda',
            'karyawan' => 'beranda',
        ] as $index => $route) {
            $user = User::factory()->create([
                'email' => 'login-no-otp-'.$index.'@example.test',
            ]);
            $user->forceFill(['role' => $index, 'status' => 'active'])->save();

            $this->post(route('login'), [
                'email' => $user->email,
                'password' => 'password',
            ])->assertRedirect(route($route));

            $this->assertAuthenticatedAs($user);
            $this->post(route('logout'));
        }

        Mail::assertNothingSent();
    }

    public function test_empty_configured_role_list_disables_login_otp(): void
    {
        config(['otp.login_enabled' => true, 'otp.login_roles' => []]);
        $user = User::factory()->create(['email' => 'login-otp-disabled@example.test']);
        $user->forceFill(['role' => 'admin', 'status' => 'active'])->save();

        $this->post(route('login'), [
            'email' => $user->email,
            'password' => 'password',
        ])->assertRedirect(route('admin.dashboard'));

        $this->assertAuthenticatedAs($user);
    }

    public function test_five_wrong_login_otp_attempts_lock_the_account(): void
    {
        config(['otp.login_enabled' => true, 'otp.login_roles' => ['operator', 'admin']]);
        Mail::fake();
        $this->travelTo('2026-11-30 12:00:00');
        $user = User::factory()->create(['email' => 'login-otp-lock@example.test']);
        $user->forceFill(['role' => 'admin', 'status' => 'active'])->save();

        $this->post(route('login'), [
            'email' => $user->email,
            'password' => 'password',
        ])->assertRedirect(route('login.otp.form'));

        $mail = Mail::sent(OtpMail::class)->first();
        $this->assertNotNull($mail);
        $wrongCode = sprintf('%06d', (((int) $mail->code + 1) % 1000000));

        for ($attempt = 0; $attempt < 5; $attempt++) {
            $response = $this->post(route('login.otp.verify'), ['code' => $wrongCode]);

            if ($attempt < 4) {
                $response->assertSessionHasErrors('code');
            } else {
                $response->assertRedirect(route('login'));
            }
        }

        $user->refresh();
        $this->assertGuest();
        $this->assertSame(5, (int) $user->failed_login_count);
        $this->assertSame(now()->addMinutes(15)->timestamp, $user->locked_until->timestamp);
        $this->assertSame(5, OtpCode::query()
            ->where('user_id', $user->id)
            ->where('purpose', 'login_2fa')
            ->value('attempts'));
        $this->assertSame(1, ActivityLog::query()
            ->where('user_id', $user->id)
            ->where('action', 'otp_locked')
            ->count());
        $this->assertSame(1, ActivityLog::query()
            ->where('user_id', $user->id)
            ->where('action', 'lockout')
            ->count());
    }
}
