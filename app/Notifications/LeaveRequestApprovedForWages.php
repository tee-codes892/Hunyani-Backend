<?php

namespace App\Notifications;

use App\Models\LeaveRequest;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

class LeaveRequestApprovedForWages extends Notification implements ShouldQueue
{
    use Queueable;

    public function __construct(public LeaveRequest $leaveRequest) {}

    public function via(object $notifiable): array
    {
        return ['mail', 'database'];
    }

    public function toMail(object $notifiable): MailMessage
    {
        return (new MailMessage)
            ->subject('Approved leave request (Wages)')
            ->greeting('Hello '.$notifiable->name.',')
            ->line('A leave request has been approved by HR.')
            ->line('Employee: '.$this->leaveRequest->employee_name)
            ->line('Dates: '.$this->leaveRequest->start_date?->format('Y-m-d').' to '.$this->leaveRequest->end_date?->format('Y-m-d'))
            ->line('This request is now available in the Wages dashboard.');
    }

    /**
     * @return array<string, mixed>
     */
    public function toDatabase(object $notifiable): array
    {
        return [
            'type' => 'leave_request.approved',
            'leave_request_id' => $this->leaveRequest->id,
            'status' => $this->leaveRequest->status,
            'title' => 'Approved leave request',
            'message' => 'An approved leave request for '.$this->leaveRequest->employee_name.' is available.',
        ];
    }
}

