<?php

namespace App\Mail;

use App\Models\LeaveRequest;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;

class LeaveRequestSubmittedMail extends Mailable implements ShouldQueue
{
    use Queueable, SerializesModels;

    public function __construct(
        public LeaveRequest $leaveRequest
    ) {}

    public function envelope(): Envelope
    {
        $name = config('app.name', 'Workplace');

        return new Envelope(
            subject: '['.$name.'] New leave request — '.$this->leaveRequest->employee_name,
        );
    }

    public function content(): Content
    {
        return new Content(
            html: 'emails.leave-submitted',
            text: 'emails.leave-submitted-text',
        );
    }
}
