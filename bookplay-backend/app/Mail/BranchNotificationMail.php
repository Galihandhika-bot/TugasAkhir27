<?php

namespace App\Mail;

use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Queue\SerializesModels;

class BranchNotificationMail extends Mailable
{
    use Queueable, SerializesModels;

    public function __construct(
        public string $subjectLine,
        public string $bodyText,
        public string $toAddress,
    ) {
    }

    public function build(): self
    {
        return $this->to($this->toAddress)
            ->subject($this->subjectLine)
            ->view('emails.branch-notification', ['bodyText' => $this->bodyText])
            ->text('emails.branch-notification-text', ['bodyText' => $this->bodyText]);
    }
}
