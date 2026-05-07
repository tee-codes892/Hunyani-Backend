<?php

namespace Database\Seeders;

use App\Models\Employee;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class UserEmployeeSeeder extends Seeder
{
    public const HR_EMAIL = 'hwichoishe@gmail.com';

    public const ALICE_EMAIL = 'alice@hunyani.api';

    public const BOB_EMAIL = 'bob@hunyani.api';

    /** Default password for all seeded accounts (change in production). */
    public const DEMO_PASSWORD = 'password';

    public function run(): void
    {
        $password = Hash::make(self::DEMO_PASSWORD);

        $hrUser = User::query()->updateOrCreate(
            ['email' => self::HR_EMAIL],
            ['name' => 'Isheanesu Hwicho', 'password' => $password]
        );

        Employee::query()->updateOrCreate(
            ['employee_id' => 'HR-SEED-001'],
            [
                'user_id' => $hrUser->id,
                'first_name' => 'Isheanesu',
                'last_name' => 'Hwicho',
                'email' => self::HR_EMAIL,
                'phone' => '+263770000001',
                'department' => 'HR',
                'position' => 'HR Manager',
                'start_date' => now()->subYears(2),
                'employment_status' => 'Active',
                'employment_type' => 'Full-time',
                'home_address' => '100 HR Street',
                'town' => 'Harare',
                'city' => 'Harare',
                'country' => 'Zimbabwe',
                'emergency_contact' => 'Emergency One',
                'emergency_phone' => '+263770000002',
                'has_account' => true,
                'account_exists' => true,
                'account_created_at' => now(),
                'has_changed_password' => true,
                'needs_password_reset' => false,
                'password_set' => true,
                'password_set_at' => now(),
                'password_changed_at' => now(),
                'role' => 'hr',
                'leave_balance' => 0,
                'first_login' => false,
            ]
        );

        $aliceUser = User::query()->updateOrCreate(
            ['email' => self::ALICE_EMAIL],
            ['name' => 'Alice Moyo', 'password' => $password]
        );

        $aliceEmployee = Employee::query()->updateOrCreate(
            ['employee_id' => 'EMP-SEED-001'],
            [
                'user_id' => $aliceUser->id,
                'first_name' => 'Alice',
                'last_name' => 'Moyo',
                'email' => self::ALICE_EMAIL,
                'phone' => '+263770000010',
                'department' => 'Engineering',
                'position' => 'Developer',
                'start_date' => now()->subYear(),
                'employment_status' => 'Active',
                'employment_type' => 'Full-time',
                'home_address' => '12 Dev Road',
                'town' => 'Harare',
                'city' => 'Harare',
                'country' => 'Zimbabwe',
                'emergency_contact' => 'Emergency Alice',
                'emergency_phone' => '+263770000011',
                'has_account' => true,
                'account_exists' => true,
                'account_created_at' => now(),
                'has_changed_password' => true,
                'needs_password_reset' => false,
                'password_set' => true,
                'password_set_at' => now(),
                'password_changed_at' => now(),
                'role' => 'hod',
                'leave_balance' => 18.5,
                'first_login' => false,
            ]
        );

        $bobUser = User::query()->updateOrCreate(
            ['email' => self::BOB_EMAIL],
            ['name' => 'Bob Nkomo', 'password' => $password]
        );

        Employee::query()->updateOrCreate(
            ['employee_id' => 'EMP-SEED-002'],
            [
                'user_id' => $bobUser->id,
                'first_name' => 'Bob',
                'last_name' => 'Nkomo',
                'email' => self::BOB_EMAIL,
                'phone' => '+263770000020',
                'department' => 'Sales',
                'position' => 'Account Executive',
                'start_date' => now()->subMonths(8),
                'employment_status' => 'Active',
                'employment_type' => 'Full-time',
                'home_address' => '45 Sales Ave',
                'town' => 'Bulawayo',
                'city' => 'Bulawayo',
                'country' => 'Zimbabwe',
                'emergency_contact' => 'Emergency Bob',
                'emergency_phone' => '+263770000021',
                'has_account' => true,
                'account_exists' => true,
                'account_created_at' => now(),
                'has_changed_password' => true,
                'needs_password_reset' => false,
                'password_set' => true,
                'password_set_at' => now(),
                'password_changed_at' => now(),
                'role' => 'employee',
                'hod_id' => $aliceEmployee->id,
                'reporting_manager' => trim($aliceEmployee->first_name.' '.$aliceEmployee->last_name),
                'leave_balance' => 12,
                'first_login' => false,
            ]
        );
    }
}
