<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Resources\Api\V1\NoticeResource;
use App\Models\Employee;
use App\Models\Notice;
use App\Support\ApiListResponse;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class NoticeController extends Controller
{
    public function index(Request $request): JsonResponse
    {
        $sort = $request->query('sort', 'created_at');
        $direction = strtolower((string) $request->query('direction', 'desc')) === 'asc' ? 'asc' : 'desc';
        if ($sort !== 'created_at') {
            $sort = 'created_at';
        }

        $query = Notice::query()->orderBy($sort, $direction);

        return ApiListResponse::json($request, $query, NoticeResource::class);
    }

    public function publicIndex(Request $request): JsonResponse
    {
        $limit = min(max((int) $request->query('limit', 3), 1), 50);

        $notices = Notice::query()
            ->where('audience->type', 'all')
            ->orderByDesc('created_at')
            ->limit($limit)
            ->get();

        return response()->json(NoticeResource::collection($notices)->resolve());
    }

    public function forMe(Request $request): JsonResponse
    {
        $user = $request->user();
        $employee = Employee::forUser($user);

        if (! $employee) {
            return response()->json([]);
        }

        $dept = $employee->department;
        $profileId = $employee->id;

        $query = Notice::query()
            ->where(function ($q) use ($dept, $profileId) {
                $q->where('audience->type', 'all')
                    ->orWhere(function ($q2) use ($dept) {
                        $q2->where('audience->type', 'department')
                            ->whereJsonContains('audience->targets', $dept);
                    })
                    ->orWhere(function ($q3) use ($profileId) {
                        $q3->where('audience->type', 'employee')
                            ->whereJsonContains('audience->targets', $profileId);
                    });
            })
            ->orderByDesc('created_at');

        return ApiListResponse::json($request, $query, NoticeResource::class);
    }

    public function show(string $id): JsonResponse
    {
        $notice = Notice::query()->findOrFail($id);

        return response()->json((new NoticeResource($notice))->resolve());
    }

    public function store(Request $request): JsonResponse
    {
        $data = $this->validatedPayload($request);
        $user = $request->user();

        if (empty($data['author'])) {
            $data['author'] = $user->name;
        }
        if (empty($data['author_id'])) {
            $data['author_id'] = $user->id;
        }

        $notice = Notice::query()->create($data);

        return response()->json((new NoticeResource($notice))->resolve(), 201);
    }

    public function update(Request $request, string $id): JsonResponse
    {
        $notice = Notice::query()->findOrFail($id);
        $notice->fill($this->validatedPayload($request, partial: true));
        $notice->save();

        return response()->json((new NoticeResource($notice->fresh()))->resolve());
    }

    public function destroy(string $id): JsonResponse
    {
        $notice = Notice::query()->findOrFail($id);
        $notice->delete();

        return response()->json(['message' => 'Notice deleted.']);
    }

    /**
     * @return array<string, mixed>
     */
    protected function validatedPayload(Request $request, bool $partial = false): array
    {
        return $request->validate([
            'title' => [$partial ? 'sometimes' : 'required', 'string', 'max:500'],
            'content' => [$partial ? 'sometimes' : 'required', 'string'],
            'date' => ['nullable', 'date'],
            'author' => ['nullable', 'string', 'max:255'],
            'author_id' => ['nullable', 'string', 'max:64'],
            'audience' => [$partial ? 'sometimes' : 'required', 'array'],
            'audience.type' => [$partial ? 'sometimes' : 'required', 'string', 'in:all,department,employee'],
            'audience.targets' => ['nullable', 'array'],
            'audience.targets.*' => ['string'],
        ]);
    }
}
