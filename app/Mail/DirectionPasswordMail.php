<?php

namespace App\Mail;

use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;

class DirectionPasswordMail extends Mailable
{
    public function __construct(
        public string $nom,
        public string $login,
        public string $password,
    ) {}

    public function envelope(): Envelope
    {
        return new Envelope(
            subject: 'Nouveau mot de passe — Al Jazeera Hotel',
        );
    }

    public function content(): Content
    {
        return new Content(
            htmlString: '<p>Bonjour '.e($this->nom).',</p>'
                .'<p>La Direction vous envoie un nouveau mot de passe.</p>'
                .'<p>Identifiant : <b>'.e($this->login).'</b></p>'
                .'<p>Nouveau mot de passe : <b>'.e($this->password).'</b></p>'
                .'<p>Saisissez-le sur le panneau de connexion. L’ancien mot de passe ne fonctionne plus.</p>'
                .'<p>Al Jazeera Hotel</p>',
        );
    }
}
