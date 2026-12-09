<?php

namespace App\Mail;

use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\HtmlString;

class MailCheck extends Mailable
{
    use Queueable, SerializesModels;

    public function envelope(): Envelope
    {
        return new Envelope(
            subject: 'Tes konfigurasi email',
        );
    }

    protected function buildView(): array|string
    {
        return [
            'text' => fn (array $data): HtmlString => new HtmlString('Email uji dari aplikasi.'),
        ];
    }
}
