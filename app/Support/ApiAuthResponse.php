<?php

namespace App\Support;

use App\Http\Resources\Api\V1\EmployeeResource;
use App\Models\Employee;
use App\Models\User;
use Illuminate\Http\JsonResponse;

class ApiAuthResponse
{
    public static function withToken(User $user, string $plainToken, int $status = 200): JsonResponse
    {
        $employee = Employee::forUser($user);

        return response()->json([
            'token' => $plainToken,
            'token_type' => 'Bearer',
            'user' => [
                'id' => $user->id,
                'uid' => $user->id,
                'email' => $user->email,
                'display_name' => $user->name,
            ],
            'employee' => $employee ? (new EmployeeResource($employee))->resolve() : null,
        ], $status);
    }
}
