<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Employee extends Model
{
    /** @use HasFactory<\Database\Factories\EmployeeFactory> */
    use HasFactory;

    use HasUuids;

    protected $fillable = [
        'id',
        'user_id',
        'first_name',
        'last_name',
        'email',
        'phone',
        'date_of_birth',
        'gender',
        'marital_status',
        'nationality',
        'id_number',
        'employee_id',
        'department',
        'position',
        'start_date',
        'employment_status',
        'employment_type',
        'reporting_manager',
        'work_location',
        'gross_salary',
        'grade',
        'home_address',
        'address',
        'town',
        'city',
        'country',
        'emergency_contact',
        'emergency_relationship',
        'emergency_phone',
        'education_qualifications',
        'highest_education',
        'institution',
        'graduation_year',
        'bank_name',
        'account_number',
        'bank_branch',
        'skills',
        'notes',
        'role',
        'hod_id',
        'type',
        'has_account',
        'account_created_at',
        'has_changed_password',
        'needs_password_reset',
        'account_exists',
        'first_login',
        'last_login_at',
        'password_set',
        'password_set_at',
        'password_changed_at',
        'leave_balance',
        'last_leave_update',
    ];

    protected $casts = [
        'date_of_birth' => 'date',
        'start_date' => 'date',
        'education_qualifications' => 'array',
        'has_account' => 'boolean',
        'account_created_at' => 'datetime',
        'has_changed_password' => 'boolean',
        'needs_password_reset' => 'boolean',
        'account_exists' => 'boolean',
        'first_login' => 'boolean',
        'last_login_at' => 'datetime',
        'password_set' => 'boolean',
        'password_set_at' => 'datetime',
        'password_changed_at' => 'datetime',
        'last_leave_update' => 'datetime',
        'leave_balance' => 'decimal:2',
    ];

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function contracts(): HasMany
    {
        return $this->hasMany(EmployeeContract::class);
    }

    public function hod(): BelongsTo
    {
        return $this->belongsTo(self::class, 'hod_id');
    }

    public function directReports(): HasMany
    {
        return $this->hasMany(self::class, 'hod_id');
    }

    public static function forUser(User $user): ?self
    {
        return static::query()
            ->where(function ($q) use ($user) {
                $q->where('user_id', $user->id)->orWhere('id', $user->id);
            })
            ->first();
    }

    public function isHr(): bool
    {
        return $this->role === 'hr';
    }

    public function isHod(): bool
    {
        return $this->role === 'hod';
    }

    public function isWages(): bool
    {
        return $this->role === 'wages';
    }
}
