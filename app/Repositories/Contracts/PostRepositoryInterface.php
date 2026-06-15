<?php

namespace App\Repositories\Contracts;

use App\Models\Post;
use App\Models\User;
use Illuminate\Contracts\Pagination\CursorPaginator;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;

interface PostRepositoryInterface
{
    /** Feed: posts by users the given user follows, plus their own. */
    public function feed(User $user, int $perPage = 10): CursorPaginator;

    /** Posts authored by a specific user. */
    public function byUser(int $authorId, int $perPage = 10, ?int $viewerId = null): CursorPaginator;

    public function findById(int $id, ?int $viewerId = null): ?Post;

    /** @param array<int,array<string,mixed>> $attachments */
    public function create(int $userId, ?string $content, array $attachments = []): Post;

    public function comments(int $postId, int $perPage = 15): LengthAwarePaginator;
}
