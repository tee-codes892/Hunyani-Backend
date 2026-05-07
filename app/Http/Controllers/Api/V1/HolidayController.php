<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Resources\Api\V1\HolidayResource;
use App\Models\Holiday;
use App\Support\ApiListResponse;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class HolidayController extends Controller
{
    public function index(Request $request): JsonResponse
    {
        $query = Holiday::query()->orderBy('date', 'asc');

        return ApiListResponse::json($request, $query, HolidayResource::class);
    }

    public function store(Request $request): JsonResponse
    {
        $data = $this->validatedPayload($request);
        $holiday = Holiday::query()->create($data);

        return response()->json((new HolidayResource($holiday))->resolve(), 201);
    }

    public function update(Request $request, string $id): JsonResponse
    {
        $holiday = Holiday::query()->findOrFail($id);
        $holiday->fill($this->validatedPayload($request, partial: true));
        $holiday->save();

        return response()->json((new HolidayResource($holiday->fresh()))->resolve());
    }

    public function destroy(string $id): JsonResponse
    {
        $holiday = Holiday::query()->findOrFail($id);
        $holiday->delete();

        return response()->json(['message' => 'Holiday deleted.']);
    }

    /**
     * @return array<string, mixed>
     */
    protected function validatedPayload(Request $request, bool $partial = false): array
    {
        return $request->validate([
            'name' => [$partial ? 'sometimes' : 'required', 'string', 'max:255'],
            'date' => [$partial ? 'sometimes' : 'required', 'string', 'regex:/^\d{4}-\d{2}-\d{2}$/'],
            'description' => ['nullable', 'string'],
        ]);
    }
}
