<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Resources\Api\V1\EmployeeContractResource;
use App\Models\Employee;
use App\Models\EmployeeContract;
use App\Models\User;
use App\Services\ContractExpiryNotifier;
use Illuminate\Http\Exceptions\HttpResponseException;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;

class EmployeeContractController extends Controller
{
    public function __construct(protected ContractExpiryNotifier $contractExpiryNotifier) {}

    public function index(Request $request, string $employeeId): JsonResponse
    {
        $this->contractExpiryNotifier->processExpiringContracts();

        $employee = Employee::query()->findOrFail($employeeId);
        $this->authorizeEmployeeAccess($request->user(), $employee);

        $contracts = EmployeeContract::query()
            ->where('employee_id', $employee->id)
            ->orderByDesc('from_date')
            ->orderByDesc('created_at')
            ->get();

        return response()->json([
            'employee_id' => $employee->id,
            'employee_code' => $employee->employee_id,
            'name' => trim($employee->first_name.' '.$employee->last_name),
            'contracts' => EmployeeContractResource::collection($contracts)->resolve(),
        ]);
    }

    public function show(Request $request, string $id): JsonResponse
    {
        $this->contractExpiryNotifier->processExpiringContracts();

        $contract = EmployeeContract::query()->with('employee')->findOrFail($id);
        $this->authorizeContractAccess($request->user(), $contract);

        return response()->json((new EmployeeContractResource($contract))->resolve());
    }

    /**
     * Add a contract / renewal for an existing employee (typically contract or fixed-term hires).
     */
    public function store(Request $request, string $employeeId): JsonResponse
    {
        $employee = Employee::query()->findOrFail($employeeId);

        if (! $this->isHr($request->user())) {
            throw new HttpResponseException(response()->json([
                'message' => 'Only HR can create contracts.',
                'code' => 'FORBIDDEN',
            ], 403));
        }

        $contract = $request->validate([
            'contract_number' => ['required', 'string', 'max:100', Rule::unique('employee_contracts', 'contract_number')],
            'from_date' => ['required', 'date'],
            'to_date' => ['required', 'date', 'after:from_date'],
            'status' => ['sometimes', 'string', 'max:32', Rule::in(['draft', 'active', 'expired', 'terminated', 'superseded'])],
            'probation_end_date' => ['nullable', 'date'],
            'notice_period_days' => ['nullable', 'integer', 'min:0', 'max:365'],
            'weekly_hours' => ['nullable', 'numeric', 'min:0', 'max:168'],
            'contract_notes' => ['nullable', 'string'],
            'signed_at' => ['nullable', 'date'],
            'renewed_from_id' => ['nullable', 'uuid', Rule::exists('employee_contracts', 'id')],
        ]);

        $employee->refresh();

        $row = DB::transaction(function () use ($employee, $contract) {
            return EmployeeContract::query()->create([
                'employee_id' => $employee->id,
                'contract_number' => $contract['contract_number'],
                'from_date' => $contract['from_date'],
                'to_date' => $contract['to_date'],
                'status' => $contract['status'] ?? 'active',
                'probation_end_date' => $contract['probation_end_date'] ?? null,
                'notice_period_days' => $contract['notice_period_days'] ?? null,
                'weekly_hours' => isset($contract['weekly_hours']) ? round((float) $contract['weekly_hours'], 2) : null,
                'contract_notes' => $contract['contract_notes'] ?? null,
                'signed_at' => ! empty($contract['signed_at']) ? $contract['signed_at'] : null,
                'renewed_from_id' => $contract['renewed_from_id'] ?? null,
                'employee_snapshot' => EmployeeContract::buildSnapshot($employee, $contract),
            ]);
        });

        return response()->json((new EmployeeContractResource($row->fresh()))->resolve(), 201);
    }

    protected function authorizeEmployeeAccess(?User $user, Employee $target): void
    {
        if (! $user) {
            $this->deny();
        }

        if ($this->isHr($user)) {
            return;
        }

        $self = Employee::forUser($user);

        if ($self && $self->isWages()) {
            return;
        }

        if ($self && $self->isHod() && $target->hod_id === $self->id) {
            return;
        }

        if ($self && ($self->id === $target->id || $target->user_id === $user->id)) {
            return;
        }

        $this->deny();
    }

    protected function authorizeContractAccess(?User $user, EmployeeContract $contract): void
    {
        $employee = $contract->employee;
        if (! $employee) {
            $this->deny();
        }

        $this->authorizeEmployeeAccess($user, $employee);
    }

    protected function isHr(User $user): bool
    {
        $e = Employee::forUser($user);

        return $e && $e->isHr();
    }

    protected function deny(): void
    {
        throw new HttpResponseException(response()->json([
            'message' => 'Forbidden',
            'code' => 'FORBIDDEN',
        ], 403));
    }
}
