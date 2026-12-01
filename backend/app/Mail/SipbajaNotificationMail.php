<?php

namespace App\Mail;

use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;

class SipbajaNotificationMail extends Mailable
{
    use Queueable, SerializesModels;

    public function __construct(
        public string $judul,
        public string $pesan,
        public ?string $recipientName = null,
        public ?string $actionUrl = null,
    ) {}

    public function envelope(): Envelope
    {
        return new Envelope(
            subject: "[SIPBAJA] {$this->judul}",
        );
    }

    public function content(): Content
    {
        return new Content(
            view: 'emails.sipbaja-notification',
        );
    }
}
