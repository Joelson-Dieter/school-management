<?php

namespace App\Mail;

use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;

class SchoolMessage extends Mailable
{
    public function __construct(
        public string $subjectLine,
        public string $bodyText,
    ) {
    }

    public function envelope(): Envelope
    {
        return new Envelope(subject: $this->subjectLine);
    }

    public function content(): Content
    {
        return new Content(
            view: 'emails.message',
            with: [
                'bodyText' => $this->bodyText,
                'school'   => (string) config('notify.school_name'),
            ],
        );
    }
}