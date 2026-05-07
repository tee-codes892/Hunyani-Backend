<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Resources\Api\V1\EventResource;
use App\Models\Event;
use App\Support\ApiListResponse;
use Carbon\Carbon;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class EventController extends Controller
{
    public function index(Request $request): JsonResponse
    {
        $filter = strtolower((string) $request->query('filter', 'all'));
        if (! in_array($filter, ['upcoming', 'past', 'all'], true)) {
            $filter = 'all';
        }

        $today = Carbon::today()->format('Y-m-d');
        $limit = $request->query('limit');

        $query = Event::query();

        if ($filter === 'upcoming') {
            $query->where('date', '>=', $today)->orderBy('date', 'asc');
        } elseif ($filter === 'past') {
            $query->where('date', '<', $today)->orderBy('date', 'desc');
        } else {
            $query->orderBy('date', 'desc');
        }

        if ($request->has('page')) {
            return ApiListResponse::json($request, $query, EventResource::class);
        }

        if ($limit !== null && $limit !== '') {
            $query->limit(min(max((int) $limit, 1), 100));
        }

        return response()->json(EventResource::collection($query->get())->resolve());
    }

    public function store(Request $request): JsonResponse
    {
        $data = $this->validatedPayload($request);
        $data['created_by'] = $request->user()->id;

        $event = Event::query()->create($data);

        return response()->json((new EventResource($event))->resolve(), 201);
    }

    public function update(Request $request, string $id): JsonResponse
    {
        $event = Event::query()->findOrFail($id);
        $event->fill($this->validatedPayload($request, partial: true));
        $event->save();

        return response()->json((new EventResource($event->fresh()))->resolve());
    }

    public function destroy(string $id): JsonResponse
    {
        $event = Event::query()->findOrFail($id);
        $event->delete();

        return response()->json(['message' => 'Event deleted.']);
    }

    /**
     * @return array<string, mixed>
     */
    protected function validatedPayload(Request $request, bool $partial = false): array
    {
        return $request->validate([
            'title' => [$partial ? 'sometimes' : 'required', 'string', 'max:500'],
            'date' => [$partial ? 'sometimes' : 'required', 'string', 'regex:/^\d{4}-\d{2}-\d{2}$/'],
            'location' => ['nullable', 'string', 'max:500'],
            'description' => ['nullable', 'string'],
            'organizer' => ['nullable', 'string', 'max:255'],
        ]);
    }
}
