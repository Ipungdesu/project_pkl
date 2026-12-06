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
    } catch (Throwable) {
        $this->error('Email uji gagal dikirim. Detail disembunyikan untuk keamanan.');

        return 1;
    }

    $this->info('Email uji berhasil dikirim.');

    return 0;
})->purpose('Send a test email using the configured mailer');
