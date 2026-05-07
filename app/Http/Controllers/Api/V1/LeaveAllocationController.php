<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Resources\Api\V1\LeaveAllocationResource;
use App\Models\Employee;
use App\Models\LeaveAllocation;
use App\Support\ApiListResponse;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;

class LeaveAllocationController extends Controller
{
    public function index(Request $request): JsonResponse
    {
        $query = LeaveAllocation::query()
            ->orderByDesc('assigned_on');

        return ApiListResponse::json($request, $query, LeaveAllocationResource::class);
    }

    public function bulk(Request $request): JsonResponse
    {
        $data = $request->validate([
            'days' => ['required', 'numeric', 'min:0.01', 'regex:/^\d+(\.\d{1,2})?$/'],
            'month' => ['required', 'integer', Rule::in(range(1, 12))],
            'year' => ['required', 'integer', 'min:2000', 'max:2100'],
        ]);
        $data['days'] = round((float) $data['days'], 2);

        DB::transaction(function () use ($data) {
            $employees = Employee::query()->get();

            foreach ($employees as $employee) {
                $this->applyAllocation(
                    employeeId: $employee->id,
                    days: (float) $data['days'],
                    month: $data['month'],
                    year: $data['year'],
                    type: 'bulk',
                    reason: null,
                    compositeKey: $employee->id.'_'.$data['month'].'_'.$data['year']
                );

                $employee->increment('leave_balance', (float) $data['days']);
                $employee->forceFill(['last_leave_update' => now()])->save();
            }
        });

        return response()->json(['message' => 'Bulk leave allocation applied.']);
    }

    public function individual(Request $request): JsonResponse
    {
        $data = $request->validate([
            'employee_id' => ['required', 'uuid', Rule::exists('employees', 'id')],
            'days' => ['required', 'numeric', 'min:0.01', 'regex:/^\d+(\.\d{1,2})?$/'],
            'month' => ['required', 'integer', Rule::in(range(1, 12))],
            'year' => ['required', 'integer', 'min:2000', 'max:2100'],
            'reason' => ['nullable', 'string'],
        ]);
        $data['days'] = round((float) $data['days'], 2);

        DB::transaction(function () use ($data) {
            $this->applyAllocation(
                employeeId: $data['employee_id'],
                days: (float) $data['days'],
                month: $data['month'],
                year: $data['year'],
                type: 'individual',
                reason: $data['reason'] ?? null,
                compositeKey: $data['employee_id'].'_'.$data['month'].'_'.$data['year'].'_individual'
            );

            $employee = Employee::query()->findOrFail($data['employee_id']);
            $employee->increment('leave_balance', (float) $data['days']);
            $employee->forceFill(['last_leave_update' => now()])->save();
        });

        return response()->json(['message' => 'Individual leave allocation applied.']);
    }

    private function applyAllocation(
        string $employeeId,
        float $days,
        int $month,
        int $year,
        string $type,
        ?string $reason,
        string $compositeKey
    ): void {
        $allocation = LeaveAllocation::query()->firstOrNew([
            'employee_id' => $employeeId,
            'month' => $month,
            'year' => $year,
            'type' => $type,
        ]);

        $allocation->days = round(($allocation->exists ? (float) $allocation->days : 0) + $days, 2);
        $allocation->composite_key = $compositeKey;
        $allocation->reason = $reason;
        $allocation->assigned_on = now();
        $allocation->save();
    }
}
