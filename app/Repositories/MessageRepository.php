<?php

namespace App\Repositories;

use App\DTOs\SendMessageDTO;
use App\Models\Message;
use App\Models\MessageRead;
use App\Repositories\Contracts\MessageRepositoryInterface;
use Illuminate\Contracts\Pagination\CursorPaginator;
use Illuminate\Support\Facades\DB;

class MessageRepository implements MessageRepositoryInterface
{
    public function getConversationMessages(int $conversationId, int $perPage = 30): CursorPaginator
    {
        return Message::with(['sender', 'reads', 'attachments', 'sharedPost.user', 'sharedPost.attachments'])
            ->where('conversation_id', $conversationId)
            ->latest()
            ->cursorPaginate($perPage);
    }

    public function create(SendMessageDTO $dto): Message
    {
        return DB::transaction(function () use ($dto) {
            $message = Message::create([
                'conversation_id' => $dto->conversationId,
                'sender_id'       => $dto->senderId,
                'body'            => $dto->body,
                'type'            => $dto->type,
                'shared_post_id'  => $dto->sharedPostId,
                'metadata'        => $dto->metadata,
            ]);

            // Persist any attachments (already stored on disk by the service).
            if (!empty($dto->attachments)) {
                $message->attachments()->createMany($dto->attachments);
            }

            // Update conversation's last_message_at
            $message->conversation()->update(['last_message_at' => now()]);

            // Auto-mark as read by the sender
            MessageRead::create([
                'message_id' => $message->id,
                'user_id'    => $dto->senderId,
                'read_at'    => now(),
            ]);

            return $message->load(['sender', 'reads', 'attachments', 'sharedPost.user', 'sharedPost.attachments']);
        });
    }

    public function markConversationRead(int $conversationId, int $userId): int
    {
        // Get all unread message IDs in this conversation
        $unreadMessageIds = Message::where('conversation_id', $conversationId)
            ->whereDoesntHave('reads', fn ($q) => $q->where('user_id', $userId))
            ->pluck('id');

        if ($unreadMessageIds->isEmpty()) {
            return 0;
        }

        $inserts = $unreadMessageIds->map(fn ($id) => [
            'message_id' => $id,
            'user_id'    => $userId,
            'read_at'    => now(),
        ])->toArray();

        MessageRead::insertOrIgnore($inserts);

        return $unreadMessageIds->count();
    }

    public function findById(int $id): ?Message
    {
        return Message::with(['sender', 'reads', 'attachments', 'sharedPost.user', 'sharedPost.attachments'])->find($id);
    }
}
