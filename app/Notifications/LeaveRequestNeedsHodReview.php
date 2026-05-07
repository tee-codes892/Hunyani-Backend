<?php

namespace App\Notifications;

use App\Models\LeaveRequest;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

class LeaveRequestNeedsHodReview extends Notification implements ShouldQueue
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
            ->subject('Leave request pending HOD approval')
            ->greeting('Hello '.$notifiable->name.',')
            ->line($this->leaveRequest->employee_name.' submitted a leave request.')
            ->line('Dates: '.$this->leaveRequest->start_date?->format('Y-m-d').' to '.$this->leaveRequest->end_date?->format('Y-m-d'))
            ->line('Please review and approve/reject in the system.');
    }

    /**
     * @return array<string, mixed>
     */
    public function toDatabase(object $notifiable): array
    {
        return [
            'type' => 'leave_request.pending_hod',
            'leave_request_id' => $this->leaveRequest->id,
            'status' => $this->leaveRequest->status,
            'title' => 'Leave request pending HOD approval',
            'message' => $this->leaveRequest->employee_name.' submitted a leave request.',
        ];
    }
}

