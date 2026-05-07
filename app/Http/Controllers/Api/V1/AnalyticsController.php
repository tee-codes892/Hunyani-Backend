<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Resources\Api\V1\LeaveRequestResource;
use App\Models\Document;
use App\Models\Employee;
use App\Models\LeaveRequest;
use App\Support\LeaveTypeCategory;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class AnalyticsController extends Controller
{
    public function summary(): JsonResponse
    {
        $byDepartment = Employee::query()
            ->selectRaw('department, COUNT(*) as c')
            ->groupBy('department')
            ->pluck('c', 'department')
            ->all();

        $byEmploymentType = Employee::query()
            ->selectRaw('employment_type, COUNT(*) as c')
            ->whereNotNull('employment_type')
            ->groupBy('employment_type')
            ->pluck('c', 'employment_type')
            ->all();

        $byStatus = LeaveRequest::query()
            ->selectRaw('status, COUNT(*) as c')
            ->groupBy('status')
            ->pluck('c', 'status')
            ->all();

        $byLeaveType = LeaveRequest::query()
            ->selectRaw('leave_type, COUNT(*) as c')
            ->groupBy('leave_type')
            ->pluck('c', 'leave_type')
            ->all();

        $byCategory = Document::query()
            ->selectRaw('category, COUNT(*) as c')
            ->groupBy('category')
            ->pluck('c', 'category')
            ->all();

        $approvedRows = LeaveRequest::query()
            ->where('status', 'Approved')
            ->get(['leave_type', 'number_of_days']);

        $approvedDays = LeaveTypeCategory::sumDaysByBucket($approvedRows);

        $pendingDaysByBucket = LeaveTypeCategory::sumDaysByBucket(
            LeaveRequest::query()
                ->where('status', 'Pending')
                ->get(['leave_type', 'number_of_days'])
        );

        return response()->json([
            'employees' => [
                'total' => Employee::query()->count(),
                'by_department' => empty($byDepartment) ? new \stdClass : (object) $byDepartment,
                'by_employment_type' => empty($byEmploymentType) ? new \stdClass : (object) $byEmploymentType,
            ],
            'leave_requests' => [
                'total' => LeaveRequest::query()->count(),
                'by_status' => empty($byStatus) ? new \stdClass : (object) $byStatus,
                'by_type' => empty($byLeaveType) ? new \stdClass : (object) $byLeaveType,
                'approved_days' => [
                    'annual' => $approvedDays[LeaveTypeCategory::ANNUAL],
                    'sick' => $approvedDays[LeaveTypeCategory::SICK],
                    'compassionate' => $approvedDays[LeaveTypeCategory::COMPASSIONATE],
                    'other' => $approvedDays[LeaveTypeCategory::OTHER],
                    'total' => round(array_sum($approvedDays), 2),
                ],
                'pending_days' => [
                    'annual' => $pendingDaysByBucket[LeaveTypeCategory::ANNUAL],
                    'sick' => $pendingDaysByBucket[LeaveTypeCategory::SICK],
                    'compassionate' => $pendingDaysByBucket[LeaveTypeCategory::COMPASSIONATE],
                    'other' => $pendingDaysByBucket[LeaveTypeCategory::OTHER],
                    'total' => round(array_sum($pendingDaysByBucket), 2),
                ],
            ],
            'documents' => [
                'total' => Document::query()->count(),
                'by_category' => empty($byCategory) ? new \stdClass : (object) $byCategory,
            ],
        ]);
    }

    /**
     * Drill-down: leave usage for one employee (matches leave_requests.employee_id = employee UUID).
     */
    public function leaveByEmployee(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'employee_id' => ['required', 'uuid', Rule::exists('employees', 'id')],
        ]);

        $employee = Employee::query()->findOrFail($validated['employee_id']);

        $baseQuery = LeaveRequest::query()->where('employee_id', $employee->id);

        $approvedRows = (clone $baseQuery)->where('status', 'Approved')->get(['leave_type', 'number_of_days']);
        $approvedDays = LeaveTypeCategory::sumDaysByBucket($approvedRows);

        $rejectedRows = (clone $baseQuery)->where('status', 'Rejected')->get(['leave_type', 'number_of_days']);
        $rejectedDays = LeaveTypeCategory::sumDaysByBucket($rejectedRows);

        $pendingRows = (clone $baseQuery)->where('status', 'Pending')->get(['leave_type', 'number_of_days']);
        $pendingDays = LeaveTypeCategory::sumDaysByBucket($pendingRows);

        $byStatusCounts = (clone $baseQuery)
            ->selectRaw('status, COUNT(*) as c, COALESCE(SUM(number_of_days), 0) as days')
            ->groupBy('status')
            ->get()
            ->mapWithKeys(fn ($r) => [$r->status => [
                'count' => (int) $r->c,
                'total_days' => round((float) $r->days, 2),
            ]])
            ->all();

        $requests = (clone $baseQuery)
            ->orderByDesc('created_at')
            ->limit(50)
            ->get();

        return response()->json([
            'employee' => [
                'id' => $employee->id,
                'employee_code' => $employee->employee_id,
                'name' => trim($employee->first_name.' '.$employee->last_name),
                'email' => $employee->email,
                'department' => $employee->department,
                'position' => $employee->position,
                'employment_type' => $employee->employment_type,
                'leave_balance' => round((float) $employee->leave_balance, 2),
            ],
            'approved_days' => [
                'annual' => $approvedDays[LeaveTypeCategory::ANNUAL],
                'sick' => $approvedDays[LeaveTypeCategory::SICK],
                'compassionate' => $approvedDays[LeaveTypeCategory::COMPASSIONATE],
                'other' => $approvedDays[LeaveTypeCategory::OTHER],
                'total' => round(array_sum($approvedDays), 2),
            ],
            'rejected_days' => [
                'annual' => $rejectedDays[LeaveTypeCategory::ANNUAL],
                'sick' => $rejectedDays[LeaveTypeCategory::SICK],
                'compassionate' => $rejectedDays[LeaveTypeCategory::COMPASSIONATE],
                'other' => $rejectedDays[LeaveTypeCategory::OTHER],
                'total' => round(array_sum($rejectedDays), 2),
            ],
            'pending_days' => [
                'annual' => $pendingDays[LeaveTypeCategory::ANNUAL],
                'sick' => $pendingDays[LeaveTypeCategory::SICK],
                'compassionate' => $pendingDays[LeaveTypeCategory::COMPASSIONATE],
                'other' => $pendingDays[LeaveTypeCategory::OTHER],
                'total' => round(array_sum($pendingDays), 2),
            ],
            'by_status' => empty($byStatusCounts) ? new \stdClass : (object) $byStatusCounts,
            'recent_requests' => LeaveRequestResource::collection($requests)->resolve(),
        ]);
    }
}
