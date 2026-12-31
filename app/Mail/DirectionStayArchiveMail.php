<?php

namespace App\Mail;

use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Attachment;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;

class DirectionStayArchiveMail extends Mailable
{
    public function __construct(
        public string $title,
        public string $period,
        public string $pdfPath,
        public string $filename,
    ) {}

    public function envelope(): Envelope
    {
        return new Envelope(
            subject: $this->title,
        );
    }

    public function content(): Content
    {
        return new Content(
            htmlString: '<p>Bonjour,</p>'
                .'<p>Le rapport <b>'.e($this->title).'</b> est créé.</p>'
                .'<p>Période : '.e($this->period).'</p>'
                .'<p>Le PDF est joint et aussi disponible dans Archive séjours.</p>'
                .'<p>Al Jazeera Hotel</p>',
        );
    }

    public function attachments(): array
    {
        return [
            Attachment::fromPath($this->pdfPath)->as($this->filename)->withMime('application/pdf'),
        ];
    }
}
