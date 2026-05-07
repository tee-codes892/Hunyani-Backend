<?php

namespace Tests\Feature\Api\V1;

use App\Models\Employee;
use App\Models\Event;
use App\Models\Holiday;
use App\Models\Notice;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class ApiPhase1Test extends TestCase
{
    use RefreshDatabase;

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
        ]);

        $token = $user->createToken('test')->plainTextToken;

        return [$user, $token];
    }

    public function test_hr_register_returns_token_and_hr_employee(): void
    {
        $payload = [
            'email' => 'newhr@example.com',
            'password' => 'password',
            'password_confirmation' => 'password',
            'first_name' => 'Jane',
            'last_name' => 'Doe',
            'phone' => '+263000',
            'department' => 'HR',
            'position' => 'HR Manager',
            'employee_id' => 'INTERNAL-001',
            'date_of_birth' => '1990-01-15',
            'gender' => 'female',
            'address' => '123 Street',
            'emergency_contact' => 'Name',
            'emergency_phone' => '+263001',
        ];

        $response = $this->postJson('/api/v1/auth/register', $payload);

        $response->assertStatus(201)
            ->assertJsonPath('user.email', 'newhr@example.com')
            ->assertJsonPath('user.uid', $response->json('user.id'))
            ->assertJsonPath('employee.role', 'hr')
            ->assertJsonPath('employee.id', $response->json('user.id'));

        $this->assertDatabaseHas('users', ['email' => 'newhr@example.com']);
        $this->assertDatabaseHas('employees', [
            'email' => 'newhr@example.com',
            'role' => 'hr',
        ]);
    }

    public function test_login_success_and_invalid_credentials(): void
    {
        $user = User::factory()->create([
            'email' => 'u@example.com',
            'password' => Hash::make('okpass'),
        ]);
        Employee::factory()->forUser($user)->create([
            'first_name' => 'U',
            'last_name' => 'Ser',
            'phone' => '1',
            'employee_id' => 'E-1',
            'department' => 'D',
            'position' => 'P',
            'start_date' => now(),
            'employment_status' => 'Active',
            'employment_type' => 'Full-time',
            'home_address' => 'a',
            'town' => 't',
            'city' => 'c',
            'country' => 'x',
            'emergency_contact' => 'e',
            'emergency_phone' => '2',
        ]);

        $this->postJson('/api/v1/auth/login', [
            'email' => 'U@EXAMPLE.COM',
            'password' => 'wrong',
        ])->assertStatus(401)->assertJsonPath('code', 'INVALID_CREDENTIALS');

        $ok = $this->postJson('/api/v1/auth/login', [
            'email' => 'u@example.com',
            'password' => 'okpass',
        ]);

        $ok->assertOk()->assertJsonStructure(['token', 'token_type', 'user', 'employee']);
    }

    public function test_sign_in_methods(): void
    {
        User::factory()->create(['email' => 'exists@example.com']);

        $this->getJson('/api/v1/auth/sign-in-methods?email=exists@example.com')
            ->assertOk()
            ->assertJsonPath('has_password_provider', true);

        $this->getJson('/api/v1/auth/sign-in-methods?email=nope@example.com')
            ->assertOk()
            ->assertJsonPath('has_password_provider', false);
    }

    public function test_auth_user_endpoint(): void
    {
        [$user, $token] = $this->createHrUserWithToken();

        $this->withHeader('Authorization', 'Bearer '.$token)
            ->getJson('/api/v1/auth/user')
            ->assertOk()
            ->assertJsonPath('user.id', $user->id)
            ->assertJsonPath('employee.role', 'hr');
    }

    public function test_hr_employee_crud_and_non_hr_denied_list(): void
    {
        [$hr, $hrToken] = $this->createHrUserWithToken();

        $resolved = Employee::forUser($hr);
        $this->assertNotNull($resolved);
        $this->assertTrue($resolved->isHr(), 'Seeded HR employee must have role hr for middleware');

        $createPayload = [
            'first_name' => 'New',
            'last_name' => 'Hire',
            'email' => 'hire@example.com',
            'phone' => '3',
            'employee_id' => 'H-NEW-1',
            'department' => 'Ops',
            'position' => 'Dev',
            'start_date' => '2026-01-01',
            'employment_status' => 'Active',
            'employment_type' => 'Full-time',
            'home_address' => 'addr',
            'town' => 't',
            'city' => 'c',
            'country' => 'x',
            'emergency_contact' => 'ec',
            'emergency_phone' => '4',
        ];

        $create = $this->withHeader('Authorization', 'Bearer '.$hrToken)
            ->postJson('/api/v1/employees', $createPayload);

        $create->assertStatus(201)->assertJsonPath('email', 'hire@example.com');

        $id = $create->json('id');

        $this->withHeader('Authorization', 'Bearer '.$hrToken)
            ->getJson('/api/v1/employees/'.$id)
            ->assertOk();

        $this->withHeader('Authorization', 'Bearer '.$hrToken)
            ->patchJson('/api/v1/employees/'.$id, ['position' => 'Senior Dev'])
            ->assertOk()
            ->assertJsonPath('position', 'Senior Dev');

        $this->withHeader('Authorization', 'Bearer '.$hrToken)
            ->deleteJson('/api/v1/employees/'.$id)
            ->assertOk();

        $empUser = User::factory()->create([
            'email' => 'emp@example.com',
            'password' => Hash::make('secret123'),
        ]);
        Employee::factory()->forUser($empUser)->create([
            'first_name' => 'Emp',
            'last_name' => 'Loyee',
            'phone' => '9',
            'employee_id' => 'E-99',
            'department' => 'Ops',
            'position' => 'Clerk',
            'start_date' => now(),
            'employment_status' => 'Active',
            'employment_type' => 'Full-time',
            'home_address' => 'a',
            'town' => 't',
            'city' => 'c',
            'country' => 'x',
            'emergency_contact' => 'e',
            'emergency_phone' => '2',
        ]);
        $this->actingAs($empUser, 'sanctum')
            ->getJson('/api/v1/employees')
            ->assertStatus(403);
    }

    public function test_notices_public_and_for_me(): void
    {
        Notice::query()->create([
            'title' => 'All',
            'content' => 'Hello',
            'date' => now()->toDateString(),
            'author' => 'A',
            'author_id' => 'anonymous',
            'audience' => ['type' => 'all', 'targets' => []],
        ]);

        Notice::query()->create([
            'title' => 'Dept',
            'content' => 'HR only',
            'author' => 'A',
            'author_id' => 'x',
            'audience' => ['type' => 'department', 'targets' => ['HR']],
        ]);

        $this->getJson('/api/v1/notices/public?limit=5')
            ->assertOk()
            ->assertJsonCount(1);

        [$user, $token] = $this->createHrUserWithToken();

        $this->withHeader('Authorization', 'Bearer '.$token)
            ->getJson('/api/v1/notices/for-me')
            ->assertOk();

        $json = $this->withHeader('Authorization', 'Bearer '.$token)
            ->getJson('/api/v1/notices/for-me')
            ->json();

        $titles = collect($json)->pluck('title')->all();
        $this->assertContains('All', $titles);
        $this->assertContains('Dept', $titles);
    }

    public function test_events_upcoming_filter_public(): void
    {
        $today = now()->format('Y-m-d');
        $future = now()->addDays(10)->format('Y-m-d');
        $past = now()->subDays(10)->format('Y-m-d');

        Event::query()->create([
            'title' => 'Past',
            'date' => $past,
            'created_by' => null,
        ]);
        Event::query()->create([
            'title' => 'Future',
            'date' => $future,
            'created_by' => null,
        ]);

        $res = $this->getJson('/api/v1/events?filter=upcoming')
            ->assertOk()
            ->json();

        $this->assertCount(1, $res);
        $this->assertSame('Future', $res[0]['title']);
    }

    public function test_holiday_hr_crud(): void
    {
        [, $token] = $this->createHrUserWithToken();

        $c = $this->withHeader('Authorization', 'Bearer '.$token)
            ->postJson('/api/v1/holidays', [
                'name' => 'Independence',
                'date' => '2026-04-18',
                'description' => 'National holiday',
            ]);

        $c->assertStatus(201);
        $id = $c->json('id');

        $this->withHeader('Authorization', 'Bearer '.$token)
            ->getJson('/api/v1/holidays')
            ->assertOk()
            ->assertJsonCount(1);

        $this->withHeader('Authorization', 'Bearer '.$token)
            ->patchJson('/api/v1/holidays/'.$id, ['description' => 'Updated'])
            ->assertOk()
            ->assertJsonPath('description', 'Updated');

        $this->withHeader('Authorization', 'Bearer '.$token)
            ->deleteJson('/api/v1/holidays/'.$id)
            ->assertOk();

        $this->assertSame(0, Holiday::query()->count());
    }

    public function test_change_password_updates_employee_flags(): void
    {
        [$user, $token] = $this->createHrUserWithToken();

        $emp = Employee::forUser($user);
        $emp->forceFill(['has_changed_password' => false])->save();

        $this->withHeader('Authorization', 'Bearer '.$token)
            ->postJson('/api/v1/auth/change-password', [
                'current_password' => 'secret123',
                'new_password' => 'newsecret456',
                'new_password_confirmation' => 'newsecret456',
            ])
            ->assertOk();

        $this->assertTrue($emp->fresh()->has_changed_password);
    }
}
