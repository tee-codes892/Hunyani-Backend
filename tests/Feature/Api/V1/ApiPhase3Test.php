<?php

namespace Tests\Feature\Api\V1;

use App\Models\Employee;
use App\Models\Message;
use App\Models\User;
use App\Support\ChatId;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class ApiPhase3Test extends TestCase
{
    use RefreshDatabase;

    /**
     * @return array{0: User, 1: string}
     */
    protected function createHrUserWithToken(): array
    {
        $user = User::factory()->create([
            'name' => 'HR Person',
            'email' => 'hr-phase3@example.com',
            'password' => Hash::make('secret123'),
        ]);

        Employee::factory()->forUser($user)->create([
            'first_name' => 'HR',
            'last_name' => 'Person',
            'phone' => '+1',
            'employee_id' => 'HR-P3',
            'department' => 'HR',
            'position' => 'Manager',
            'start_date' => now()->subYear(),
            'employment_status' => 'Active',
            'employment_type' => 'Full-time',
            'home_address' => '1',
            'town' => 'T',
            'city' => 'C',
            'country' => 'X',
            'emergency_contact' => 'E',
            'emergency_phone' => '+2',
            'role' => 'hr',
        ]);

        return [$user, $user->createToken('t')->plainTextToken];
    }

    public function test_employees_list_paginated_shape(): void
    {
        [, $token] = $this->createHrUserWithToken();

        $this->withHeader('Authorization', 'Bearer '.$token)
            ->getJson('/api/v1/employees?page=1&per_page=5')
            ->assertOk()
            ->assertJsonStructure(['data', 'meta' => ['current_page', 'per_page', 'total', 'last_page']]);
    }

    public function test_leave_request_supporting_document_url(): void
    {
        $emp = User::factory()->create(['email' => 'e@p3.com', 'password' => Hash::make('x')]);
        Employee::factory()->forUser($emp)->create([
            'first_name' => 'E',
            'last_name' => 'E',
            'phone' => '1',
            'employee_id' => 'E-P3',
            'department' => 'D',
            'position' => 'P',
            'start_date' => now(),
            'employment_status' => 'Active',
            'employment_type' => 'Full-time',
            'home_address' => 'a',
            'town' => 't',
            'city' => 'c',
            'country' => 'x',
            'emergency_contact' => 'ec',
            'emergency_phone' => '2',
        ]);
        $empToken = $emp->createToken('e')->plainTextToken;

        $url = 'https://example.com/docs/leave-proof.pdf';

        $res = $this->withHeader('Authorization', 'Bearer '.$empToken)
            ->postJson('/api/v1/leave-requests', [
                'employee_id' => $emp->id,
                'employee_name' => 'E E',
                'leave_type' => 'Sick',
                'start_date' => '2026-05-01',
                'end_date' => '2026-05-02',
                'number_of_days' => 1,
                'supporting_document_url' => $url,
            ]);

        $res->assertStatus(201)->assertJsonPath('supporting_document_url', $url);
    }

    public function test_chat_messages_since_filters(): void
    {
        [$u1] = $this->createHrUserWithToken();
        $u2 = User::factory()->create();

        $chatId = ChatId::fromUserIds($u1->id, $u2->id);

        $old = Message::query()->create([
            'text' => 'old',
            'sender' => $u1->id,
            'receiver' => $u2->id,
            'chat_id' => $chatId,
            'sent_at' => now()->subHour(),
            'is_read' => false,
        ]);

        $new = Message::query()->create([
            'text' => 'new',
            'sender' => $u2->id,
            'receiver' => $u1->id,
            'chat_id' => $chatId,
            'sent_at' => now(),
            'is_read' => false,
        ]);

        $this->actingAs($u1, 'sanctum')
            ->getJson('/api/v1/chats/'.$chatId.'/messages?since='.urlencode($old->sent_at->toIso8601String()))
            ->assertOk()
            ->assertJsonCount(1)
            ->assertJsonPath('0.id', $new->id);
    }
}
