<?php

namespace App\Http\Resources\Api\V1;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class LeaveRequestResource extends JsonResource
{
    /**
     * @param  \App\Models\User|null  $user
     * @param  \App\Models\Employee|null  $employee
     * @return array<string, mixed>|null
     */
    protected function actor(?\App\Models\User $user, ?\App\Models\Employee $employee): ?array
    {
        if (! $user && ! $employee) {
            return null;
        }

        return [
            'id' => $user?->id ?? $employee?->user_id ?? $employee?->id,
            'name' => $employee?->first_name ?? $user?->name,
            'surname' => $employee?->last_name,
            'email' => $employee?->email ?? $user?->email,
            'role' => $employee?->role,
        ];
    }

    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'employee_id' => $this->employee_id,
            'employee_name' => $this->employee_name,
            'employee_email' => $this->employee_email,
            'department' => $this->department,
            'position' => $this->position,
            'leave_type' => $this->leave_type,
            'start_date' => $this->start_date?->format('Y-m-d'),
            'end_date' => $this->end_date?->format('Y-m-d'),
            'number_of_days' => round((float) $this->number_of_days, 2),
            'reason' => $this->reason,
            'contact_during_leave' => $this->contact_during_leave,
            'covering_person' => $this->covering_person,
            'has_supporting_document' => (bool) $this->has_supporting_document,
            'supporting_document_url' => $this->supporting_document_url,
            'status' => $this->status,
            'submitted_by' => $this->submitted_by,
            'submitted_by_user' => $this->when(
                $this->relationLoaded('submittedByEmployee'),
                fn () => $this->actor(null, $this->submittedByEmployee)
            ),
            'hod_approval' => $this->hod_approval,
            'hod_approved_by' => $this->hod_approved_by,
            'hod_rejected_by' => $this->hod_rejected_by,
            'hod_approved_by_user' => $this->when(
                $this->relationLoaded('hodApprovedByUser'),
                fn () => $this->actor($this->hodApprovedByUser, $this->hodApprovedByUser?->employeeLinkedByUserId)
            ),
            'hod_rejected_by_user' => $this->when(
                $this->relationLoaded('hodRejectedByUser'),
                fn () => $this->actor($this->hodRejectedByUser, $this->hodRejectedByUser?->employeeLinkedByUserId)
            ),
            'hod_approved_at' => $this->hod_approved_at?->toIso8601String(),
            'hod_rejected_at' => $this->hod_rejected_at?->toIso8601String(),
            'hr_approval' => $this->hr_approval,
            'hr_approved_by' => $this->hr_approved_by,
            'hr_rejected_by' => $this->hr_rejected_by,
            'hr_approved_by_user' => $this->when(
                $this->relationLoaded('hrApprovedByUser'),
                fn () => $this->actor($this->hrApprovedByUser, $this->hrApprovedByUser?->employeeLinkedByUserId)
            ),
            'hr_rejected_by_user' => $this->when(
                $this->relationLoaded('hrRejectedByUser'),
                fn () => $this->actor($this->hrRejectedByUser, $this->hrRejectedByUser?->employeeLinkedByUserId)
            ),
            'hr_approved_at' => $this->hr_approved_at?->toIso8601String(),
            'hr_rejected_at' => $this->hr_rejected_at?->toIso8601String(),
            'hod_acted_by' => $this->hod_acted_by,
            'hod_acted_at' => $this->hod_acted_at?->toIso8601String(),
            'hr_acted_by' => $this->hr_acted_by,
            'hr_acted_at' => $this->hr_acted_at?->toIso8601String(),
            'apply_date' => $this->apply_date?->toIso8601String(),
            'rejection_reason' => $this->rejection_reason,
            'approved_by' => $this->approved_by,
            'approved_at' => $this->approved_at?->toIso8601String(),
            'leave_balance_deducted' => $this->leave_balance_deducted !== null ? round((float) $this->leave_balance_deducted, 2) : null,
            'previous_leave_balance' => $this->previous_leave_balance !== null ? round((float) $this->previous_leave_balance, 2) : null,
            'new_leave_balance' => $this->new_leave_balance !== null ? round((float) $this->new_leave_balance, 2) : null,
            'created_at' => $this->created_at?->toIso8601String(),
            'updated_at' => $this->updated_at?->toIso8601String(),
        ];
    }
}
