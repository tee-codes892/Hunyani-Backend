<?php

namespace App\Services\Mail;

use App\Models\Employee;
use App\Models\LeaveRequest;
use Illuminate\Support\Collection;

class LeaveRecipientResolver
{
    /**
     * HR accounts + same-department HoDs (by position keywords) for new leave submissions.
     *
     * @return list<string>
     */
    public function forNewLeaveSubmission(LeaveRequest $leave): array
    {
        $emails = collect();

        $this->addHrEmails($emails);
        $this->addHodEmailsForDepartment($emails, $leave->department, $leave->employee_email);

        return $emails
            ->map(fn (string $e) => strtolower(trim($e)))
            ->filter()
            ->unique()
            ->values()
            ->all();
    }

    /**
     * @param  Collection<int, string>  $emails
     */
    protected function addHrEmails(Collection $emails): void
    {
        Employee::query()
            ->where('role', 'hr')
            ->whereNotNull('user_id')
            ->with('user')
            ->get()
            ->each(function (Employee $employee) use ($emails) {
                $email = $employee->user?->email ?? $employee->email;
                if ($email) {
                    $emails->push($email);
                }
            });
    }

    /**
     * @param  Collection<int, string>  $emails
     */
    protected function addHodEmailsForDepartment(Collection $emails, ?string $department, ?string $excludeEmail): void
    {
        if ($department === null || $department === '') {
            return;
        }

        $keywords = array_values(array_filter(array_map(
            fn ($k) => strtolower(trim((string) $k)),
            config('mail.leave_request.hod_position_keywords', [])
        )));

        if ($keywords === []) {
            return;
        }

        Employee::query()
            ->where('department', $department)
            ->where('role', '!=', 'hr')
            ->where(function ($q) use ($keywords) {
                foreach ($keywords as $kw) {
                    $q->orWhereRaw('LOWER(position) LIKE ?', ['%'.$kw.'%']);
                }
            })
            ->get()
            ->each(function (Employee $employee) use ($emails, $excludeEmail) {
                $email = strtolower(trim($employee->email));
                if ($email === '') {
                    return;
                }
                if ($excludeEmail && $email === strtolower(trim($excludeEmail))) {
                    return;
                }
                $emails->push($employee->email);
            });
    }
}
