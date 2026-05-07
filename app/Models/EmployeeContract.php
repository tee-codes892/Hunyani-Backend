<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class EmployeeContract extends Model
{
    use HasFactory;
    use HasUuids;

    protected $fillable = [
        'employee_id',
        'contract_number',
        'from_date',
        'to_date',
        'status',
        'probation_end_date',
        'notice_period_days',
        'weekly_hours',
        'contract_notes',
        'signed_at',
        'terminated_at',
        'near_expiry_notified_at',
        'expired_notified_at',
        'renewed_from_id',
        'employee_snapshot',
    ];

    protected $casts = [
        'from_date' => 'date',
        'to_date' => 'date',
        'probation_end_date' => 'date',
        'signed_at' => 'datetime',
        'terminated_at' => 'datetime',
        'near_expiry_notified_at' => 'datetime',
        'expired_notified_at' => 'datetime',
        'weekly_hours' => 'decimal:2',
        'employee_snapshot' => 'array',
    ];

    public function employee(): BelongsTo
    {
        return $this->belongsTo(Employee::class);
    }

    public function renewedFrom(): BelongsTo
    {
        return $this->belongsTo(self::class, 'renewed_from_id');
    }

    /**
     * @param  array<string, mixed>  $contractInput
     * @return array<string, mixed>
     */
    public static function buildSnapshot(Employee $employee, array $contractInput): array
    {
        return [
            'captured_at' => now()->toIso8601String(),
            'contract_terms' => [
                'contract_number' => $contractInput['contract_number'] ?? null,
                'from_date' => $contractInput['from_date'] ?? null,
                'to_date' => $contractInput['to_date'] ?? null,
                'probation_end_date' => $contractInput['probation_end_date'] ?? null,
                'notice_period_days' => $contractInput['notice_period_days'] ?? null,
                'weekly_hours' => isset($contractInput['weekly_hours']) ? (float) $contractInput['weekly_hours'] : null,
                'contract_notes' => $contractInput['contract_notes'] ?? null,
            ],
            'employee' => [
                'full_name' => trim($employee->first_name.' '.$employee->last_name),
                'first_name' => $employee->first_name,
                'last_name' => $employee->last_name,
                'employee_code' => $employee->employee_id,
                'email' => $employee->email,
                'phone' => $employee->phone,
                'department' => $employee->department,
                'position' => $employee->position,
                'reporting_manager' => $employee->reporting_manager,
                'work_location' => $employee->work_location,
                'gross_salary' => $employee->gross_salary,
                'grade' => $employee->grade,
                'employment_status' => $employee->employment_status,
                'employment_type' => $employee->employment_type,
                'start_date' => $employee->start_date?->format('Y-m-d'),
                'home_address' => $employee->home_address,
                'town' => $employee->town,
                'city' => $employee->city,
                'country' => $employee->country,
                'emergency_contact' => $employee->emergency_contact,
                'emergency_relationship' => $employee->emergency_relationship,
                'emergency_phone' => $employee->emergency_phone,
                'id_number' => $employee->id_number,
                'nationality' => $employee->nationality,
                'bank_name' => $employee->bank_name,
                'account_number' => $employee->account_number,
                'bank_branch' => $employee->bank_branch,
            ],
        ];
    }
}
