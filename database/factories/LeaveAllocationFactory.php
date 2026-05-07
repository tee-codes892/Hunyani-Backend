<?php

namespace Database\Factories;

use App\Models\LeaveAllocation;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<LeaveAllocation>
 */
class LeaveAllocationFactory extends Factory
{
    protected $model = LeaveAllocation::class;

    public function definition(): array
    {
        return [
            'employee_id' => fake()->uuid(),
            'days' => 2,
            'month' => 4,
            'year' => 2026,
            'assigned_on' => now(),
            'type' => 'bulk',
        ];
    }
}
