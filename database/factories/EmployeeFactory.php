<?php

namespace Database\Factories;

use App\Models\Employee;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Employee>
 */
class EmployeeFactory extends Factory
{
    protected $model = Employee::class;

    public function definition(): array
    {
        return [
            'first_name' => fake()->firstName(),
            'last_name' => fake()->lastName(),
            'email' => fake()->unique()->safeEmail(),
            'phone' => fake()->phoneNumber(),
            'employee_id' => 'E'.fake()->unique()->numerify('######'),
            'department' => 'Operations',
            'position' => 'Staff',
            'start_date' => now()->subYear(),
            'employment_status' => 'Active',
            'employment_type' => 'Full-time',
            'home_address' => fake()->streetAddress(),
            'town' => fake()->city(),
            'city' => fake()->city(),
            'country' => fake()->country(),
            'emergency_contact' => fake()->name(),
            'emergency_phone' => fake()->phoneNumber(),
            'role' => 'employee',
            'leave_balance' => 0,
        ];
    }

    public function hr(): static
    {
        return $this->state(fn () => [
            'role' => 'hr',
            'department' => 'HR',
            'position' => 'HR Manager',
        ]);
    }

    public function forUser(User $user): static
    {
        return $this->state(fn () => [
            'id' => $user->id,
            'user_id' => $user->id,
            'email' => $user->email,
        ]);
    }
}
