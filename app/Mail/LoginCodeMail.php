<?php

namespace App\Mail;

use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;

class LoginCodeMail extends Mailable
{
    public function __construct(
        public string $nom,
        public string $code,
    ) {}

    public function envelope(): Envelope
    {
        return new Envelope(
            subject: 'Code de connexion — Al Jazeera Hotel',
        );
    }

    public function content(): Content
    {
        return new Content(
            htmlString: '<p>Bonjour '.e($this->nom).',</p>'
                .'<p>Votre code de connexion est :</p>'
                .'<p style="font-size:28px;letter-spacing:6px;font-weight:700">'.e($this->code).'</p>'
                .'<p>Il est valable 10 minutes. Si vous n’avez pas demandé cette connexion, ignorez ce message.</p>'
                .'<p>Al Jazeera Hotel</p>',
        );
    }
}
