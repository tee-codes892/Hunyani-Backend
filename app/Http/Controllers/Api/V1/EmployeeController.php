<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Resources\Api\V1\EmployeeResource;
use App\Mail\WelcomeEmployeeMail;
use App\Models\Employee;
use App\Models\EmployeeContract;
use App\Models\LeaveRequest;
use App\Models\User;
use App\Support\ApiListResponse;
use Illuminate\Http\Exceptions\HttpResponseException;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Mail;
use Illuminate\Validation\Rule;

class EmployeeController extends Controller
{
    private const DEFAULT_FIRST_LOGIN_PASSWORD = 'password';
    private const EMPLOYEE_TYPES = ['contract', 'permanent', 'other'];

    public function index(Request $request): JsonResponse
    {
        $sort = $request->query('sort', 'created_at');
        $direction = strtolower((string) $request->query('direction', 'desc')) === 'asc' ? 'asc' : 'desc';
        if (! in_array($sort, ['created_at', 'updated_at', 'last_name'], true)) {
            $sort = 'created_at';
        }

        $query = Employee::query()->with('hod')->orderBy($sort, $direction);

        return ApiListResponse::json($request, $query, EmployeeResource::class);
    }

    public function store(Request $request): JsonResponse
    {
        $data = $this->validatedEmployeePayload($request, null);
        $data['email'] = strtolower(trim($data['email']));
        $data['role'] = $this->normalizeEmployeeRole($data['role'] ?? null);
        $this->applyHodAssignment($data);
        $data['leave_balance'] = $data['leave_balance'] ?? 0;
        $data['type'] = $this->normalizeEmployeeType($data['type'] ?? null, $data['employment_type'] ?? null);
        $contractInput = $this->extractContractInput($request, $data['type'], true);

        $this->mergeLegacyEducation($request, $data);

        $employee = null;
        DB::transaction(function () use (&$employee, $data, $contractInput): void {
            $user = $this->findOrCreateEmployeeUser($data['email'], $data['first_name'], $data['last_name']);

            $employee = Employee::query()->create(array_merge($data, [
                'user_id' => $user->id,
                'has_account' => true,
                'account_exists' => true,
                'account_created_at' => now(),
                'first_login' => true,
                'has_changed_password' => false,
                'needs_password_reset' => false,
                'password_set' => false,
                'password_set_at' => null,
                'password_changed_at' => null,
            ]));

            if ($data['type'] === 'contract' && $contractInput) {
                $this->createContractRecord($employee, $contractInput);
            }
        });

        if ($employee->email) {
            Mail::to($employee->email)->send(new WelcomeEmployeeMail($employee));
        }

        return response()->json((new EmployeeResource($employee->fresh('hod')))->resolve(), 201);
    }

