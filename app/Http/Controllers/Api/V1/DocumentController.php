<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Resources\Api\V1\DocumentResource;
use App\Models\Document;
use App\Support\ApiListResponse;
use App\Support\HumanFileSize;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

class DocumentController extends Controller
{
    public function index(Request $request): JsonResponse
    {
        $category = $request->query('category');
        $query = Document::query()->orderByDesc('created_at');

        if ($category !== null && $category !== '' && strcasecmp((string) $category, 'All') !== 0) {
            $query->where('category', $category);
        }

        return ApiListResponse::json($request, $query, DocumentResource::class);
    }

    public function store(Request $request): JsonResponse
    {
        $maxKb = (int) config('api.document_max_kb', 10240);

        $request->validate([
            'file' => ['required', 'file', 'max:'.$maxKb],
            'category' => ['required', 'string', 'max:100'],
            'name' => ['nullable', 'string', 'max:255'],
        ]);

        $file = $request->file('file');
        $original = $file->getClientOriginalName();
        $safe = preg_replace('/[^a-zA-Z0-9._-]+/', '_', $original);
        $storedName = Str::uuid()->toString().'_'.$safe;
        $relativeDir = 'documents';
        $storagePath = $relativeDir.'/'.$storedName;

        Storage::disk('public')->putFileAs($relativeDir, $file, $storedName);

        $publicUrl = url(Storage::url($storagePath));

        $document = Document::query()->create([
            'name' => $request->input('name') ?: $original,
            'category' => $request->input('category'),
            'upload_date' => now()->format('Y-m-d'),
            'size' => HumanFileSize::format((int) $file->getSize()),
            'file_url' => $publicUrl,
            'storage_path' => $storagePath,
            'uploaded_by' => (Auth::guard('sanctum')->user() ?? $request->user())->id,
        ]);

        return response()->json((new DocumentResource($document))->resolve(), 201);
    }

    public function destroy(string $id): JsonResponse
    {
        $document = Document::query()->findOrFail($id);

        if (Storage::disk('public')->exists($document->storage_path)) {
            Storage::disk('public')->delete($document->storage_path);
        }

        $document->delete();

        return response()->json(['message' => 'Document deleted.']);
    }
}
