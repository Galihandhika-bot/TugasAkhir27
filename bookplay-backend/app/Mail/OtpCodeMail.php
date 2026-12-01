<?php

namespace App\Mail;

use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;

class OtpCodeMail extends Mailable
{
    use Queueable, SerializesModels;

    public function __construct(
        public string $recipientName,
        public string $code,
        public int $expiresInMinutes,
        public string $purpose = 'register',
    ) {}

    public function envelope(): Envelope
    {
        return new Envelope(
            subject: match ($this->purpose) {
                'reset_password' => 'Kode atur ulang kata sandi PlayBook: ' . $this->code,
                'admin_login' => 'Kode masuk admin PlayBook: ' . $this->code,
                'login' => 'Kode verifikasi masuk PlayBook: ' . $this->code,
                default => 'Kode verifikasi PlayBook: ' . $this->code,
            },
        );
    }

    public function content(): Content
    {
        return new Content(
            view: 'emails.otp-code',
            text: 'emails.otp-code-text',
        );
    }
}
