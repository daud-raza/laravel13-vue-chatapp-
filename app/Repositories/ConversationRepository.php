<?php

namespace App\Repositories;

use App\Models\Conversation;
use App\Models\User;
use App\Repositories\Contracts\ConversationRepositoryInterface;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Support\Facades\DB;

class ConversationRepository implements ConversationRepositoryInterface
{
    public function findById(int $id): ?Conversation
    {
        return Conversation::with(['participants', 'latestMessage.sender'])
            ->withCount('participants')
            ->find($id);
    }

    public function findDirectConversation(int $userAId, int $userBId): ?Conversation
    {
        // Find a conversation that has BOTH users as participants
        return Conversation::where('type', 'direct')
            ->whereHas('participants', fn ($q) => $q->where('user_id', $userAId))
            ->whereHas('participants', fn ($q) => $q->where('user_id', $userBId))
            ->first();
    }

    public function getUserConversations(User $user, int $perPage = 20): LengthAwarePaginator
    {
        return Conversation::whereHas('participants', fn ($q) => $q->where('user_id', $user->id))
            ->with([
                'participants' => fn ($q) => $q->where('user_id', '!=', $user->id),
                'latestMessage.sender',
            ])
            ->orderByDesc('last_message_at')
            ->paginate($perPage);
    }

    public function create(int $createdBy, int $participantId): Conversation
    {
        return DB::transaction(function () use ($createdBy, $participantId) {
            $conversation = Conversation::create([
                'type'       => 'direct',
                'created_by' => $createdBy,
            ]);

            $conversation->participants()->attach([
                $createdBy     => ['joined_at' => now()],
                $participantId => ['joined_at' => now()],
            ]);

            return $conversation->load(['participants', 'latestMessage']);
        });
    }

    // ─── Groups ──────────────────────────────────────────────────────────────

    public function createGroup(int $createdBy, array $attributes, array $memberIds): Conversation
    {
        return DB::transaction(function () use ($createdBy, $attributes, $memberIds) {
            $group = Conversation::create([
                'type'        => 'group',
                'name'        => $attributes['name'],
                'description' => $attributes['description'] ?? null,
                'avatar'      => $attributes['avatar'] ?? null,
                'created_by'  => $createdBy,
            ]);

            // Creator joins as admin; the rest as regular members. Dedupe and
            // make sure the creator is never double-attached.
            $now    = now();
            $attach = [$createdBy => ['joined_at' => $now, 'is_admin' => true]];

            foreach (array_unique($memberIds) as $id) {
                if ($id !== $createdBy) {
                    $attach[$id] = ['joined_at' => $now, 'is_admin' => false];
                }
            }

            $group->participants()->attach($attach);

            return $group->load(['participants', 'latestMessage.sender']);
        });
    }

    public function getUserGroups(User $user, ?string $search, int $perPage = 20): LengthAwarePaginator
    {
        return Conversation::where('type', 'group')
            ->whereHas('participants', fn ($q) => $q->where('user_id', $user->id))
            ->when($search, fn ($q) => $q->where('name', 'like', "%{$search}%"))
            ->withCount('participants')
            ->with(['participants', 'latestMessage.sender'])
            ->orderByDesc('last_message_at')
            ->orderByDesc('created_at')
            ->paginate($perPage)
            ->withQueryString();
    }

    /**
     * Attach members, skipping anyone already in the group. Returns the list of
     * user ids actually added (idempotent — duplicates are ignored).
     */
    public function addMembers(Conversation $group, array $userIds): array
    {
        $existing = $group->participants()->pluck('user_id')->all();
        $toAdd    = array_values(array_diff(array_unique($userIds), $existing));

        if (empty($toAdd)) {
            return [];
        }

        $now    = now();
        $attach = [];
        foreach ($toAdd as $id) {
            $attach[$id] = ['joined_at' => $now, 'is_admin' => false];
        }

        $group->participants()->attach($attach);

        return $toAdd;
    }

    /**
     * Detach members. Returns the list of user ids actually removed.
     */
    public function removeMembers(Conversation $group, array $userIds): array
    {
        $existing = $group->participants()->pluck('user_id')->all();
        $toRemove = array_values(array_intersect(array_unique($userIds), $existing));

        if (empty($toRemove)) {
            return [];
        }

        $group->participants()->detach($toRemove);

        return $toRemove;
    }
}
