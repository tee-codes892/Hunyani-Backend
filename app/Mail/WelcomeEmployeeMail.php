<?php

namespace App\Mail;

use App\Models\Employee;
use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;

class WelcomeEmployeeMail extends Mailable
{
    use Queueable, SerializesModels;

    public function __construct(
        public Employee $employee
    ) {}

    public function envelope(): Envelope
    {
        $name = config('app.name', 'Workplace');

        return new Envelope(
            subject: 'You have been added to '.$name,
        );
    }

    public function content(): Content
    {
        return new Content(
            html: 'emails.welcome-employee',
            text: 'emails.welcome-employee-text',
        );
    }
}
