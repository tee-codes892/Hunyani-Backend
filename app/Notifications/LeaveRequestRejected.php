<?php

namespace App\Notifications;

use App\Models\LeaveRequest;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

class LeaveRequestRejected extends Notification implements ShouldQueue
{
    use Queueable;

    public function __construct(
        public LeaveRequest $leaveRequest,
        public string $rejectedByRole
    ) {}

    public function via(object $notifiable): array
    {
        return ['mail', 'database'];
    }

    public function toMail(object $notifiable): MailMessage
    {
        $reason = $this->leaveRequest->rejection_reason ?: '(no reason provided)';

        return (new MailMessage)
            ->subject('Your leave request was rejected')
            ->greeting('Hello '.$notifiable->name.',')
            ->line('Your leave request was rejected by '.$this->rejectedByRole.'.')
            ->line('Reason: '.$reason);
    }

    /**
     * @return array<string, mixed>
     */
    public function toDatabase(object $notifiable): array
    {
        return [
            'type' => 'leave_request.rejected',
            'leave_request_id' => $this->leaveRequest->id,
            'status' => $this->leaveRequest->status,
            'title' => 'Leave request rejected',
            'message' => 'Rejected by '.$this->rejectedByRole.': '.($this->leaveRequest->rejection_reason ?: '(no reason provided)'),
            'rejection_reason' => $this->leaveRequest->rejection_reason,
        ];
    }
}

