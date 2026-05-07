<?php

namespace Database\Seeders;

use App\Models\Document;
use App\Models\Employee;
use App\Models\EmployeeContract;
use App\Models\LeaveAllocation;
use App\Models\LeaveRequest;
use App\Models\User;
use Illuminate\Database\Seeder;

class EmployeeRecordsSeeder extends Seeder
{
    public function run(): void
    {
        $hrUser = User::query()->where('email', UserEmployeeSeeder::HR_EMAIL)->firstOrFail();
        $alice = Employee::query()->where('email', UserEmployeeSeeder::ALICE_EMAIL)->firstOrFail();
        $bob = Employee::query()->where('email', UserEmployeeSeeder::BOB_EMAIL)->firstOrFail();

        $contractInput = [
            'contract_number' => 'CNT-SEED-2026-001',
            'from_date' => '2026-01-01',
            'to_date' => '2027-12-31',
            'probation_end_date' => '2026-04-01',
            'notice_period_days' => 30,
            'weekly_hours' => 40,
            'contract_notes' => 'Seeded active contract for API demos.',
        ];

        EmployeeContract::query()->create([
            'employee_id' => $alice->id,
            'contract_number' => $contractInput['contract_number'],
            'from_date' => $contractInput['from_date'],
            'to_date' => $contractInput['to_date'],
            'status' => 'active',
            'probation_end_date' => $contractInput['probation_end_date'],
            'notice_period_days' => $contractInput['notice_period_days'],
            'weekly_hours' => $contractInput['weekly_hours'],
            'contract_notes' => $contractInput['contract_notes'],
            'signed_at' => now()->subMonths(3),
            'employee_snapshot' => EmployeeContract::buildSnapshot($alice, $contractInput),
        ]);

        Document::query()->create([
            'name' => 'employee-handbook-2026.pdf',
            'category' => 'HR',
            'upload_date' => now()->format('Y-m-d'),
            'size' => '420 KB',
            'file_url' => 'https://example.com/storage/documents/employee-handbook-2026.pdf',
            'storage_path' => 'documents/seed/employee-handbook-2026.pdf',
            'uploaded_by' => $hrUser->id,
        ]);

        Document::query()->create([
            'name' => 'leave-policy-summary.pdf',
            'category' => 'Policies',
            'upload_date' => now()->format('Y-m-d'),
            'size' => '180 KB',
            'file_url' => 'https://example.com/storage/documents/leave-policy-summary.pdf',
            'storage_path' => 'documents/seed/leave-policy-summary.pdf',
            'uploaded_by' => $hrUser->id,
        ]);

        LeaveAllocation::query()->create([
            'composite_key' => $alice->id.'_3_2026_individual',
            'employee_id' => $alice->id,
            'days' => 5,
            'month' => 3,
            'year' => 2026,
            'reason' => 'Q1 allocation (seed)',
            'assigned_on' => now()->subMonth(),
            'type' => 'individual',
        ]);

        LeaveAllocation::query()->create([
            'composite_key' => $bob->id.'_4_2026_individual',
            'employee_id' => $bob->id,
            'days' => 2.5,
            'month' => 4,
            'year' => 2026,
            'reason' => 'April top-up (seed)',
            'assigned_on' => now(),
            'type' => 'individual',
        ]);

        LeaveRequest::query()->create([
            'employee_id' => $bob->id,
            'employee_name' => trim($bob->first_name.' '.$bob->last_name),
            'employee_email' => $bob->email,
            'department' => $bob->department,
            'position' => $bob->position,
            'leave_type' => 'Annual',
            'start_date' => now()->addWeeks(2),
            'end_date' => now()->addWeeks(2)->addDays(4),
            'number_of_days' => 5,
            'reason' => 'Family travel (seed)',
            'contact_during_leave' => $bob->phone,
            'covering_person' => 'Alice Moyo',
            'has_supporting_document' => false,
            'supporting_document_url' => null,
            'status' => 'Pending',
            'apply_date' => now()->subDay(),
        ]);

        LeaveRequest::query()->create([
            'employee_id' => $alice->id,
            'employee_name' => trim($alice->first_name.' '.$alice->last_name),
            'employee_email' => $alice->email,
            'department' => $alice->department,
            'position' => $alice->position,
            'leave_type' => 'Sick',
            'start_date' => now()->subWeeks(3),
            'end_date' => now()->subWeeks(3)->addDays(1),
            'number_of_days' => 2,
            'reason' => 'Medical appointment (seed)',
            'has_supporting_document' => true,
            'supporting_document_url' => 'https://example.com/storage/leave/med-cert-seed.pdf',
            'status' => 'Approved',
            'apply_date' => now()->subWeeks(4),
            'approved_by' => UserEmployeeSeeder::HR_EMAIL,
            'approved_at' => now()->subWeeks(3),
            'leave_balance_deducted' => 2,
            'previous_leave_balance' => 20.5,
            'new_leave_balance' => 18.5,
        ]);
    }
}