    /**
     * Create a contract employee (same payload as permanent) plus initial contract terms.
     */
    public function storeContract(Request $request): JsonResponse
    {
        $request->merge([
            'type' => 'contract',
            // Keep endpoint usable if caller doesn't explicitly provide role.
            'role' => $request->input('role', 'employee'),
        ]);
        $data = $this->validatedEmployeePayload($request, null);
        $data['email'] = strtolower(trim($data['email']));
        $data['role'] = $this->normalizeEmployeeRole($data['role'] ?? null);
        $this->applyHodAssignment($data);
        $data['employment_type'] = 'contract';
        $data['leave_balance'] = isset($data['leave_balance']) ? round((float) $data['leave_balance'], 2) : 0;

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
        ]);

        $this->mergeLegacyEducation($request, $data);

        $employee = null;
        $contractRow = null;

        DB::transaction(function () use (&$employee, &$contractRow, $data, $contract) {
            $user = $this->findOrCreateEmployeeUser($data['email'], $data['first_name'], $data['last_name']);

            $employee = Employee::query()->create(array_merge($data, [
                'user_id' => $user->id,
                'has_account' => true,
                'account_exists' => true,
                'account_created_at' => now(),
                'first_login' => true,
                'has_changed_password' => false,
                'needs_password_reset' => false,
                'password_set' => false,
                'password_set_at' => null,
                'password_changed_at' => null,
            ]));
            $employee->refresh();

            $contractRow = EmployeeContract::query()->create([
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
                'employee_snapshot' => EmployeeContract::buildSnapshot($employee, $contract),
            ]);
        });

        if ($employee->email) {
            Mail::to($employee->email)->send(new WelcomeEmployeeMail($employee));
        }

        return response()->json([
            'employee' => (new EmployeeResource($employee->fresh('hod')))->resolve(),
            'contract' => [
                'id' => $contractRow->id,
                'contract_number' => $contractRow->contract_number,
                'from_date' => $contractRow->from_date->format('Y-m-d'),
                'to_date' => $contractRow->to_date->format('Y-m-d'),
                'status' => $contractRow->status,
                'employee_snapshot' => $contractRow->employee_snapshot,
            ],
        ], 201);
    }

    public function show(Request $request, string $id): JsonResponse
    {
        $employee = Employee::query()->with('hod')->findOrFail($id);
        $this->authorizeEmployeeAccess($request->user(), $employee);

        return response()->json((new EmployeeResource($employee))->resolve());
    }

    public function update(Request $request, string $id): JsonResponse
    {
        $employee = Employee::query()->with('hod')->findOrFail($id);
        $this->authorizeEmployeeUpdate($request->user(), $employee);

        $data = $this->validatedEmployeePayload($request, $employee);
        if (array_key_exists('email', $data)) {
            $data['email'] = strtolower(trim($data['email']));
        }
        unset($data['role']);
        $this->applyHodAssignment($data, $employee);

        $type = array_key_exists('type', $data)
            ? $this->normalizeEmployeeType($data['type'], $data['employment_type'] ?? null)
            : $this->normalizeEmployeeType($employee->type, $data['employment_type'] ?? $employee->employment_type);
        $data['type'] = $type;
        $contractInput = $this->extractContractInput($request, $type, false);
        unset($data['contract_number'], $data['from_date'], $data['to_date']);

        $this->mergeLegacyEducation($request, $data);

        DB::transaction(function () use ($employee, $data, $contractInput, $type): void {
            $employee->fill($data);
            $employee->save();

            if ($type === 'contract' && $contractInput) {
                $this->createContractRecord($employee->fresh(), $contractInput);
            }
        });

        return response()->json((new EmployeeResource($employee->fresh('hod')))->resolve());
    }

    public function destroy(string $id): JsonResponse
    {
        $employee = Employee::query()->findOrFail($id);
        $employee->delete();

        return response()->json(['message' => 'Employee deleted.']);
    }

    public function hrStaff(): JsonResponse
    {
        $staff = Employee::query()->where('role', 'hr')->get(['id', 'first_name', 'last_name', 'email', 'department', 'position', 'role']);

        return response()->json($staff->map->only(['id', 'first_name', 'last_name', 'email', 'department', 'position', 'role'])->values()->all());
    }

    public function hodStaff(): JsonResponse
    {
        $staff = Employee::query()
            ->where('role', 'hod')
            ->orderBy('first_name')
            ->orderBy('last_name')
            ->get(['id', 'employee_id', 'first_name', 'last_name', 'email', 'department', 'position', 'role']);

        return response()->json($staff->map->only(['id', 'employee_id', 'first_name', 'last_name', 'email', 'department', 'position', 'role'])->values()->all());
    }

    public function byEmail(Request $request, string $email): JsonResponse
    {
        $normalized = strtolower(rawurldecode($email));
        $employee = Employee::query()->with('hod')->whereRaw('LOWER(email) = ?', [$normalized])->firstOrFail();

        $this->authorizeEmployeeAccess($request->user(), $employee);

        return response()->json((new EmployeeResource($employee))->resolve());
    }

    public function byCode(Request $request, string $employeeId): JsonResponse
    {
        $employee = Employee::query()->with('hod')->where('employee_id', $employeeId)->firstOrFail();
        $this->authorizeEmployeeAccess($request->user(), $employee);

        return response()->json((new EmployeeResource($employee))->resolve());
    }

    public function hodTeam(Request $request): JsonResponse
    {
        $user = $request->user();
        $hod = $user ? Employee::forUser($user) : null;

        if (! $hod || ! $hod->isHod()) {
            $this->deny();
        }

        $team = Employee::query()
            ->where('hod_id', $hod->id)
            ->orderBy('first_name')
            ->orderBy('last_name')
            ->get();

        $employeeIds = $team->pluck('id')->all();

        $history = LeaveRequest::query()
            ->whereIn('submitted_by', $employeeIds)
            ->orderByDesc('created_at')
            ->get()
            ->groupBy('submitted_by');

        $data = $team->map(function (Employee $e) use ($history) {
            $records = ($history->get($e->id) ?? collect())->values();
            $approved = $records->where('status', 'approved');

            return [
                'id' => $e->id,
                'employee_id' => $e->employee_id,
                'first_name' => $e->first_name,
                'last_name' => $e->last_name,
                'name' => $e->first_name,
                'surname' => $e->last_name,
                'email' => $e->email,
                'department' => $e->department,
                'position' => $e->position,
                'role' => $e->role,
                'leave_balance' => round((float) $e->leave_balance, 2),
                'leave_days_taken' => round((float) $approved->sum('number_of_days'), 2),
                'leave_history' => $records->map(fn (LeaveRequest $r) => [
                    'id' => $r->id,
                    'leave_type' => $r->leave_type,
                    'status' => $r->status,
                    'start_date' => $r->start_date?->format('Y-m-d'),
                    'end_date' => $r->end_date?->format('Y-m-d'),
                    'number_of_days' => round((float) $r->number_of_days, 2),
                    'rejection_reason' => $r->rejection_reason,
                    'created_at' => $r->created_at?->toIso8601String(),
                ])->values()->all(),
            ];
        })->values();

        return response()->json(['data' => $data]);
    }

    public function wagesPayrollIndex(Request $request): JsonResponse
    {
        $user = $request->user();
        $actor = $user ? Employee::forUser($user) : null;

        if (! $actor || ! $actor->isWages()) {
            $this->deny();
        }

        $employees = Employee::query()
            ->orderBy('first_name')
            ->orderBy('last_name')
            ->get();

        $employeeIds = $employees->pluck('id')->all();

        $approvedHistory = LeaveRequest::query()
            ->where('status', 'approved')
            ->whereIn('submitted_by', $employeeIds)
            ->orderByDesc('created_at')
            ->get()
            ->groupBy('submitted_by');

        $data = $employees->map(function (Employee $e) use ($approvedHistory) {
            $records = ($approvedHistory->get($e->id) ?? collect())->values();

            return [
                'id' => $e->id,
                'employee_id' => $e->employee_id,
                'first_name' => $e->first_name,
                'last_name' => $e->last_name,
                'name' => $e->first_name,
                'surname' => $e->last_name,
                'email' => $e->email,
                'department' => $e->department,
                'position' => $e->position,
                'role' => $e->role,
                'leave_balance' => round((float) $e->leave_balance, 2),
                'leave_days_taken' => round((float) $records->sum('number_of_days'), 2),
                'approved_leave_history' => $records->map(fn (LeaveRequest $r) => [
                    'id' => $r->id,
                    'leave_type' => $r->leave_type,
                    'start_date' => $r->start_date?->format('Y-m-d'),
                    'end_date' => $r->end_date?->format('Y-m-d'),
                    'number_of_days' => round((float) $r->number_of_days, 2),
                    'hr_approved_at' => $r->hr_approved_at?->toIso8601String(),
                    'created_at' => $r->created_at?->toIso8601String(),
                ])->values()->all(),
            ];
        })->values();

        return response()->json(['data' => $data]);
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

    protected function authorizeEmployeeUpdate(?User $user, Employee $target): void
    {
        if (! $user || ! $this->isHr($user)) {
            $this->deny();
        }
    }

    protected function deny(): void
    {
        throw new HttpResponseException(response()->json([
            'message' => 'Forbidden',
            'code' => 'FORBIDDEN',
        ], 403));
    }

    protected function isHr(User $user): bool
    {
        $e = Employee::forUser($user);

        return $e && $e->isHr();
    }

    /**
     * @return array<string, mixed>
     */
    protected function validatedEmployeePayload(Request $request, ?Employee $existing): array
    {
        $creating = $existing === null;

        $employeeIdRules = ['string', 'max:100'];
        if ($creating) {
            $employeeIdRules = array_merge(['required'], $employeeIdRules, [Rule::unique('employees', 'employee_id')]);
        } else {
            $employeeIdRules = array_merge(['sometimes'], $employeeIdRules, [Rule::unique('employees', 'employee_id')->ignore($existing->id)]);
        }

        $emailRules = ['email', 'max:255'];
        if ($creating) {
            $emailRules = array_merge(['required'], $emailRules, [Rule::unique('employees', 'email')]);
        } else {
            $emailRules = array_merge(['sometimes'], $emailRules, [Rule::unique('employees', 'email')->ignore($existing->id)]);
        }

        $rules = [
            'first_name' => [$creating ? 'required' : 'sometimes', 'string', 'max:255'],
            'last_name' => [$creating ? 'required' : 'sometimes', 'string', 'max:255'],
            'email' => $emailRules,
            'phone' => [$creating ? 'required' : 'sometimes', 'string', 'max:50'],
            'date_of_birth' => ['nullable', 'date'],
            'gender' => ['nullable', 'string', 'max:50'],
            'marital_status' => ['nullable', 'string', 'max:100'],
            'nationality' => ['nullable', 'string', 'max:100'],
            'id_number' => ['nullable', 'string', 'max:100'],
            'employee_id' => $employeeIdRules,
            'department' => [$creating ? 'required' : 'sometimes', 'string', 'max:255'],
            'position' => [$creating ? 'required' : 'sometimes', 'string', 'max:255'],
            'start_date' => [$creating ? 'required' : 'sometimes', 'date'],
            'employment_status' => [$creating ? 'required' : 'sometimes', 'string', 'max:100'],
            'employment_type' => [$creating ? 'required' : 'sometimes', 'string', 'max:100'],
            'type' => [$creating ? 'required' : 'sometimes', Rule::in(self::EMPLOYEE_TYPES)],
            'contract_number' => ['sometimes', 'string', 'max:100'],
            'from_date' => ['sometimes', 'date'],
            'to_date' => ['sometimes', 'date'],
            'reporting_manager' => ['nullable', 'string', 'max:255'],
            'work_location' => ['nullable', 'string', 'max:255'],
            'gross_salary' => ['nullable', 'string', 'max:100'],
            'grade' => ['nullable', 'string', 'max:100'],
            'role' => [$creating ? 'required' : 'sometimes', Rule::in(['hr', 'hod', 'employee', 'wages'])],
            'hod_id' => [
                Rule::requiredIf(function () use ($request, $existing) {
                    $role = $this->normalizeEmployeeRole($request->input('role', $existing?->role));

                    return $role === 'employee';
                }),
                'nullable',
                'uuid',
                Rule::exists('employees', 'id')->where(fn ($query) => $query->where('role', 'hod')),
            ],
            'home_address' => [$creating ? 'required' : 'sometimes', 'string'],
            'town' => [$creating ? 'required' : 'sometimes', 'string', 'max:255'],
            'city' => [$creating ? 'required' : 'sometimes', 'string', 'max:255'],
            'country' => [$creating ? 'required' : 'sometimes', 'string', 'max:255'],
            'emergency_contact' => [$creating ? 'required' : 'sometimes', 'string', 'max:255'],
            'emergency_relationship' => ['nullable', 'string', 'max:100'],
            'emergency_phone' => [$creating ? 'required' : 'sometimes', 'string', 'max:50'],
            'education_qualifications' => ['nullable', 'array'],
            'education_qualifications.*.education' => ['nullable', 'string'],
            'education_qualifications.*.institution' => ['nullable', 'string'],
            'education_qualifications.*.graduation_year' => ['nullable', 'string'],
            'bank_name' => ['nullable', 'string', 'max:255'],
            'account_number' => ['nullable', 'string', 'max:100'],
            'bank_branch' => ['nullable', 'string', 'max:255'],
            'skills' => ['nullable', 'string'],
            'notes' => ['nullable', 'string'],
            'highest_education' => ['nullable', 'string', 'max:255'],
            'institution' => ['nullable', 'string', 'max:255'],
            'graduation_year' => ['nullable', 'string', 'max:20'],
            'user_id' => ['nullable', 'uuid', Rule::exists('users', 'id')],
            'has_account' => ['sometimes', 'boolean'],
            'account_created_at' => ['nullable', 'date'],
            'has_changed_password' => ['sometimes', 'boolean'],
            'needs_password_reset' => ['sometimes', 'boolean'],
            'account_exists' => ['sometimes', 'boolean'],
            'first_login' => ['sometimes', 'boolean'],
            'last_login_at' => ['nullable', 'date'],
            'password_set' => ['sometimes', 'boolean'],
            'password_set_at' => ['nullable', 'date'],
            'password_changed_at' => ['nullable', 'date'],
            'leave_balance' => ['sometimes', 'numeric', 'min:0', 'regex:/^\d+(\.\d{1,2})?$/'],
            'last_leave_update' => ['nullable', 'date'],
            'address' => ['nullable', 'string'],
        ];

        $validated = $request->validate($rules);

        $role = $this->normalizeEmployeeRole($validated['role'] ?? $existing?->role);
        if ($role === 'employee') {
            $hodId = $validated['hod_id'] ?? $existing?->hod_id;
            $hod = $hodId ? Employee::query()->where('role', 'hod')->find($hodId) : null;
            if (! $hod) {
                throw new HttpResponseException(response()->json([
                    'message' => 'Employees must be assigned to an existing HOD.',
                    'errors' => ['hod_id' => ['Employees must be assigned to an existing HOD.']],
                ], 422));
            }
        }

        return $validated;
    }

    /**
     * @param  array<string, mixed>  $data
     */
    protected function mergeLegacyEducation(Request $request, array &$data): void
    {
        if ($request->filled('highest_education') || $request->filled('institution') || $request->filled('graduation_year')) {
            $existing = $data['education_qualifications'] ?? [];
            if (! is_array($existing)) {
                $existing = [];
            }
            $existing[] = [
                'education' => $request->input('highest_education'),
                'institution' => $request->input('institution'),
                'graduation_year' => $request->input('graduation_year'),
            ];
            $data['education_qualifications'] = $existing;
        }
    }

    protected function findOrCreateEmployeeUser(string $email, string $firstName, string $lastName): User
    {
        $user = User::query()->whereRaw('LOWER(email) = ?', [$email])->first();
        if ($user) {
            return $user;
        }

        $displayName = trim($firstName.' '.$lastName);

        return User::query()->create([
            'name' => $displayName !== '' ? $displayName : $email,
            'email' => $email,
            'password' => Hash::make(self::DEFAULT_FIRST_LOGIN_PASSWORD),
        ]);
    }

    protected function normalizeEmployeeType(?string $type, ?string $employmentType): string
    {
        $candidate = strtolower(trim((string) ($type ?? '')));
        if (in_array($candidate, self::EMPLOYEE_TYPES, true)) {
            return $candidate;
        }

        $employment = strtolower(trim((string) ($employmentType ?? '')));
        if ($employment === 'contract') {
            return 'contract';
        }
        if (in_array($employment, ['permanent', 'full-time', 'full time'], true)) {
            return 'permanent';
        }

        return 'other';
    }

    protected function normalizeEmployeeRole(?string $role): string
    {
        $candidate = strtolower(trim((string) ($role ?? 'employee')));
        if (in_array($candidate, ['hr', 'hod', 'employee', 'wages'], true)) {
            return $candidate;
        }

        return 'employee';
    }

    /**
     * @param  array<string, mixed>  $data
     */
    protected function applyHodAssignment(array &$data, ?Employee $existing = null): void
    {
        $role = $this->normalizeEmployeeRole($data['role'] ?? $existing?->role);
        if ($role !== 'employee') {
            $data['hod_id'] = null;

            return;
        }

        $hodId = $data['hod_id'] ?? $existing?->hod_id ?? null;
        $hod = $hodId ? Employee::query()->where('role', 'hod')->find($hodId) : null;
        if (! $hod) {
            return;
        }

        $data['hod_id'] = $hod->id;
        $data['reporting_manager'] = trim($hod->first_name.' '.$hod->last_name);
    }

    /**
     * @return array<string, mixed>|null
     */
    protected function extractContractInput(Request $request, string $type, bool $creating): ?array
    {
        if ($type !== 'contract') {
            return null;
        }

        $rules = [
            'contract_number' => [
                $creating ? 'required' : 'required',
                'string',
                'max:100',
                Rule::unique('employee_contracts', 'contract_number'),
            ],
            'from_date' => [$creating ? 'required' : 'required', 'date'],
            'to_date' => [$creating ? 'required' : 'required', 'date', 'after:from_date'],
        ];

        return $request->validate($rules);
    }

    /**
     * @param  array<string, mixed>  $contractInput
     */
    protected function createContractRecord(Employee $employee, array $contractInput): EmployeeContract
    {
        return EmployeeContract::query()->create([
            'employee_id' => $employee->id,
            'contract_number' => $contractInput['contract_number'],
            'from_date' => $contractInput['from_date'],
            'to_date' => $contractInput['to_date'],
            'status' => 'active',
            'employee_snapshot' => EmployeeContract::buildSnapshot($employee, $contractInput),
        ]);
    }
}
