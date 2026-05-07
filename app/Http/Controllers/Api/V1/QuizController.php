<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Resources\Api\V1\QuizResource;
use App\Models\Quiz;
use App\Support\ApiListResponse;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;

class QuizController extends Controller
{
    public function index(Request $request): JsonResponse
    {
        $sort = $request->query('sort', 'title');
        $direction = strtolower((string) $request->query('direction', 'asc')) === 'desc' ? 'desc' : 'asc';
        if ($sort !== 'title') {
            $sort = 'title';
        }

        $query = Quiz::query()->orderBy($sort, $direction);

        return ApiListResponse::json($request, $query, QuizResource::class);
    }

    public function show(string $id): JsonResponse
    {
        $quiz = Quiz::query()->findOrFail($id);

        return response()->json((new QuizResource($quiz))->resolve());
    }

    public function store(Request $request): JsonResponse
    {
        $data = $this->validatedPayload($request);

        $quiz = Quiz::query()->create($data);

        return response()->json((new QuizResource($quiz))->resolve(), 201);
    }

    public function update(Request $request, string $id): JsonResponse
    {
        $quiz = Quiz::query()->findOrFail($id);
        $quiz->fill($this->validatedPayload($request, partial: true));
        $quiz->save();

        return response()->json((new QuizResource($quiz->fresh()))->resolve());
    }

    public function destroy(string $id): JsonResponse
    {
        Quiz::query()->findOrFail($id)->delete();

        return response()->json(['message' => 'Quiz deleted.']);
    }

    /**
     * @return array{title?: string, description?: string|null, time_limit?: int, questions?: array<int, array<string, mixed>>}
     */
    protected function validatedPayload(Request $request, bool $partial = false): array
    {
        $rules = [
            'title' => [$partial ? 'sometimes' : 'required', 'string', 'max:500'],
            'description' => ['nullable', 'string'],
            'time_limit' => [$partial ? 'sometimes' : 'required', 'integer', 'min:1', 'max:1440'],
            'questions' => [$partial ? 'sometimes' : 'required', 'array', 'min:1'],
            'questions.*' => ['array'],
        ];

        $validated = $request->validate($rules);

        if (isset($validated['questions'])) {
            $validated['questions'] = $this->normalizeQuestions($validated['questions']);
        }

        return $validated;
    }

    /**
     * @param  array<int, mixed>  $questions
     * @return array<int, array{question_text: string, options: array<int, string>, correct_answer: int}>
     */
    protected function normalizeQuestions(array $questions): array
    {
        $out = [];

        foreach ($questions as $q) {
            if (! is_array($q)) {
                throw ValidationException::withMessages([
                    'questions' => ['Each question must be an object.'],
                ]);
            }

            $text = $q['question_text'] ?? $q['questionText'] ?? '';
            $options = $q['options'] ?? [];
            if (! is_array($options)) {
                $options = [];
            }
            $options = array_values(array_pad(array_slice($options, 0, 4), 4, ''));
            $correct = (int) ($q['correct_answer'] ?? $q['correctAnswer'] ?? 0);
            if ($correct < 0 || $correct > 3) {
                throw ValidationException::withMessages([
                    'questions' => ['Each correct_answer must be between 0 and 3.'],
                ]);
            }

            $out[] = [
                'question_text' => (string) $text,
                'options' => $options,
                'correct_answer' => $correct,
            ];
        }

        return $out;
    }
}
