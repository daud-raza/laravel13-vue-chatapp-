<?php

namespace App\Policies;

use App\Models\Conversation;
use App\Models\User;

class ConversationPolicy
{
    public function view(User $user, Conversation $conversation): bool
    {
        return $conversation->hasParticipant($user->id);
    }

    public function sendMessage(User $user, Conversation $conversation): bool
    {
        return $conversation->hasParticipant($user->id);
    }

    // ─── Group abilities ─────────────────────────────────────────────────────

    /**
     * View a group's details — any member may.
     */
    public function viewGroup(User $user, Conversation $conversation): bool
    {
        return $conversation->isGroup() && $conversation->hasParticipant($user->id);
    }

    /**
     * Manage a group (edit, photo, add/remove members, delete) — admins only.
     */
    public function manageGroup(User $user, Conversation $conversation): bool
    {
        return $conversation->isGroup() && $conversation->isAdmin($user->id);
    }
}
