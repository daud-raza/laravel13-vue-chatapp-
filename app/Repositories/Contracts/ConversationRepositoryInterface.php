<?php

namespace App\Repositories\Contracts;

use App\Models\Conversation;
use App\Models\User;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;

interface ConversationRepositoryInterface
{
    public function findById(int $id): ?Conversation;
    public function findDirectConversation(int $userAId, int $userBId): ?Conversation;
    public function getUserConversations(User $user, int $perPage = 20): LengthAwarePaginator;
    public function create(int $createdBy, int $participantId): Conversation;

    // ─── Groups ────────────────────────────────────────────────────────────
    public function createGroup(int $createdBy, array $attributes, array $memberIds): Conversation;
    public function getUserGroups(User $user, ?string $search, int $perPage = 20): LengthAwarePaginator;
    public function addMembers(Conversation $group, array $userIds): array;
    public function removeMembers(Conversation $group, array $userIds): array;
}
