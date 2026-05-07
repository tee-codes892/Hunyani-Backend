<?php

namespace App\Services;

use App\Models\Employee;
use App\Models\LeaveRequest;
use App\Models\User;
use Illuminate\Support\Facades\DB;

class LeaveRequestService
{
    public const STATUS_PENDING_HOD = 'pending_hod';
    public const STATUS_REJECTED_BY_HOD = 'rejected_by_hod';
    public const STATUS_PENDING_HR = 'pending_hr';
    public const STATUS_REJECTED_BY_HR = 'rejected_by_hr';
    public const STATUS_APPROVED = 'approved';

    public function resolveEmployee(LeaveRequest $request): ?Employee
    {
        $employee = Employee::query()
            ->where(function ($q) use ($request) {
                $q->where('user_id', $request->employee_id)
                    ->orWhere('id', $request->employee_id);
            })
            ->first();

        if ($employee) {
            return $employee;
        }

        if ($request->employee_email) {
            $email = strtolower(trim($request->employee_email));

            return Employee::query()->whereRaw('LOWER(email) = ?', [$email])->first();
        }

        $parts = preg_split('/\s+/', trim($request->employee_name), 2, PREG_SPLIT_NO_EMPTY);
        if (count($parts) >= 1) {
            $first = $parts[0];
            $last = $parts[1] ?? null;
            $q = Employee::query()->where('first_name', $first);
            if ($last) {
                $q->where('last_name', $last);
            }

            return $q->first();
        }

        return null;
    }

    public function applyHodDecision(LeaveRequest $leaveRequest, User $hodUser, string $decision, ?string $rejectionReason = null): LeaveRequest
    {
        return DB::transaction(function () use ($leaveRequest, $hodUser, $decision, $rejectionReason) {
            $leaveRequest->refresh();

            if ($leaveRequest->status !== self::STATUS_PENDING_HOD) {
                return $leaveRequest->fresh();
            }

            if ($decision === 'approve') {
                $leaveRequest->forceFill([
                    'status' => self::STATUS_PENDING_HR,
                    'hod_approval' => 'approved',
                    'hod_approved_by' => $hodUser->id,
                    'hod_approved_at' => now(),
                    'hod_rejected_by' => null,
                    'hod_rejected_at' => null,
                    'hod_acted_by' => $hodUser->email,
                    'hod_acted_at' => now(),
                    'rejection_reason' => null,
                ])->save();
            } elseif ($decision === 'reject') {
                $leaveRequest->forceFill([
                    'status' => self::STATUS_REJECTED_BY_HOD,
                    'hod_approval' => 'rejected',
                    'hod_rejected_by' => $hodUser->id,
                    'hod_rejected_at' => now(),
                    'hod_approved_by' => null,
                    'hod_approved_at' => null,
                    'hod_acted_by' => $hodUser->email,
                    'hod_acted_at' => now(),
                    'rejection_reason' => $rejectionReason,
                ])->save();
            }

            return $leaveRequest->fresh();
        });
    }

    public function applyHrDecision(LeaveRequest $leaveRequest, User $hrUser, string $status, ?string $rejectionReason = null): LeaveRequest
    {
        return DB::transaction(function () use ($leaveRequest, $hrUser, $status, $rejectionReason) {
            $leaveRequest->refresh();

            if ($leaveRequest->status !== self::STATUS_PENDING_HR) {
                return $leaveRequest->fresh();
            }

            if ($status === self::STATUS_APPROVED && $leaveRequest->status !== self::STATUS_APPROVED) {
                $employee = $this->resolveEmployee($leaveRequest);

                $previous = $employee ? (float) $employee->leave_balance : 0.0;
                $requested = (float) $leaveRequest->number_of_days;
                $newBalance = round(max(0, $previous - $requested), 2);
                $deduct = round($previous - $newBalance, 2);

                if ($employee) {
                    $employee->forceFill([
                        'leave_balance' => $newBalance,
                        'last_leave_update' => now(),
                    ])->save();
                }

                $leaveRequest->forceFill([
                    'status' => self::STATUS_APPROVED,
                    'rejection_reason' => null,
                    'approved_by' => $hrUser->email, // legacy field
                    'approved_at' => now(), // legacy field
                    'hr_approval' => 'approved',
                    'hr_approved_by' => $hrUser->id,
                    'hr_approved_at' => now(),
                    'hr_rejected_by' => null,
                    'hr_rejected_at' => null,
                    'hr_acted_by' => $hrUser->email,
                    'hr_acted_at' => now(),
                    'leave_balance_deducted' => $deduct,
                    'previous_leave_balance' => $previous,
                    'new_leave_balance' => $newBalance,
                ])->save();
            } elseif ($status === self::STATUS_REJECTED_BY_HR) {
                $leaveRequest->forceFill([
                    'status' => self::STATUS_REJECTED_BY_HR,
                    'rejection_reason' => $rejectionReason,
                    'approved_by' => $hrUser->email, // legacy field
                    'approved_at' => now(), // legacy field
                    'hr_approval' => 'rejected',
                    'hr_rejected_by' => $hrUser->id,
                    'hr_rejected_at' => now(),
                    'hr_approved_by' => null,
                    'hr_approved_at' => null,
                    'hr_acted_by' => $hrUser->email,
                    'hr_acted_at' => now(),
                ])->save();
            } else {
                $leaveRequest->forceFill([
                    'status' => $status,
                ])->save();
            }

            return $leaveRequest->fresh();
        });
    }
}
