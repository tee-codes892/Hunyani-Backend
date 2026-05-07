<?php

namespace Database\Factories;

use App\Models\LeaveRequest;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<LeaveRequest>
 */
class LeaveRequestFactory extends Factory
{
    protected $model = LeaveRequest::class;

    public function definition(): array
    {
        return [
            'employee_id' => fake()->uuid(),
            'employee_name' => fake()->name(),
            'leave_type' => 'Annual',
            'start_date' => now(),
            'end_date' => now()->addDays(3),
            'number_of_days' => 3,
            'status' => 'Pending',
            'apply_date' => now(),
        ];
    }
}
