<?php

namespace Tests\Feature;

use App\Mail\MailCheck;
use Illuminate\Support\Facades\Mail;
use RuntimeException;
use Symfony\Component\Mailer\Exception\TransportException;
use Tests\TestCase;

class MailCheckCommandTest extends TestCase
{
    public function test_valid_address_receives_plain_text_email_and_output_shows_mailer_and_host(): void
    {
        config([
            'mail.default' => 'smtp',
            'mail.mailers.smtp.host' => 'smtp-relay.brevo.com',
        ]);
        Mail::fake();

        $this->artisan('mail:check', ['to' => 'recipient@example.test'])
            ->expectsOutput('Mailer: smtp')
            ->expectsOutput('Host: smtp-relay.brevo.com')
            ->doesntExpectOutputToContain('MAIL_USERNAME')
            ->doesntExpectOutputToContain('MAIL_PASSWORD')
            ->assertExitCode(0);

        Mail::assertSent(MailCheck::class, 'recipient@example.test');
        Mail::sent(MailCheck::class)->first()->assertSeeInText('Email uji dari aplikasi.');
    }

    public function test_invalid_address_is_rejected_without_sending_email(): void
    {
        Mail::fake();

        $this->artisan('mail:check', ['to' => 'not-an-email'])
            ->expectsOutput('Alamat email tujuan tidak valid.')
            ->assertExitCode(1);

        Mail::assertNothingSent();
    }

    public function test_transport_failure_does_not_expose_exception_details(): void
    {
        Mail::shouldReceive('to')
            ->once()
            ->with('recipient@example.test')
            ->andThrow(new RuntimeException('Sensitive transport details'));

        $this->artisan('mail:check', ['to' => 'recipient@example.test'])
            ->expectsOutput('Email uji gagal dikirim. Detail disembunyikan untuk keamanan.')
            ->doesntExpectOutputToContain('Sensitive transport details')
            ->assertExitCode(1);
    }

    public function test_smtp_authentication_failure_shows_safe_guidance_without_exception_details(): void
    {
        Mail::shouldReceive('to')
            ->once()
            ->with('recipient@example.test')
            ->andThrow(new TransportException(
                'Authentication failed for username demo-login and credential demo-token',
                525,
            ));

        $this->artisan('mail:check', ['to' => 'recipient@example.test'])
            ->expectsOutput('SMTP menolak autentikasi. Periksa login SMTP dari tab SMTP dan gunakan SMTP key, bukan API key.')
            ->doesntExpectOutputToContain('demo-login')
            ->doesntExpectOutputToContain('demo-token')
            ->assertExitCode(1);
    }

    public function test_brevo_unauthorized_ip_failure_shows_authorized_ip_guidance(): void
    {
        Mail::shouldReceive('to')
            ->once()
            ->with('recipient@example.test')
            ->andThrow(new TransportException(
                'Failed to authenticate on SMTP server with username "demo-login". Expected response code "235" but got code "525", with message "525 5.7.1 Unauthorized IP address".',
                525,
            ));

        $this->artisan('mail:check', ['to' => 'recipient@example.test'])
            ->expectsOutput('Brevo menolak IP server ini (525 Unauthorized IP address). Buka Brevo > Security > Authorized IPs, lalu tambahkan IP publik server atau nonaktifkan pembatasan IP.')
            ->doesntExpectOutputToContain('demo-login')
            ->assertExitCode(1);
    }
}
