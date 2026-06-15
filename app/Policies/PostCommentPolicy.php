<?php

namespace App\Policies;

use App\Models\PostComment;
use App\Models\User;

class PostCommentPolicy
{
    /** Only the comment's author may update it. */
    public function update(User $user, PostComment $comment): bool
    {
        return $user->id === $comment->user_id;
    }

    /** Only the comment's author may delete it. */
    public function delete(User $user, PostComment $comment): bool
    {
        return $user->id === $comment->user_id;
    }
}
