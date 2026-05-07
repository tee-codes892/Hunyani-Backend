<?php

namespace App\Support;

use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class ApiListResponse
{
    /**
     * When query param `page` is present, returns `{ data, meta }` paginated (spec §1.6).
     * Otherwise returns a top-level array (Firestore-style lists).
     *
     * @param  \Illuminate\Database\Eloquent\Builder|\Illuminate\Database\Query\Builder  $query
     * @param  class-string<JsonResource>  $resourceClass
     */
    public static function json(Request $request, $query, string $resourceClass): JsonResponse
    {
        if (! $request->has('page')) {
            return response()->json($resourceClass::collection($query->get())->resolve());
        }

        $defaultPer = (int) config('api.default_per_page', 15);
        $maxPer = (int) config('api.max_per_page', 100);
        $perPage = min(max((int) $request->query('per_page', $defaultPer), 1), $maxPer);

        $paginator = $query->paginate($perPage)->withQueryString();

        return response()->json([
            'data' => $resourceClass::collection($paginator->items())->resolve(),
            'meta' => [
                'current_page' => $paginator->currentPage(),
                'per_page' => $paginator->perPage(),
                'total' => $paginator->total(),
                'last_page' => $paginator->lastPage(),
            ],
        ]);
    }
}
