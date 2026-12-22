<?php

namespace App\Mail;

use App\Models\Session;
use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Address;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Collection;

class SessionRoster extends Mailable
{
    use Queueable, SerializesModels;

    public function __construct(
        public Session $session,
        public Collection $attendees,
        public ?int $selectedYear = null,
    ) {}

    public function envelope(): Envelope
    {
        $title = $this->session->event->title ?? "Session #{$this->session->id}";
        $yearLabel = $this->selectedYear ? " ({$this->selectedYear})" : '';

        return new Envelope(
            from: new Address('no-reply@alaska.edu', 'SRDD Mailer Daemon'),
            subject: "SRDD Session Details{$yearLabel}: {$title}",
        );
    }

    public function content(): Content
    {
        return new Content(
            html: 'emails.session-roster',
            text: 'emails.session-roster-text',
        );
    }

    public function attachments(): array
    {
        return [];
    }
}