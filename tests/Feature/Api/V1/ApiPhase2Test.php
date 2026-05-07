<?php

namespace Tests\Feature\Api\V1;

use App\Models\Employee;
use App\Models\EmployeeContract;
use App\Models\LeaveRequest;
use App\Models\User;
use App\Support\ChatId;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class ApiPhase2Test extends TestCase
{
    use RefreshDatabase;

    /**
     * @return array{0: User, 1: string}
     */
    protected function createHrUserWithToken(): array
    {
        $user = User::factory()->create([
            'name' => 'HR Person',
            'email' => 'hr@example.com',
            'password' => Hash::make('secret123'),
        ]);

        Employee::factory()->forUser($user)->create([
            'first_name' => 'HR',
            'last_name' => 'Person',
            'phone' => '+1000000000',
            'employee_id' => 'HR-001',
            'department' => 'HR',
            'position' => 'Manager',
            'start_date' => now()->subYear(),
            'employment_status' => 'Active',
            'employment_type' => 'Full-time',
            'home_address' => '1 St',
            'town' => 'Town',
            'city' => 'City',
            'country' => 'Country',
            'emergency_contact' => 'EC',
            'emergency_phone' => '+1000000001',
            'has_account' => true,
            'has_changed_password' => true,
            'role' => 'hr',
            'leave_balance' => 0,
        ]);

        $token = $user->createToken('test')->plainTextToken;

        return [$user, $token];
    }

    /**
     * @return array{0: User, 1: string}
     */
    protected function createEmployeeUserWithToken(int $leaveBalance = 10): array
    {
        $user = User::factory()->create([
            'name' => 'Emp User',
            'email' => 'emp@example.com',
            'password' => Hash::make('secret123'),
        ]);

        Employee::factory()->forUser($user)->create([
            'first_name' => 'Emp',
            'last_name' => 'User',
            'phone' => '1',
            'employee_id' => 'E-100',
            'department' => 'Ops',
            'position' => 'Staff',
            'start_date' => now(),
            'employment_status' => 'Active',
            'employment_type' => 'Full-time',
            'home_address' => 'a',
            'town' => 't',
            'city' => 'c',
            'country' => 'x',
            'emergency_contact' => 'e',
            'emergency_phone' => '2',
            'leave_balance' => $leaveBalance,
        ]);

        $token = $user->createToken('t')->plainTextToken;

        return [$user, $token];
    }

    public function test_health_endpoint(): void
    {
        $this->getJson('/api/v1/health')
            ->assertOk()
            ->assertJsonPath('status', 'ok')
            ->assertJsonStructure(['database', 'time']);
    }

    public function test_hr_documents_lifecycle(): void
    {
        Storage::fake('public');

        [, $hrToken] = $this->createHrUserWithToken();

        $file = UploadedFile::fake()->create('report.pdf', 200, 'application/pdf');

        $res = $this->withHeader('Authorization', 'Bearer '.$hrToken)
            ->post('/api/v1/documents', [
                'file' => $file,
                'category' => 'HR',
                'name' => 'Policy',
            ]);

        $res->assertStatus(201);
        $id = $res->json('id');

        Storage::disk('public')->assertExists($res->json('storage_path'));

        $this->withHeader('Authorization', 'Bearer '.$hrToken)
            ->getJson('/api/v1/documents?category=HR')
            ->assertOk()
            ->assertJsonCount(1);

        $this->withHeader('Authorization', 'Bearer '.$hrToken)
            ->deleteJson('/api/v1/documents/'.$id)
            ->assertOk();
    }

    public function test_leave_request_approve_deducts_balance(): void
    {
        [$hr, $hrToken] = $this->createHrUserWithToken();
        [$emp, $empToken] = $this->createEmployeeUserWithToken(10);

        $payload = [
            'employee_id' => $emp->id,
            'employee_name' => 'Emp User',
            'department' => 'Ops',
            'position' => 'Staff',
            'leave_type' => 'Annual',
            'start_date' => '2026-04-01',
            'end_date' => '2026-04-03',
            'number_of_days' => 3,
            'reason' => 'Rest',
        ];

        $create = $this->withHeader('Authorization', 'Bearer '.$empToken)
            ->postJson('/api/v1/leave-requests', $payload);

        $create->assertStatus(201);
        $leaveId = $create->json('id');

        $this->actingAs($hr, 'sanctum')
            ->patchJson('/api/v1/leave-requests/'.$leaveId, ['status' => 'approved'])
            ->assertOk()
            ->assertJsonPath('status', 'approved');

        $empEmployee = Employee::forUser($emp);
        $this->assertEqualsWithDelta(7.0, (float) $empEmployee->fresh()->leave_balance, 0.001);
    }

    public function test_leave_request_decimal_days(): void
    {
        [$hr] = $this->createHrUserWithToken();
        [$emp, $empToken] = $this->createEmployeeUserWithToken(10);

        $create = $this->withHeader('Authorization', 'Bearer '.$empToken)
            ->postJson('/api/v1/leave-requests', [
                'employee_id' => $emp->id,
                'employee_name' => 'Emp User',
                'department' => 'Ops',
                'position' => 'Staff',
                'leave_type' => 'Annual',
                'start_date' => '2026-04-01',
                'end_date' => '2026-04-01',
                'number_of_days' => 2.5,
                'reason' => 'Half days',
            ]);

        $create->assertStatus(201)->assertJsonPath('number_of_days', 2.5);

        $this->actingAs($hr, 'sanctum')
            ->patchJson('/api/v1/leave-requests/'.$create->json('id'), ['status' => 'approved'])
            ->assertOk();

        $empEmployee = Employee::forUser($emp);
        $this->assertEqualsWithDelta(7.5, (float) $empEmployee->fresh()->leave_balance, 0.001);
    }

    public function test_contract_employee_create_list_and_renewal(): void
    {
        [, $hrToken] = $this->createHrUserWithToken();

        $payload = [
            'first_name' => 'Con',
            'last_name' => 'Tract',
            'email' => 'contractor@example.com',
            'phone' => '99',
            'employee_id' => 'C-001',
            'department' => 'Projects',
            'position' => 'Consultant',
            'start_date' => '2026-01-01',
            'employment_status' => 'Active',
            'employment_type' => 'Full-time',
            'home_address' => '1 Rd',
            'town' => 't',
            'city' => 'c',
            'country' => 'x',
            'emergency_contact' => 'e',
            'emergency_phone' => '88',
            'contract_number' => 'CNT-2026-001',
            'from_date' => '2026-01-01',
            'to_date' => '2026-12-31',
            'weekly_hours' => 37.5,
            'notice_period_days' => 30,
        ];

        $res = $this->withHeader('Authorization', 'Bearer '.$hrToken)
            ->postJson('/api/v1/employees/contract', $payload);

        $res->assertStatus(201)
            ->assertJsonPath('employee.employment_type', 'contract')
            ->assertJsonPath('contract.contract_number', 'CNT-2026-001');

        $empId = $res->json('employee.id');
        $this->assertNotEmpty($empId);

        $list = $this->withHeader('Authorization', 'Bearer '.$hrToken)
            ->getJson('/api/v1/employees/'.$empId.'/contracts')
            ->assertOk()
            ->assertJsonCount(1, 'contracts');

        $this->assertArrayHasKey('employee_snapshot', $list->json('contracts.0'));

        $this->withHeader('Authorization', 'Bearer '.$hrToken)
            ->postJson('/api/v1/employees/'.$empId.'/contracts', [
                'contract_number' => 'CNT-2027-001',
                'from_date' => '2027-01-01',
                'to_date' => '2027-06-30',
            ])
            ->assertStatus(201);

        $this->withHeader('Authorization', 'Bearer '.$hrToken)
            ->getJson('/api/v1/employees/'.$empId.'/contracts')
            ->assertOk()
            ->assertJsonCount(2, 'contracts');

        $this->assertSame(2, EmployeeContract::query()->where('employee_id', $empId)->count());
    }

    public function test_analytics_leave_by_employee_breakdown(): void
    {
        [$hr] = $this->createHrUserWithToken();
        [$emp] = $this->createEmployeeUserWithToken(0);

        $empRow = Employee::forUser($emp);
        $this->assertNotNull($empRow);

        LeaveRequest::query()->create([
            'employee_id' => $emp->id,
            'employee_name' => 'Emp User',
            'leave_type' => 'Annual',
            'start_date' => '2026-02-01',
            'end_date' => '2026-02-05',
            'number_of_days' => 4,
            'status' => 'Approved',
            'apply_date' => now(),
        ]);
        LeaveRequest::query()->create([
            'employee_id' => $emp->id,
            'employee_name' => 'Emp User',
            'leave_type' => 'Sick leave',
            'start_date' => '2026-03-01',
            'end_date' => '2026-03-02',
            'number_of_days' => 1.5,
            'status' => 'Approved',
            'apply_date' => now(),
        ]);
        LeaveRequest::query()->create([
            'employee_id' => $emp->id,
            'employee_name' => 'Emp User',
            'leave_type' => 'Compassionate',
            'start_date' => '2026-04-01',
            'end_date' => '2026-04-03',
            'number_of_days' => 2,
            'status' => 'Pending',
            'apply_date' => now(),
        ]);

        $json = $this->actingAs($hr, 'sanctum')
            ->getJson('/api/v1/analytics/leave-by-employee?employee_id='.$empRow->id)
            ->assertOk()
            ->json();

        $this->assertEqualsWithDelta(4.0, (float) $json['approved_days']['annual'], 0.001);
        $this->assertEqualsWithDelta(1.5, (float) $json['approved_days']['sick'], 0.001);
        $this->assertEqualsWithDelta(0.0, (float) $json['approved_days']['compassionate'], 0.001);
        $this->assertEqualsWithDelta(2.0, (float) $json['pending_days']['compassionate'], 0.001);
        $this->assertGreaterThanOrEqual(1, count($json['recent_requests']));
    }

    public function test_leave_bulk_allocation(): void
    {
        [, $hrToken] = $this->createHrUserWithToken();
        $this->createEmployeeUserWithToken(0);

        $this->withHeader('Authorization', 'Bearer '.$hrToken)
            ->postJson('/api/v1/leave-allocations/bulk', [
                'days' => 5,
                'month' => 6,
                'year' => 2026,
            ])
            ->assertOk();

        $this->assertSame(5, (int) Employee::query()->where('employee_id', 'E-100')->first()->leave_balance);
    }

    public function test_chat_messages_and_inbox(): void
    {
        [$hr, $hrToken] = $this->createHrUserWithToken();
        [$emp, $empToken] = $this->createEmployeeUserWithToken();

        $chatId = ChatId::fromUserIds($emp->id, $hr->id);

        $this->withHeader('Authorization', 'Bearer '.$empToken)
            ->postJson('/api/v1/chats/'.$chatId.'/messages', [
                'text' => 'Hello HR',
                'receiver' => $hr->id,
            ])
            ->assertStatus(201);

        $this->withHeader('Authorization', 'Bearer '.$empToken)
            ->getJson('/api/v1/chats/'.$chatId.'/messages')
            ->assertOk()
            ->assertJsonCount(1);

        $this->actingAs($hr, 'sanctum')
            ->getJson('/api/v1/chats/inbox')
            ->assertOk()
            ->assertJsonCount(1);
    }

    public function test_quiz_and_results_and_analytics(): void
    {
        [$hr] = $this->createHrUserWithToken();
        [$emp] = $this->createEmployeeUserWithToken();

        $quizRes = $this->actingAs($hr, 'sanctum')
            ->postJson('/api/v1/quizzes', [
                'title' => 'Safety',
                'description' => 'Basics',
                'time_limit' => 10,
                'questions' => [
                    [
                        'questionText' => 'Q1?',
                        'options' => ['a', 'b', 'c', 'd'],
                        'correctAnswer' => 1,
                    ],
                ],
            ]);

        $quizRes->assertStatus(201);
        $quizId = $quizRes->json('id');

        $this->actingAs($emp, 'sanctum')
            ->postJson('/api/v1/quiz-results', [
                'quiz_id' => $quizId,
                'quiz_title' => 'Safety',
                'user_id' => $emp->id,
                'user_email' => $emp->email,
                'score' => 90,
                'answers' => ['0' => 1],
            ])
            ->assertStatus(201);

        $this->actingAs($hr, 'sanctum')
            ->getJson('/api/v1/quiz-results?quiz_id='.$quizId)
            ->assertOk()
            ->assertJsonCount(1);

        $this->actingAs($hr, 'sanctum')
            ->getJson('/api/v1/analytics/summary')
            ->assertOk()
            ->assertJsonStructure([
                'employees' => ['total', 'by_department', 'by_employment_type'],
                'leave_requests' => [
                    'total',
                    'by_status',
                    'by_type',
                    'approved_days' => ['annual', 'sick', 'compassionate', 'other', 'total'],
                    'pending_days' => ['annual', 'sick', 'compassionate', 'other', 'total'],
                ],
                'documents' => ['total', 'by_category'],
            ]);
    }
}
