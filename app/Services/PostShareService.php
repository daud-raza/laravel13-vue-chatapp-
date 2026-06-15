<?php

namespace App\Services;

use App\DTOs\SendMessageDTO;
use App\Models\Conversation;
use App\Models\Post;
use App\Models\PostShare;
use App\Models\User;
use App\Repositories\Contracts\ConversationRepositoryInterface;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class PostShareService
{
    public function __construct(
        private readonly ChatService $chatService,
        private readonly ConversationRepositoryInterface $conversationRepository,
    ) {}

    /**
     * Share a post into an existing conversation (direct or group). The sharer
     * must be able to view the post (followers-only rule) AND be a participant
     * of the target conversation. Creates one shared-post message.
     */
    public function shareToConversation(User $sharer, Post $post, int $conversationId, ?string $note = null): void
    {
        $this->assertCanView($sharer, $post);

        $conversation = $this->conversationRepository->findById($conversationId);
        if (!$conversation || !$conversation->hasParticipant($sharer->id)) {
            abort(403, 'You are not a member of this chat.');
        }

        $this->createShareMessage($sharer, $post, $conversation, $note);

        PostShare::create([
            'post_id'         => $post->id,
            'sender_id'       => $sharer->id,
            'conversation_id' => $conversation->id,
            'share_type'      => 'chat',
        ]);
    }

    /**
     * Share a post to a list of users — creates (or reuses) a direct
     * conversation with each and inserts a shared-post message. Blocked or
     * self targets are skipped silently.
     *
     * @param int[] $userIds
     * @return int Number of users the post was successfully shared with.
     */
    public function shareToUsers(User $sharer, Post $post, array $userIds, ?string $note = null): int
    {
        $this->assertCanView($sharer, $post);

        $shared = 0;
        $targets = User::whereIn('id', array_unique($userIds))
            ->where('id', '!=', $sharer->id)
            ->get();

        foreach ($targets as $target) {
            try {
                $conversation = $this->chatService->getOrCreateConversation($sharer, $target);
            } catch (\Throwable) {
                continue; // blocked relationship — skip
            }

            $this->createShareMessage($sharer, $post, $conversation, $note);

            PostShare::create([
                'post_id'         => $post->id,
                'sender_id'       => $sharer->id,
                'receiver_id'     => $target->id,
                'conversation_id' => $conversation->id,
                'share_type'      => 'users',
            ]);
            $shared++;
        }

        return $shared;
    }

    /**
     * Generate (or reuse) a public share link token for a post. The sharer must
     * be able to view the post. Returns the PostShare row carrying the token.
     */
    public function generateLink(User $sharer, Post $post): PostShare
    {
        $this->assertCanView($sharer, $post);

        // Reuse an existing non-expired link from this sharer if present.
        $existing = PostShare::where('post_id', $post->id)
            ->where('sender_id', $sharer->id)
            ->where('share_type', 'link')
            ->whereNotNull('share_token')
            ->first();

        if ($existing && !$existing->isExpired()) {
            return $existing;
        }

        return PostShare::create([
            'post_id'     => $post->id,
            'sender_id'   => $sharer->id,
            'share_type'  => 'link',
            'share_token' => $this->uniqueToken(),
        ]);
    }

    /**
     * Resolve a share link token to its post, enforcing privacy + expiry.
     * The authenticated viewer must still satisfy the post's followers-only
     * rule (login-required public link).
     */
    public function resolveLink(User $viewer, string $token): Post
    {
        $share = PostShare::where('share_token', $token)
            ->where('share_type', 'link')
            ->first();

        if (!$share) {
            abort(404, 'This share link is invalid.');
        }
        if ($share->isExpired()) {
            abort(410, 'This share link has expired.');
        }

        $post = Post::with(['user', 'attachments'])->withCount('comments')->find($share->post_id);
        if (!$post) {
            abort(404, 'This post is no longer available.');
        }

        $this->assertCanView($viewer, $post);

        return $post;
    }

    // ─── Helpers ──────────────────────────────────────────────────────────────

    private function assertCanView(User $user, Post $post): void
    {
        if (!Gate::forUser($user)->allows('view', $post)) {
            abort(403, 'You are not allowed to share this post.');
        }
    }

    private function createShareMessage(User $sharer, Post $post, Conversation $conversation, ?string $note): void
    {
        $dto = new SendMessageDTO(
            conversationId: $conversation->id,
            senderId:       $sharer->id,
            body:           $note ? trim($note) : null,
            type:           'post',
            sharedPostId:   $post->id,
        );

        // Reuses the full message pipeline (persist + broadcast to others).
        $this->chatService->sendMessage($dto);
    }

    private function uniqueToken(): string
    {
        do {
            $token = Str::random(40);
        } while (PostShare::where('share_token', $token)->exists());

        return $token;
    }
}
