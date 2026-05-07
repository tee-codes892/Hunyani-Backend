<?php

namespace App\Services\Mail;

use App\Models\LeaveRequest;
use App\Models\User;

class LeaveApplicantResolver
{
    public function emailFor(LeaveRequest $leave): ?string
    {
        if ($leave->employee_email) {
            return strtolower(trim($leave->employee_email));
        }

        $user = User::query()->find($leave->employee_id);

        return $user?->email ? strtolower(trim($user->email)) : null;
    }
}
