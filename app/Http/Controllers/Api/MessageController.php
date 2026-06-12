<?php

namespace App\Http\Controllers\Api;

use App\DTOs\SendMessageDTO;
use App\Events\UserTyping;
use App\Http\Controllers\Controller;
use App\Http\Requests\Chat\SendMessageRequest;
use App\Http\Requests\Chat\TypingRequest;
use App\Http\Resources\MessageResource;
use App\Models\Message;
use App\Services\ChatService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class MessageController extends Controller
{
    public function __construct(private readonly ChatService $chatService) {}

    public function index(Request $request, int $conversation): JsonResponse
    {
        $messages = $this->chatService->getMessages(
            $conversation,
            $request->user(),
            (int) $request->query('per_page', 30)
        );

        return response()->json([
            'data'          => MessageResource::collection($messages->items()),
            'next_cursor'   => $messages->nextCursor()?->encode(),
            'prev_cursor'   => $messages->previousCursor()?->encode(),
            'per_page'      => $messages->perPage(),
        ]);
    }

    public function store(SendMessageRequest $request, int $conversation): JsonResponse
    {
        $dto = SendMessageDTO::fromArray(
            $request->validated(),
            $conversation,
            $request->user()->id
        );

        $message = $this->chatService->sendMessage($dto);

        return response()->json([
            'message' => new MessageResource($message),
        ], 201);
    }

    public function markRead(Request $request, int $conversation): JsonResponse
    {
        $this->chatService->markAsRead($conversation, $request->user());

        return response()->json(['message' => 'Messages marked as read.']);
    }

    public function destroy(Request $request, Message $message): JsonResponse
    {
        $this->chatService->deleteMessage($message, $request->user());

        return response()->json(['message' => 'Message deleted.']);
    }

    public function typing(TypingRequest $request, int $conversation): JsonResponse
    {
        try {
            broadcast(new UserTyping(
                $request->user(),
                $conversation,
                (bool) $request->is_typing
            ))->toOthers();
        } catch (\Throwable) {
            // Reverb not running — typing indicator silently skipped
        }

        return response()->json(['status' => 'ok']);
    }
}
