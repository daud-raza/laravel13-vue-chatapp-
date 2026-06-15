<?php

namespace App\Services;

use App\Models\Post;
use App\Models\PostComment;
use App\Models\User;
use App\Repositories\Contracts\PostRepositoryInterface;
use Illuminate\Contracts\Pagination\CursorPaginator;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Support\Facades\Storage;

class PostService
{
    public function __construct(
        private readonly PostRepositoryInterface $posts,
        private readonly AttachmentService $attachments,
    ) {}

    public function feed(User $user, int $perPage = 10): CursorPaginator
    {
        return $this->posts->feed($user, $perPage);
    }

    /**
     * Posts authored by $author, visible to $viewer only if $viewer follows
     * $author or is the author. Aborts 403 otherwise (covers profile + URL access).
     */
    public function userPosts(User $viewer, User $author, int $perPage = 10): CursorPaginator
    {
        if ($viewer->id !== $author->id && !$viewer->isFollowing($author)) {
            abort(403, 'You must follow this user to view their posts.');
        }

        return $this->posts->byUser($author->id, $perPage);
    }

    /**
     * Create a post. Files are stored before the DB transaction; on failure the
     * stored files are rolled back so nothing is orphaned.
     *
     * @param array<int,\Illuminate\Http\UploadedFile> $files
     */
    public function create(User $user, ?string $content, array $files = []): Post
    {
        $stored = [];
        foreach ($files as $file) {
            $stored[] = $this->attachments->storeForPost($file, $user->id);
        }

        try {
            return $this->posts->create($user->id, $content, $stored);
        } catch (\Throwable $e) {
            $this->attachments->rollbackPosts($stored);
            throw $e;
        }
    }

    /**
     * Show a single post — caller must have already authorized via PostPolicy.
     */
    public function show(int $postId): ?Post
    {
        return $this->posts->findById($postId);
    }

    public function update(Post $post, ?string $content): Post
    {
        $post->update(['content' => $content]);

        return $post->fresh(['user', 'attachments'])->loadCount('comments');
    }

    /**
     * Soft-delete a post and remove its attachment files from disk.
     */
    public function delete(Post $post): void
    {
        foreach ($post->attachments as $attachment) {
            Storage::disk($attachment->disk)->delete($attachment->file_path);
        }
        $post->attachments()->delete();
        $post->delete();
    }

    // ─── Comments ───────────────────────────────────────────────────────────────

    public function comments(int $postId, int $perPage = 15): LengthAwarePaginator
    {
        return $this->posts->comments($postId, $perPage);
    }

    public function addComment(User $user, Post $post, string $comment): PostComment
    {
        $created = PostComment::create([
            'post_id' => $post->id,
            'user_id' => $user->id,
            'comment' => $comment,
        ]);

        return $created->load('user');
    }

    public function updateComment(PostComment $comment, string $text): PostComment
    {
        $comment->update(['comment' => $text]);

        return $comment->fresh('user');
    }

    public function deleteComment(PostComment $comment): void
    {
        $comment->delete();
    }
}
