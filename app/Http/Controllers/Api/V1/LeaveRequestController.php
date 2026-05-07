<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Resources\Api\V1\LeaveRequestResource;
use App\Models\Employee;
use App\Models\LeaveRequest;
use App\Services\LeaveRequestService;
use App\Services\LeaveWorkflowNotifier;
use App\Support\ApiListResponse;
use Illuminate\Http\Exceptions\HttpResponseException;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class LeaveRequestController extends Controller
{
    public function __construct(
        protected LeaveRequestService $leaveRequestService,
        protected LeaveWorkflowNotifier $notifier
    ) {}

    public function index(Request $request): JsonResponse
    {
        $user = Auth::guard('sanctum')->user() ?? $request->user();
        $sort = $request->query('sort', 'created_at');
        $direction = strtolower((string) $request->query('direction', 'desc')) === 'asc' ? 'asc' : 'desc';
        if ($sort !== 'created_at') {
            $sort = 'created_at';
        }

        $query = LeaveRequest::query()
            ->with([
                'submittedByEmployee',
                'hodApprovedByUser.employeeLinkedByUserId',
                'hodRejectedByUser.employeeLinkedByUserId',
                'hrApprovedByUser.employeeLinkedByUserId',
                'hrRejectedByUser.employeeLinkedByUserId',
            ])
            ->orderBy($sort, $direction);

        if (! $this->isHr($user)) {
            $query->where('employee_id', $user->id);
        }

        return ApiListResponse::json($request, $query, LeaveRequestResource::class);
    }

    public function mine(Request $request): JsonResponse
    {
        $user = Auth::guard('sanctum')->user() ?? $request->user();

        $query = LeaveRequest::query()
            ->with([
                'submittedByEmployee',
                'hodApprovedByUser.employeeLinkedByUserId',
                'hodRejectedByUser.employeeLinkedByUserId',
                'hrApprovedByUser.employeeLinkedByUserId',
                'hrRejectedByUser.employeeLinkedByUserId',
            ])
            ->where('employee_id', $user->id)
            ->orderByDesc('created_at');

        return ApiListResponse::json($request, $query, LeaveRequestResource::class);
    }

    public function show(Request $request, string $id): JsonResponse
    {
        $leave = LeaveRequest::query()
            ->with([
                'submittedByEmployee',
                'hodApprovedByUser.employeeLinkedByUserId',
                'hodRejectedByUser.employeeLinkedByUserId',
                'hrApprovedByUser.employeeLinkedByUserId',
                'hrRejectedByUser.employeeLinkedByUserId',
            ])
            ->findOrFail($id);
        $this->authorizeView($request, $leave);

        return response()->json((new LeaveRequestResource($leave))->resolve());
    }

    public function store(Request $request): JsonResponse
    {
        $data = $request->validate([
            'employee_id' => ['required', 'string', 'max:64'],
            'employee_name' => ['required', 'string', 'max:255'],
            'employee_email' => ['nullable', 'email', 'max:255'],
            'department' => ['nullable', 'string', 'max:255'],
            'position' => ['nullable', 'string', 'max:255'],
            'leave_type' => ['required', 'string', 'max:100'],
            'start_date' => ['required', 'date'],
            'end_date' => ['required', 'date', 'after_or_equal:start_date'],
            'number_of_days' => ['required', 'numeric', 'min:0.01', 'regex:/^\d+(\.\d{1,2})?$/'],
            'reason' => ['nullable', 'string'],
            'contact_during_leave' => ['nullable', 'string', 'max:255'],
            'covering_person' => ['nullable', 'string', 'max:255'],
            'has_supporting_document' => ['sometimes', 'boolean'],
            'supporting_document_url' => ['nullable', 'string', 'max:2048'],
            'apply_date' => ['nullable', 'date'],
        ]);

        $authId = (Auth::guard('sanctum')->user() ?? $request->user())->id;

        if ($data['employee_id'] !== $authId) {
            return response()->json([
                'message' => 'employee_id must match the authenticated user.',
                'code' => 'FORBIDDEN',
            ], 403);
        }

        $employee = Employee::forUser(Auth::guard('sanctum')->user() ?? $request->user());

        // Prefer the canonical employee profile values when available.
        if ($employee) {
            $data['employee_email'] = $data['employee_email'] ?? $employee->email;
            $data['department'] = $data['department'] ?? $employee->department;
            $data['position'] = $data['position'] ?? $employee->position;
        }

        $data['status'] = LeaveRequestService::STATUS_PENDING_HOD;
        $data['apply_date'] = $data['apply_date'] ?? now();
        $data['submitted_by'] = $employee?->id;

        $leave = LeaveRequest::query()->create($data);

        // Notify HOD for first-level approval. If no HOD account exists, escalate to HR.
        $notifiedHod = $this->notifier->notifyHodNewRequest($leave);
        if (! $notifiedHod) {
            $leave->forceFill(['status' => LeaveRequestService::STATUS_PENDING_HR])->save();
            $leave = $leave->fresh();
            $this->notifier->notifyHrPending($leave);
        }

        $leave = $leave->fresh([
            'submittedByEmployee',
            'hodApprovedByUser.employeeLinkedByUserId',
            'hodRejectedByUser.employeeLinkedByUserId',
            'hrApprovedByUser.employeeLinkedByUserId',
            'hrRejectedByUser.employeeLinkedByUserId',
        ]);

        return response()->json((new LeaveRequestResource($leave))->resolve(), 201);
    }

    public function update(Request $request, string $id): JsonResponse
    {
        $user = Auth::guard('sanctum')->user() ?? $request->user();

        if (! $this->isHr($user)) {
            return response()->json([
                'message' => 'Only HR can update leave requests.',
                'code' => 'FORBIDDEN',
            ], 403);
        }

        $leave = LeaveRequest::query()->findOrFail($id);

        $validated = $request->validate([
            'status' => ['required', 'string', 'in:approved,rejected_by_hr,pending_hr'],
            'rejection_reason' => ['nullable', 'string'],
        ]);

        if ($validated['status'] === LeaveRequestService::STATUS_REJECTED_BY_HR && empty($validated['rejection_reason'])) {
            return response()->json([
                'message' => 'rejection_reason is required when rejecting.',
                'errors' => ['rejection_reason' => ['Required for rejected status.']],
                'code' => 'VALIDATION_ERROR',
            ], 422);
        }

        $leave = $this->leaveRequestService->applyHrDecision(
            $leave,
            $user,
            $validated['status'],
            $validated['rejection_reason'] ?? null
        );

        if ($leave->status === LeaveRequestService::STATUS_APPROVED) {
            $this->notifier->notifyWagesApproved($leave);
        } elseif ($leave->status === LeaveRequestService::STATUS_REJECTED_BY_HR) {
            $this->notifier->notifyEmployeeRejected($leave, 'HR');
        }

        $leave = $leave->fresh([
            'submittedByEmployee',
            'hodApprovedByUser.employeeLinkedByUserId',
            'hodRejectedByUser.employeeLinkedByUserId',
            'hrApprovedByUser.employeeLinkedByUserId',
            'hrRejectedByUser.employeeLinkedByUserId',
        ]);

        return response()->json((new LeaveRequestResource($leave))->resolve());
    }

    public function hodInbox(Request $request): JsonResponse
    {
        $user = Auth::guard('sanctum')->user() ?? $request->user();
        $employee = $user ? Employee::forUser($user) : null;

        if (! $employee || ! $employee->isHod()) {
            return response()->json(['message' => 'Forbidden', 'code' => 'FORBIDDEN'], 403);
        }

        $reportIds = Employee::query()
            ->where('hod_id', $employee->id)
            ->pluck('user_id')
            ->filter()
            ->values()
            ->all();

        $query = LeaveRequest::query()
            ->with([
                'submittedByEmployee',
                'hodApprovedByUser.employeeLinkedByUserId',
                'hodRejectedByUser.employeeLinkedByUserId',
                'hrApprovedByUser.employeeLinkedByUserId',
                'hrRejectedByUser.employeeLinkedByUserId',
            ])
            ->where('status', LeaveRequestService::STATUS_PENDING_HOD)
            ->whereIn('employee_id', $reportIds)
            ->orderByDesc('created_at');

        return ApiListResponse::json($request, $query, LeaveRequestResource::class);
    }

    public function hrInbox(Request $request): JsonResponse
    {
        $query = LeaveRequest::query()
            ->with([
                'submittedByEmployee',
                'hodApprovedByUser.employeeLinkedByUserId',
                'hodRejectedByUser.employeeLinkedByUserId',
                'hrApprovedByUser.employeeLinkedByUserId',
                'hrRejectedByUser.employeeLinkedByUserId',
            ])
            ->where('status', LeaveRequestService::STATUS_PENDING_HR)
            ->orderByDesc('created_at');

        return ApiListResponse::json($request, $query, LeaveRequestResource::class);
    }

    public function wagesIndex(Request $request): JsonResponse
    {
        $query = LeaveRequest::query()
            ->with([
                'submittedByEmployee',
                'hodApprovedByUser.employeeLinkedByUserId',
                'hodRejectedByUser.employeeLinkedByUserId',
                'hrApprovedByUser.employeeLinkedByUserId',
                'hrRejectedByUser.employeeLinkedByUserId',
            ])
            ->where('status', LeaveRequestService::STATUS_APPROVED)
            ->orderByDesc('created_at');

        return ApiListResponse::json($request, $query, LeaveRequestResource::class);
    }

    public function hodApprove(Request $request, string $id): JsonResponse
    {
        $user = Auth::guard('sanctum')->user() ?? $request->user();
        $leave = LeaveRequest::query()->findOrFail($id);
        $this->authorizeHodAction($user, $leave);

        $leave = $this->leaveRequestService->applyHodDecision($leave, $user, 'approve');
        if ($leave->status === LeaveRequestService::STATUS_PENDING_HR) {
            $this->notifier->notifyHrPending($leave);
        }

        $leave = $leave->fresh([
            'submittedByEmployee',
            'hodApprovedByUser.employeeLinkedByUserId',
            'hodRejectedByUser.employeeLinkedByUserId',
            'hrApprovedByUser.employeeLinkedByUserId',
            'hrRejectedByUser.employeeLinkedByUserId',
        ]);

        return response()->json((new LeaveRequestResource($leave))->resolve());
    }

    public function hodReject(Request $request, string $id): JsonResponse
    {
        $user = Auth::guard('sanctum')->user() ?? $request->user();
        $leave = LeaveRequest::query()->findOrFail($id);
        $this->authorizeHodAction($user, $leave);

        $validated = $request->validate([
            'rejection_reason' => ['required', 'string'],
        ]);

        $leave = $this->leaveRequestService->applyHodDecision($leave, $user, 'reject', $validated['rejection_reason']);
        if ($leave->status === LeaveRequestService::STATUS_REJECTED_BY_HOD) {
            $this->notifier->notifyEmployeeRejected($leave, 'HOD');
        }

        $leave = $leave->fresh([
            'submittedByEmployee',
            'hodApprovedByUser.employeeLinkedByUserId',
            'hodRejectedByUser.employeeLinkedByUserId',
            'hrApprovedByUser.employeeLinkedByUserId',
            'hrRejectedByUser.employeeLinkedByUserId',
        ]);

        return response()->json((new LeaveRequestResource($leave))->resolve());
    }

    public function hrApprove(Request $request, string $id): JsonResponse
    {
        $user = Auth::guard('sanctum')->user() ?? $request->user();

        if (! $this->isHr($user)) {
            return response()->json(['message' => 'Forbidden', 'code' => 'FORBIDDEN'], 403);
        }

        $leave = LeaveRequest::query()->findOrFail($id);
        $leave = $this->leaveRequestService->applyHrDecision($leave, $user, LeaveRequestService::STATUS_APPROVED);
        if ($leave->status === LeaveRequestService::STATUS_APPROVED) {
            $this->notifier->notifyWagesApproved($leave);
        }

        $leave = $leave->fresh([
            'submittedByEmployee',
            'hodApprovedByUser.employeeLinkedByUserId',
            'hodRejectedByUser.employeeLinkedByUserId',
            'hrApprovedByUser.employeeLinkedByUserId',
            'hrRejectedByUser.employeeLinkedByUserId',
        ]);

        return response()->json((new LeaveRequestResource($leave))->resolve());
    }

    public function hrReject(Request $request, string $id): JsonResponse
    {
        $user = Auth::guard('sanctum')->user() ?? $request->user();

        if (! $this->isHr($user)) {
            return response()->json(['message' => 'Forbidden', 'code' => 'FORBIDDEN'], 403);
        }

        $validated = $request->validate([
            'rejection_reason' => ['required', 'string'],
        ]);

        $leave = LeaveRequest::query()->findOrFail($id);
        $leave = $this->leaveRequestService->applyHrDecision($leave, $user, LeaveRequestService::STATUS_REJECTED_BY_HR, $validated['rejection_reason']);
        if ($leave->status === LeaveRequestService::STATUS_REJECTED_BY_HR) {
            $this->notifier->notifyEmployeeRejected($leave, 'HR');
        }

        $leave = $leave->fresh([
            'submittedByEmployee',
            'hodApprovedByUser.employeeLinkedByUserId',
            'hodRejectedByUser.employeeLinkedByUserId',
            'hrApprovedByUser.employeeLinkedByUserId',
            'hrRejectedByUser.employeeLinkedByUserId',
        ]);

        return response()->json((new LeaveRequestResource($leave))->resolve());
    }

    protected function authorizeView(Request $request, LeaveRequest $leave): void
    {
        $user = Auth::guard('sanctum')->user() ?? $request->user();

        if ($this->isHr($user)) {
            return;
        }

        if ($this->isWages($user)) {
            if ($leave->status === LeaveRequestService::STATUS_APPROVED) {
                return;
            }
        }

        if ($leave->employee_id === $user->id) {
            return;
        }

        throw new HttpResponseException(response()->json([
            'message' => 'Forbidden',
            'code' => 'FORBIDDEN',
        ], 403));
    }

    protected function isHr(\App\Models\User $user): bool
    {
        $e = Employee::forUser($user);

        return $e && $e->isHr();
    }

    protected function isWages(\App\Models\User $user): bool
    {
        $e = Employee::forUser($user);

        return $e && $e->isWages();
    }

    protected function authorizeHodAction(\App\Models\User $user, LeaveRequest $leave): void
    {
        $employee = Employee::forUser($user);

        if (! $employee || ! $employee->isHod()) {
            throw new HttpResponseException(response()->json([
                'message' => 'Forbidden',
                'code' => 'FORBIDDEN',
            ], 403));
        }

        $leaveEmployee = $this->leaveRequestService->resolveEmployee($leave);
        if (! $leaveEmployee || $leaveEmployee->hod_id !== $employee->id) {
            throw new HttpResponseException(response()->json([
                'message' => 'Forbidden',
                'code' => 'FORBIDDEN',
            ], 403));
        }
    }
}
