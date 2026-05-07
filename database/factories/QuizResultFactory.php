<?php

namespace Database\Factories;

use App\Models\QuizResult;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<QuizResult>
 */
class QuizResultFactory extends Factory
{
    protected $model = QuizResult::class;

    public function definition(): array
    {
        return [
            'quiz_id' => fake()->uuid(),
            'quiz_title' => 'Quiz',
            'user_id' => fake()->uuid(),
            'user_email' => fake()->safeEmail(),
            'score' => 80,
            'answers' => ['0' => 0],
            'completed_at' => now(),
        ];
    }
}
