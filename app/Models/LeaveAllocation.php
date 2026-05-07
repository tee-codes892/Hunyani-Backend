<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class LeaveAllocation extends Model
{
    /** @use HasFactory<\Database\Factories\LeaveAllocationFactory> */
    use HasFactory;

    use HasUuids;

    protected $fillable = [
        'composite_key',
        'employee_id',
        'days',
        'month',
        'year',
        'reason',
        'assigned_on',
        'type',
    ];

    protected $casts = [
        'days' => 'decimal:2',
        'month' => 'integer',
        'year' => 'integer',
        'assigned_on' => 'datetime',
    ];
}
