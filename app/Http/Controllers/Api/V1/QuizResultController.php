<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Resources\Api\V1\QuizResultResource;
use App\Models\QuizResult;
use App\Support\ApiListResponse;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\Rule;

class QuizResultController extends Controller
{
    public function index(Request $request): JsonResponse
    {
        $query = QuizResult::query()->orderByDesc('created_at');

        if ($request->filled('quiz_id')) {
            $request->validate([
                'quiz_id' => ['uuid', Rule::exists('quizzes', 'id')],
            ]);
            $query->where('quiz_id', $request->query('quiz_id'));
        }

        return ApiListResponse::json($request, $query, QuizResultResource::class);
    }

    public function mine(Request $request): JsonResponse
    {
        $userId = (Auth::guard('sanctum')->user() ?? $request->user())->id;

        $query = QuizResult::query()
            ->where('user_id', $userId)
            ->orderByDesc('completed_at');

        return ApiListResponse::json($request, $query, QuizResultResource::class);
    }

    public function store(Request $request): JsonResponse
    {
        $data = $request->validate([
            'quiz_id' => ['required', 'uuid', Rule::exists('quizzes', 'id')],
            'quiz_title' => ['required', 'string', 'max:500'],
            'user_id' => ['required', 'uuid'],
            'user_email' => ['required', 'email', 'max:255'],
            'score' => ['required', 'integer', 'min:0', 'max:100'],
            'answers' => ['required', 'array'],
            'completed_at' => ['nullable', 'date'],
        ]);

        $authId = (Auth::guard('sanctum')->user() ?? $request->user())->id;

        if ($data['user_id'] !== $authId) {
            return response()->json([
                'message' => 'user_id must match the authenticated user.',
                'code' => 'FORBIDDEN',
            ], 403);
        }

        $data['completed_at'] = $data['completed_at'] ?? now();

        $result = QuizResult::query()->create($data);

        return response()->json((new QuizResultResource($result))->resolve(), 201);
    }
}
