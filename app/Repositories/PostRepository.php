<?php

namespace App\Repositories;

use App\Models\Post;
use App\Models\PostComment;
use App\Models\User;
use App\Repositories\Contracts\PostRepositoryInterface;
use Illuminate\Contracts\Pagination\CursorPaginator;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Support\Facades\DB;

class PostRepository implements PostRepositoryInterface
{
    /**
     * Feed = posts authored by anyone the user follows, plus the user's own.
     * Eager-loads author, attachments, and a comments count to avoid N+1.
     */
    public function feed(User $user, int $perPage = 10): CursorPaginator
    {
        // IDs the user follows (subquery keeps it index-friendly and bounded).
        $followingIds = $user->following()->pluck('users.id')->all();
        $authorIds = array_merge($followingIds, [$user->id]);

        return Post::query()
            ->whereIn('user_id', $authorIds)
            ->with(['user', 'attachments'])
            ->withCount(['comments', 'likes'])
            ->withCount(['likes as liked_by_me' => fn ($q) => $q->where('user_id', $user->id)])
            ->latest()
            ->cursorPaginate($perPage);
    }

    public function byUser(int $authorId, int $perPage = 10, ?int $viewerId = null): CursorPaginator
    {
        return Post::query()
            ->where('user_id', $authorId)
            ->with(['user', 'attachments'])
            ->withCount(['comments', 'likes'])
            ->withCount(['likes as liked_by_me' => fn ($q) => $q->where('user_id', $viewerId ?? 0)])
            ->latest()
            ->cursorPaginate($perPage);
    }

    public function findById(int $id, ?int $viewerId = null): ?Post
    {
        return Post::with(['user', 'attachments'])
            ->withCount(['comments', 'likes'])
            ->withCount(['likes as liked_by_me' => fn ($q) => $q->where('user_id', $viewerId ?? 0)])
            ->find($id);
    }

    public function create(int $userId, ?string $content, array $attachments = []): Post
    {
        return DB::transaction(function () use ($userId, $content, $attachments) {
            $post = Post::create([
                'user_id' => $userId,
                'content' => $content,
            ]);

            if (!empty($attachments)) {
                $post->attachments()->createMany($attachments);
            }

            // Fresh post: 0 likes, not liked by the author yet.
            $post->likes_count = 0;
            $post->liked_by_me = 0;

            return $post->load(['user', 'attachments'])->loadCount('comments');
        });
    }

    public function comments(int $postId, int $perPage = 15): LengthAwarePaginator
    {
        return PostComment::query()
            ->where('post_id', $postId)
            ->with('user')
            ->latest()
            ->paginate($perPage);
    }
}
