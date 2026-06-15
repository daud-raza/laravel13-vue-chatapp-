<?php

namespace App\Services;

use App\DTOs\SendMessageDTO;
use App\Events\MessageDeleted;
use App\Events\MessageSent;
use App\Events\MessagesRead;
use App\Exceptions\ConversationNotFoundException;
use App\Exceptions\InvalidActionException;
use App\Exceptions\UserBlockedException;
use App\Models\Conversation;
use App\Models\Message;
use App\Models\User;
use App\Repositories\Contracts\ConversationRepositoryInterface;
use App\Repositories\Contracts\MessageRepositoryInterface;
use Illuminate\Contracts\Pagination\CursorPaginator;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;

class ChatService
{
    public function __construct(
        private readonly ConversationRepositoryInterface $conversationRepository,
        private readonly MessageRepositoryInterface $messageRepository,
    ) {}

    public function getOrCreateConversation(User $initiator, User $recipient): Conversation
    {
        if ($initiator->hasBlocked($recipient) || $recipient->hasBlocked($initiator)) {
            throw new UserBlockedException();
        }

        $existing = $this->conversationRepository->findDirectConversation(
            $initiator->id,
            $recipient->id
        );

        // Existing conversations are grandfathered in — they remain valid even
        // if the two users aren't friends under the new request-based rules.
        if ($existing) {
            return $existing;
        }

        // New chats require a friendship (request accepted by both sides).
        if (!$initiator->isFriend($recipient)) {
            throw new InvalidActionException('You can only start a chat with a friend.');
        }

        return $this->conversationRepository->create($initiator->id, $recipient->id);
    }

    public function getUserConversations(User $user, int $perPage = 20): LengthAwarePaginator
    {
        return $this->conversationRepository->getUserConversations($user, $perPage);
    }

    public function getConversation(int $id, User $user): Conversation
    {
        $conversation = $this->conversationRepository->findById($id);

        if (!$conversation || !$conversation->hasParticipant($user->id)) {
            throw new ConversationNotFoundException();
        }

        return $conversation;
    }

    public function getMessages(int $conversationId, User $user, int $perPage = 30): CursorPaginator
    {
        $conversation = $this->conversationRepository->findById($conversationId);

        if (!$conversation || !$conversation->hasParticipant($user->id)) {
            throw new ConversationNotFoundException();
        }

        return $this->messageRepository->getConversationMessages($conversationId, $perPage);
    }

    public function sendMessage(SendMessageDTO $dto): Message
    {
        $conversation = $this->conversationRepository->findById($dto->conversationId);

        if (!$conversation || !$conversation->hasParticipant($dto->senderId)) {
            throw new ConversationNotFoundException();
        }

        $message = $this->messageRepository->create($dto);

        try {
            broadcast(new MessageSent($message))->toOthers();
        } catch (\Throwable) {
            // Reverb not running — message is saved, real-time delivery silently skipped
        }

        return $message;
    }

    public function markAsRead(int $conversationId, User $user): void
    {
        $count = $this->messageRepository->markConversationRead($conversationId, $user->id);

        if ($count > 0) {
            try {
                broadcast(new MessagesRead($conversationId, $user->id))->toOthers();
            } catch (\Throwable) {
                // Reverb not running — read receipt silently skipped
            }
        }
    }

    /**
     * The raw wallpaper value stored for this user in this conversation
     * (a predefined key, an upload path, or null for the default).
     */
    public function getWallpaperValue(int $conversationId, User $user): ?string
    {
        $conversation = $this->conversationRepository->findById($conversationId);

        if (!$conversation || !$conversation->hasParticipant($user->id)) {
            throw new ConversationNotFoundException();
        }

        return $conversation->participants()
            ->where('user_id', $user->id)
            ->first()?->pivot?->wallpaper;
    }

    /**
     * Persist a wallpaper value on the auth user's participant pivot row.
     */
    public function setWallpaperValue(int $conversationId, User $user, ?string $value): void
    {
        $conversation = $this->conversationRepository->findById($conversationId);

        if (!$conversation || !$conversation->hasParticipant($user->id)) {
            throw new ConversationNotFoundException();
        }

        $conversation->participants()->updateExistingPivot($user->id, [
            'wallpaper' => $value,
        ]);
    }

    public function deleteMessage(Message $message, User $user): void
    {
        if ($message->sender_id !== $user->id) {
            abort(403, 'You can only delete your own messages.');
        }

        $messageId      = $message->id;
        $conversationId = $message->conversation_id;

        $message->delete();

        try {
            broadcast(new MessageDeleted($messageId, $conversationId))->toOthers();
        } catch (\Throwable) {
            // Reverb not running — message is deleted, real-time sync silently skipped
        }
    }
}
