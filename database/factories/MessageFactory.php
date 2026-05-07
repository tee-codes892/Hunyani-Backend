<?php

namespace Database\Factories;

use App\Models\Message;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Message>
 */
class MessageFactory extends Factory
{
    protected $model = Message::class;

    public function definition(): array
    {
        $a = fake()->uuid();
        $b = fake()->uuid();
        $ids = [$a, $b];
        sort($ids);

        return [
            'text' => fake()->sentence(),
            'sender' => $a,
            'receiver' => $b,
            'chat_id' => $ids[0].'_'.$ids[1],
            'sent_at' => now(),
            'is_read' => false,
        ];
    }
}
