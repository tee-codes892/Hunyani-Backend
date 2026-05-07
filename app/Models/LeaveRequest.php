<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class LeaveRequest extends Model
{
    /** @use HasFactory<\Database\Factories\LeaveRequestFactory> */
    use HasFactory;

    use HasUuids;

    protected $fillable = [
        'employee_id',
        'submitted_by',
        'employee_name',
        'employee_email',
        'department',
        'position',
        'leave_type',
        'start_date',
        'end_date',
        'number_of_days',
        'reason',
        'contact_during_leave',
        'covering_person',
        'has_supporting_document',
        'supporting_document_url',
        'status',
        'hod_approval',
        'hod_approved_by',
        'hod_rejected_by',
        'hod_approved_at',
        'hod_rejected_at',
        'hr_approval',
        'hr_approved_by',
        'hr_rejected_by',
        'hr_approved_at',
        'hr_rejected_at',
        'hod_acted_by',
        'hod_acted_at',
        'hr_acted_by',
        'hr_acted_at',
        'apply_date',
        'rejection_reason',
        'approved_by',
        'approved_at',
        'leave_balance_deducted',
        'previous_leave_balance',
        'new_leave_balance',
    ];

    protected $casts = [
        'start_date' => 'date',
        'end_date' => 'date',
        'has_supporting_document' => 'boolean',
        'apply_date' => 'datetime',
        'approved_at' => 'datetime',
        'hod_approved_at' => 'datetime',
        'hod_rejected_at' => 'datetime',
        'hr_approved_at' => 'datetime',
        'hr_rejected_at' => 'datetime',
        'hod_acted_at' => 'datetime',
        'hr_acted_at' => 'datetime',
        'number_of_days' => 'decimal:2',
        'leave_balance_deducted' => 'decimal:2',
        'previous_leave_balance' => 'decimal:2',
        'new_leave_balance' => 'decimal:2',
    ];

    public function submittedByEmployee(): BelongsTo
    {
        return $this->belongsTo(Employee::class, 'submitted_by');
    }

    public function hodApprovedByUser(): BelongsTo
    {
        return $this->belongsTo(User::class, 'hod_approved_by');
    }

    public function hodRejectedByUser(): BelongsTo
    {
        return $this->belongsTo(User::class, 'hod_rejected_by');
    }

    public function hrApprovedByUser(): BelongsTo
    {
        return $this->belongsTo(User::class, 'hr_approved_by');
    }

    public function hrRejectedByUser(): BelongsTo
    {
        return $this->belongsTo(User::class, 'hr_rejected_by');
    }
}
