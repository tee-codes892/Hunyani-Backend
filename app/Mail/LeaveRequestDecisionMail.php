<?php

namespace App\Mail;

use App\Models\LeaveRequest;
use App\Models\User;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;

class LeaveRequestDecisionMail extends Mailable implements ShouldQueue
{
    use Queueable, SerializesModels;

    public function __construct(
        public LeaveRequest $leaveRequest,
        public User $actedBy
    ) {}

    public function envelope(): Envelope
    {
        $name = config('app.name', 'Workplace');
        $verb = match ($this->leaveRequest->status) {
            'Approved' => 'approved',
            'Rejected' => 'not approved',
            default => 'updated',
        };

        return new Envelope(
            subject: '['.$name.'] Your leave request was '.$verb,
        );
    }

    public function content(): Content
    {
        return new Content(
            html: 'emails.leave-decision',
            text: 'emails.leave-decision-text',
        );
    }
}
