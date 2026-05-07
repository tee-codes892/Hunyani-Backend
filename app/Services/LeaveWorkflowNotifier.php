<?php

namespace App\Services;

use App\Models\Employee;
use App\Models\LeaveRequest;
use App\Models\User;
use App\Notifications\LeaveRequestApprovedForWages;
use App\Notifications\LeaveRequestNeedsHodReview;
use App\Notifications\LeaveRequestNeedsHrReview;
use App\Notifications\LeaveRequestRejected;

class LeaveWorkflowNotifier
{
    public function notifyHodNewRequest(LeaveRequest $leave): bool
    {
        $hodUser = $this->resolveHodUserForLeave($leave);
        if ($hodUser) {
            $hodUser->notify(new LeaveRequestNeedsHodReview($leave));

            return true;
        }

        return false;
    }

    public function notifyHrPending(LeaveRequest $leave): void
    {
        $this->resolveUsersByRole('hr')->each(fn (User $u) => $u->notify(new LeaveRequestNeedsHrReview($leave)));
    }

    public function notifyWagesApproved(LeaveRequest $leave): void
    {
        $this->resolveUsersByRole('wages')->each(fn (User $u) => $u->notify(new LeaveRequestApprovedForWages($leave)));
    }

    public function notifyEmployeeRejected(LeaveRequest $leave, string $rejectedByRole): void
    {
        $employeeUser = User::query()->find($leave->employee_id);
        if ($employeeUser) {
            $employeeUser->notify(new LeaveRequestRejected($leave, $rejectedByRole));
        }
    }

    protected function resolveHodUserForLeave(LeaveRequest $leave): ?User
    {
        $employee = Employee::query()
            ->where(function ($q) use ($leave) {
                $q->where('user_id', $leave->employee_id)->orWhere('id', $leave->employee_id);
            })
            ->with(['hod.user'])
            ->first();

        return $employee?->hod?->user;
    }

    /**
     * @return \Illuminate\Support\Collection<int, User>
     */
    protected function resolveUsersByRole(string $role)
    {
        return Employee::query()
            ->where('role', $role)
            ->whereNotNull('user_id')
            ->with('user')
            ->get()
            ->map(fn (Employee $e) => $e->user)
            ->filter()
            ->values();
    }
}

