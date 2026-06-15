<?php

namespace App\Policies;

use App\Models\Post;
use App\Models\User;

class PostPolicy
{
    /**
     * View a post (and its comments/attachments): the owner, or a follower of
     * the owner. This is the single gate that also blocks direct URL access.
     */
    public function view(User $user, Post $post): bool
    {
        return $this->canSee($user, $post);
    }

    /** Comment on a post: same rule as viewing. */
    public function comment(User $user, Post $post): bool
    {
        return $this->canSee($user, $post);
    }

    /** Only the owner may update their post. */
    public function update(User $user, Post $post): bool
    {
        return $user->id === $post->user_id;
    }

    /** Only the owner may delete their post. */
    public function delete(User $user, Post $post): bool
    {
        return $user->id === $post->user_id;
    }

    private function canSee(User $user, Post $post): bool
    {
        if ($user->id === $post->user_id) {
            return true;
        }

        // The viewer must follow the post's author.
        return $user->isFollowing($post->user);
    }
}
