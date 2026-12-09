<?php

namespace App\Mail;

use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;

/** A school message (announcement, notice, receipt) wrapped in the school's header and footer. */
class BroadcastMail extends Mailable
{
    public function __construct(public string $subjectLine, public string $messageBody)
    {
    }

    public function envelope(): Envelope
    {
        return new Envelope(subject: $this->subjectLine);
    }

    public function content(): Content
    {
        return new Content(view: 'emails.broadcast', with: ['subjectLine' => $this->subjectLine, 'messageBody' => $this->messageBody]);
    }
}
