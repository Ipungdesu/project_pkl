<?php

use App\Mail\MailCheck;
use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Validator;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

Artisan::command('mail:check {to}', function () {
    $recipient = (string) $this->argument('to');

    if (Validator::make(['to' => $recipient], ['to' => ['required', 'email']])->fails()) {
        $this->error('Alamat email tujuan tidak valid.');

        return 1;
    }

    $mailer = (string) config('mail.default');
    if (preg_match('/\A[a-zA-Z0-9_-]+\z/', $mailer) !== 1) {
        $mailer = 'unknown';
    }

    $configuredHost = (string) config("mail.mailers.{$mailer}.host", '');
    $hostUrl = str_contains($configuredHost, '://')
        ? $configuredHost
        : 'tcp://'.$configuredHost;
    $host = parse_url($hostUrl, PHP_URL_HOST);

    $this->line("Mailer: {$mailer}");
    $this->line('Host: '.(is_string($host) && $host !== '' ? $host : 'not configured'));

    try {
        Mail::to($recipient)->send(new MailCheck);
    } catch (Throwable $exception) {
        $exceptionMessage = strtolower($exception->getMessage());
        $failureMessage = match (true) {
            str_contains($exceptionMessage, 'unauthorized ip') => 'Brevo menolak IP server ini (525 Unauthorized IP address). Buka Brevo > Security > Authorized IPs, lalu tambahkan IP publik server atau nonaktifkan pembatasan IP.',
            $exception->getCode() === 535 || str_contains($exceptionMessage, 'auth') => 'SMTP menolak autentikasi. Periksa login SMTP dari tab SMTP dan gunakan SMTP key, bukan API key.',
            str_contains($exceptionMessage, 'timed out'), str_contains($exceptionMessage, 'timeout') => 'Koneksi SMTP timeout. Pastikan port 587 dapat diakses dari jaringan aplikasi.',
            str_contains($exceptionMessage, 'tls'), str_contains($exceptionMessage, 'certificate') => 'Negosiasi TLS SMTP gagal. Periksa pengaturan TLS dan waktu sistem.',
            default => 'Email uji gagal dikirim. Detail disembunyikan untuk keamanan.',
        };

        $this->error($failureMessage);

        return 1;
    }

    $this->info('Email uji berhasil dikirim.');

    return 0;
})->purpose('Send a test email using the configured mailer');
