<?php

namespace App\Mail;

use App\Models\User;
use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;

class WelcomeUserMail extends Mailable
{
    use Queueable, SerializesModels;

    public function __construct(
        public User $user
    ) {}

    public function envelope(): Envelope
    {
        $name = config('app.name', 'Workplace');

        return new Envelope(
            subject: 'Welcome to '.$name.' — your HR account is ready',
        );
    }

    public function content(): Content
    {
        return new Content(
            html: 'emails.welcome-user',
            text: 'emails.welcome-user-text',
        );
    }
}
