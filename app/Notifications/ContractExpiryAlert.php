<?php

namespace App\Notifications;

use App\Models\EmployeeContract;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

class ContractExpiryAlert extends Notification implements ShouldQueue
{
    use Queueable;

    public function __construct(
        public EmployeeContract $contract,
        public bool $expired,
        public int $remainingDays
    ) {}

    public function via(object $notifiable): array
    {
        return ['mail', 'database'];
    }

    public function toMail(object $notifiable): MailMessage
    {
        $employee = $this->contract->employee;
        $subject = $this->expired ? 'Contract expired' : 'Contract expiring soon';
        $line = $this->expired
            ? 'A contract has expired and requires action.'
            : 'A contract is due to expire in '.$this->remainingDays.' day(s).';

        return (new MailMessage)
            ->subject($subject)
            ->greeting('Hello '.$notifiable->name.',')
            ->line($line)
            ->line('Employee: '.trim(($employee?->first_name ?? '').' '.($employee?->last_name ?? '')))
            ->line('Contract #: '.$this->contract->contract_number)
            ->line('End date: '.$this->contract->to_date?->format('Y-m-d'));
    }

    /**
     * @return array<string, mixed>
     */
    public function toDatabase(object $notifiable): array
    {
        $employee = $this->contract->employee;

        return [
            'type' => $this->expired ? 'contract.expired' : 'contract.expiring_soon',
            'contract_id' => $this->contract->id,
            'employee_id' => $this->contract->employee_id,
            'title' => $this->expired ? 'Contract expired' : 'Contract expiring soon',
            'message' => $this->expired
                ? 'Contract '.$this->contract->contract_number.' for '.trim(($employee?->first_name ?? '').' '.($employee?->last_name ?? '')).' has expired.'
                : 'Contract '.$this->contract->contract_number.' expires in '.$this->remainingDays.' day(s).',
            'remaining_days' => $this->remainingDays,
            'to_date' => $this->contract->to_date?->format('Y-m-d'),
        ];
    }
}

