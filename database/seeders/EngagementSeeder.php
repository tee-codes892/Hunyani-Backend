<?php

namespace Database\Seeders;

use App\Models\Message;
use App\Models\Quiz;
use App\Models\QuizResult;
use App\Models\User;
use App\Support\ChatId;
use Illuminate\Database\Seeder;

class EngagementSeeder extends Seeder
{
    public function run(): void
    {
        $hr = User::query()->where('email', UserEmployeeSeeder::HR_EMAIL)->firstOrFail();
        $alice = User::query()->where('email', UserEmployeeSeeder::ALICE_EMAIL)->firstOrFail();

        $chatId = ChatId::fromUserIds($hr->id, $alice->id);

        Message::query()->create([
            'text' => 'Hi Alice, welcome to the team. Let me know if you need anything from HR.',
            'sender' => $hr->id,
            'receiver' => $alice->id,
            'chat_id' => $chatId,
            'sent_at' => now()->subHours(5),
            'is_read' => true,
        ]);

        Message::query()->create([
            'text' => 'Thanks! I submitted my leave request for next month.',
            'sender' => $alice->id,
            'receiver' => $hr->id,
            'chat_id' => $chatId,
            'sent_at' => now()->subHours(4),
            'is_read' => true,
        ]);

        $quiz = Quiz::query()->create([
            'title' => 'Workplace health & safety (seed)',
            'description' => 'Short demo quiz for API testing.',
            'time_limit' => 20,
            'questions' => [
                [
                    'question_text' => 'What should you do first in case of a fire alarm?',
                    'options' => ['Ignore it', 'Evacuate calmly', 'Finish your email', 'Lock your PC only'],
                    'correct_answer' => 1,
                ],
                [
                    'question_text' => 'Who should you report hazards to?',
                    'options' => ['Nobody', 'HR or safety officer', 'Only your friend', 'Social media'],
                    'correct_answer' => 1,
                ],
            ],
        ]);

        QuizResult::query()->create([
            'quiz_id' => $quiz->id,
            'quiz_title' => $quiz->title,
            'user_id' => $alice->id,
            'user_email' => $alice->email,
            'score' => 100,
            'answers' => ['0' => 1, '1' => 1],
            'completed_at' => now()->subDay(),
        ]);
    }
}
