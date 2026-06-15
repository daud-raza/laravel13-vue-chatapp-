<?php

namespace App\Http\Controllers\Api;

use App\DTOs\SendMessageDTO;
use App\Events\UserTyping;
use App\Http\Controllers\Controller;
use App\Http\Requests\Chat\SendMessageRequest;
use App\Http\Requests\Chat\TypingRequest;
use App\Http\Resources\MessageResource;
use App\Models\Message;
use App\Services\AttachmentService;
use App\Services\ChatService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class MessageController extends Controller
{
    public function __construct(
        private readonly ChatService $chatService,
        private readonly AttachmentService $attachmentService,
    ) {}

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
        // Store any uploaded files first. We hold the prepared attribute arrays
        // so they can be rolled back if message creation fails downstream.
        $storedAttachments = [];
        foreach ($request->file('attachments', []) as $file) {
            $storedAttachments[] = $this->attachmentService->storeForConversation($file, $conversation);
        }

        try {
            $dto = SendMessageDTO::fromArray(
                $request->validated(),
                $conversation,
                $request->user()->id,
                $storedAttachments
            );

            $message = $this->chatService->sendMessage($dto);
        } catch (\Throwable $e) {
            // Authorization / persistence failed — remove orphaned files.
            $this->attachmentService->rollback($storedAttachments);
            throw $e;
        }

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
