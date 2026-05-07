<?php

namespace App\Http\Controllers\Api\V1\Auth;

use App\Http\Controllers\Controller;
use App\Http\Resources\Api\V1\EmployeeResource;
use App\Models\Employee;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class CurrentUserController extends Controller
{
    public function show(Request $request): JsonResponse
    {
        $user = $request->user();
        $employee = Employee::forUser($user);

        return response()->json([
            'user' => [
                'id' => $user->id,
                'uid' => $user->id,
                'email' => $user->email,
                'display_name' => $user->name,
            ],
            'employee' => $employee ? (new EmployeeResource($employee))->resolve() : null,
        ]);
    }
}
