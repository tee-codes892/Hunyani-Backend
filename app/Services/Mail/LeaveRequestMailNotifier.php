<?php

namespace App\Services\Mail;

use App\Mail\LeaveRequestDecisionMail;
use App\Mail\LeaveRequestSubmittedMail;
use App\Models\LeaveRequest;
use App\Models\User;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;

class LeaveRequestMailNotifier
{
    public function __construct(
        protected LeaveRecipientResolver $recipients,
        protected LeaveApplicantResolver $applicant
    ) {}

    public function notifySubmitted(LeaveRequest $leave): void
    {
        $to = $this->recipients->forNewLeaveSubmission($leave);

        if ($to === []) {
            Log::info('Leave request submitted but no HR/HoD recipients resolved.', ['leave_id' => $leave->id]);

            return;
        }

        Mail::to($to)->queue(new LeaveRequestSubmittedMail($leave));
    }

    public function notifyDecision(LeaveRequest $leave, User $actedBy): void
    {
        $to = $this->applicant->emailFor($leave);

        if (! $to) {
            Log::info('Leave decision recorded but applicant email unknown.', ['leave_id' => $leave->id]);

            return;
        }

        if (! in_array($leave->status, ['Approved', 'Rejected'], true)) {
            return;
        }

        Mail::to($to)->queue(new LeaveRequestDecisionMail($leave, $actedBy));
    }
}
