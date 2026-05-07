<?php

namespace App\Http\Resources\Api\V1;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class EmployeeResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'user_id' => $this->user_id,
            'first_name' => $this->first_name,
            'last_name' => $this->last_name,
            'email' => $this->email,
            'phone' => $this->phone,
            'date_of_birth' => $this->date_of_birth?->format('Y-m-d'),
            'gender' => $this->gender,
            'marital_status' => $this->marital_status,
            'nationality' => $this->nationality,
            'id_number' => $this->id_number,
            'employee_id' => $this->employee_id,
            'department' => $this->department,
            'position' => $this->position,
            'start_date' => $this->start_date?->format('Y-m-d'),
            'employment_status' => $this->employment_status,
            'employment_type' => $this->employment_type,
            'reporting_manager' => $this->reporting_manager,
            'work_location' => $this->work_location,
            'gross_salary' => $this->gross_salary,
            'grade' => $this->grade,
            'home_address' => $this->home_address,
            'address' => $this->address,
            'town' => $this->town,
            'city' => $this->city,
            'country' => $this->country,
            'emergency_contact' => $this->emergency_contact,
            'emergency_relationship' => $this->emergency_relationship,
            'emergency_phone' => $this->emergency_phone,
            'education_qualifications' => $this->education_qualifications,
            'highest_education' => $this->highest_education,
            'institution' => $this->institution,
            'graduation_year' => $this->graduation_year,
            'bank_name' => $this->bank_name,
            'account_number' => $this->account_number,
            'bank_branch' => $this->bank_branch,
            'skills' => $this->skills,
            'notes' => $this->notes,
            'role' => $this->role,
            'hod_id' => $this->hod_id,
            'hod' => $this->when(
                $this->relationLoaded('hod') && $this->hod,
                fn () => [
                    'id' => $this->hod->id,
                    'employee_id' => $this->hod->employee_id,
                    'first_name' => $this->hod->first_name,
                    'last_name' => $this->hod->last_name,
                    'email' => $this->hod->email,
                    'department' => $this->hod->department,
                    'position' => $this->hod->position,
                    'role' => $this->hod->role,
                ]
            ),
            'type' => $this->type,
            'has_account' => (bool) $this->has_account,
            'account_created_at' => $this->account_created_at?->toIso8601String(),
            'has_changed_password' => (bool) $this->has_changed_password,
            'needs_password_reset' => (bool) $this->needs_password_reset,
            'account_exists' => (bool) $this->account_exists,
            'first_login' => (bool) $this->first_login,
            'last_login_at' => $this->last_login_at?->toIso8601String(),
            'password_set' => (bool) $this->password_set,
            'password_set_at' => $this->password_set_at?->toIso8601String(),
            'password_changed_at' => $this->password_changed_at?->toIso8601String(),
            'leave_balance' => round((float) $this->leave_balance, 2),
            'last_leave_update' => $this->last_leave_update?->toIso8601String(),
            'created_at' => $this->created_at?->toIso8601String(),
            'updated_at' => $this->updated_at?->toIso8601String(),
        ];
    }
}
