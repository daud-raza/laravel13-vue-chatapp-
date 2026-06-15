<?php

namespace App\Services;

use App\Exceptions\ConversationNotFoundException;
use App\Models\Message;
use App\Models\MessageAttachment;
use App\Models\User;
use App\Repositories\Contracts\ConversationRepositoryInterface;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Support\Collection;

class SharedMediaService
{
    public function __construct(
        private readonly ConversationRepositoryInterface $conversationRepository,
    ) {}

    /**
     * Paginated image attachments shared in a conversation, newest first.
     * Only non-deleted messages are included (joined on messages so soft-deleted
     * messages drop out automatically).
     */
    public function images(int $conversationId, User $user, int $perPage = 24): LengthAwarePaginator
    {
        return $this->attachmentsQuery($conversationId, $user, 'image')
            ->paginate($perPage);
    }

    /**
     * Paginated document (PDF / non-image) attachments shared in a conversation.
     */
    public function documents(int $conversationId, User $user, int $perPage = 24): LengthAwarePaginator
    {
        return $this->attachmentsQuery($conversationId, $user, 'file')
            ->paginate($perPage);
    }

    /**
     * Paginated, de-duplicated links extracted from message bodies in a
     * conversation. Each row is { url, sender, shared_at }. We paginate the
     * underlying messages (so the query stays bounded on huge conversations),
     * then extract + dedupe URLs within the page.
     *
     * @return array{data: Collection, meta: array}
     */
    public function links(int $conversationId, User $user, int $perPage = 30, int $page = 1): array
    {
        $this->authorize($conversationId, $user);

        // Only messages that actually contain a URL, newest first. The LIKE
        // pre-filter keeps the scanned set small before regex extraction.
        $paginator = Message::query()
            ->where('conversation_id', $conversationId)
            ->whereNotNull('body')
            ->where(function ($q) {
                $q->where('body', 'like', '%http://%')
                  ->orWhere('body', 'like', '%https://%')
                  ->orWhere('body', 'like', '%www.%');
            })
            ->with('sender:id,name,username,avatar')
            ->latest()
            ->paginate($perPage, ['*'], 'page', $page);

        $seen = [];
        $links = collect();

        foreach ($paginator->items() as $message) {
            foreach ($this->extractUrls($message->body) as $url) {
                // Dedupe identical URLs across the page (multiple users / repeats).
                if (isset($seen[$url])) {
                    continue;
                }
                $seen[$url] = true;
                $links->push([
                    'url'       => $url,
                    'sender'    => $message->sender,
                    'shared_at' => $message->created_at,
                    'message_id' => $message->id,
                ]);
            }
        }

        return [
            'data' => $links,
            'meta' => [
                'current_page' => $paginator->currentPage(),
                'last_page'    => $paginator->lastPage(),
                'per_page'     => $paginator->perPage(),
                'has_more'     => $paginator->hasMorePages(),
            ],
        ];
    }

    /**
     * Base attachment query for a conversation + kind, with sender eager-loaded
     * and soft-deleted messages excluded via the relationship constraint.
     */
    private function attachmentsQuery(int $conversationId, User $user, string $kind)
    {
        $this->authorize($conversationId, $user);

        return MessageAttachment::query()
            ->select('message_attachments.*')
            ->join('messages', 'messages.id', '=', 'message_attachments.message_id')
            ->where('messages.conversation_id', $conversationId)
            ->whereNull('messages.deleted_at')          // skip deleted messages
            ->where('message_attachments.kind', $kind)
            ->with('message.sender:id,name,username,avatar')
            ->latest('message_attachments.id');
    }

    /**
     * Authorization gate — identical rule to ChatService::getMessages: the
     * conversation must exist and the user must be a participant/member. This
     * blocks direct URL manipulation against conversations the user isn't in.
     */
    private function authorize(int $conversationId, User $user): void
    {
        $conversation = $this->conversationRepository->findById($conversationId);

        if (!$conversation || !$conversation->hasParticipant($user->id)) {
            throw new ConversationNotFoundException();
        }
    }

    /**
     * Extract URLs from a message body, mirroring the frontend linkify regex.
     * Trailing sentence punctuation is trimmed; bare www. links get http://.
     *
     * @return string[]
     */
    private function extractUrls(?string $body): array
    {
        if (!$body) {
            return [];
        }

        preg_match_all('/\b(https?:\/\/[^\s<]+|www\.[^\s<]+)/i', $body, $matches);

        $urls = [];
        foreach ($matches[0] as $match) {
            $url = preg_replace('/[.,!?;:)\]\'"]+$/', '', $match);
            if ($url === '' || $url === null) {
                continue;
            }
            $urls[] = str_starts_with($url, 'www.') ? "http://{$url}" : $url;
        }

        return $urls;
    }
}
