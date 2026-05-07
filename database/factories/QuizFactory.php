<?php

namespace Database\Factories;

use App\Models\Quiz;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Quiz>
 */
class QuizFactory extends Factory
{
    protected $model = Quiz::class;

    public function definition(): array
    {
        return [
            'title' => fake()->sentence(3),
            'description' => fake()->paragraph(),
            'time_limit' => 15,
            'questions' => [
                [
                    'question_text' => 'Sample?',
                    'options' => ['A', 'B', 'C', 'D'],
                    'correct_answer' => 0,
                ],
            ],
        ];
    }
}
