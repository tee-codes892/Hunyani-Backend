<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Resources\Api\V1\MessageResource;
use App\Models\Message;
use App\Support\ChatId;
use Carbon\Carbon;
use Illuminate\Http\Exceptions\HttpResponseException;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class ChatController extends Controller
{
    public function inbox(Request $request): JsonResponse
    {
        $userId = (Auth::guard('sanctum')->user() ?? $request->user())->id;

        $sub = Message::query()
            ->selectRaw('chat_id, MAX(sent_at) as max_sent')
            ->where('receiver', $userId)
            ->groupBy('chat_id');

        $messages = Message::query()
            ->joinSub($sub, 'latest', function ($join) {
                $join->on('messages.chat_id', '=', 'latest.chat_id')
                    ->on('messages.sent_at', '=', 'latest.max_sent');
            })
            ->where('messages.receiver', $userId)
            ->orderByDesc('messages.sent_at')
            ->select('messages.*')
            ->get();

        return response()->json(MessageResource::collection($messages)->resolve());
    }

    public function messages(Request $request, string $chatId): JsonResponse
    {
        $this->ensureParticipant($request, $chatId);

        $query = Message::query()
            ->where('chat_id', $chatId)
            ->orderBy('sent_at', 'asc');

        if ($request->filled('since')) {
            try {
                $since = Carbon::parse($request->query('since'));
            } catch (\Throwable) {
                return response()->json([
                    'message' => 'Invalid since timestamp.',
                    'code' => 'VALIDATION_ERROR',
                    'errors' => ['since' => ['Must be a valid ISO 8601 date string.']],
                ], 422);
            }
            $query->where('sent_at', '>', $since);
        }

        return response()->json(MessageResource::collection($query->get())->resolve());
    }

    public function send(Request $request, string $chatId): JsonResponse
    {
        $data = $request->validate([
            'text' => ['required', 'string', 'max:10000'],
            'receiver' => ['required', 'uuid'],
        ]);

        $senderId = (Auth::guard('sanctum')->user() ?? $request->user())->id;

        $expected = ChatId::fromUserIds($senderId, $data['receiver']);
        if ($expected !== $chatId) {
            return response()->json([
                'message' => 'chat_id does not match sender and receiver.',
                'code' => 'INVALID_CHAT_ID',
            ], 422);
        }

        $message = Message::query()->create([
            'text' => $data['text'],
            'sender' => $senderId,
            'receiver' => $data['receiver'],
            'chat_id' => $chatId,
            'sent_at' => now(),
            'is_read' => false,
        ]);

        return response()->json((new MessageResource($message))->resolve(), 201);
    }

    public function updateMessage(Request $request, string $id): JsonResponse
    {
        $message = Message::query()->findOrFail($id);
        $this->ensureParticipant($request, $message->chat_id);

        $data = $request->validate([
            'is_read' => ['sometimes', 'boolean'],
        ]);

        if (array_key_exists('is_read', $data)) {
            $message->is_read = (bool) $data['is_read'];
            $message->save();
        }

        return response()->json((new MessageResource($message->fresh()))->resolve());
    }

    protected function ensureParticipant(Request $request, string $chatId): void
    {
        $userId = (Auth::guard('sanctum')->user() ?? $request->user())->id;

        if (! ChatId::userIsParticipant($chatId, $userId)) {
            throw new HttpResponseException(response()->json([
                'message' => 'Forbidden',
                'code' => 'FORBIDDEN',
            ], 403));
        }
    }
}
