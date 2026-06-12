<?php

namespace App\Services;

use App\Events\GroupUpdated;
use App\Exceptions\ConversationNotFoundException;
use App\Exceptions\InvalidActionException;
use App\Models\Conversation;
use App\Models\User;
use App\Repositories\Contracts\ConversationRepositoryInterface;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;

class GroupService
{
    public function __construct(
        private readonly ConversationRepositoryInterface $conversationRepository,
    ) {}

    public function listUserGroups(User $user, ?string $search, int $perPage = 20): LengthAwarePaginator
    {
        return $this->conversationRepository->getUserGroups($user, $search, $perPage);
    }

    /**
     * Fetch a group the user belongs to, or throw 404. Loads member count.
     */
    public function getGroup(int $id, User $user): Conversation
    {
        $group = Conversation::where('type', 'group')
            ->with(['participants', 'creator', 'latestMessage.sender'])
            ->withCount('participants')
            ->find($id);

        if (!$group || !$group->hasParticipant($user->id)) {
            throw new ConversationNotFoundException('Group not found.');
        }

        return $group;
    }

    public function createGroup(User $creator, array $data, array $memberIds, ?UploadedFile $photo = null): Conversation
    {
        // Only real, non-deleted users can be added. exists:users in the request
        // already filters soft-deleted accounts (default scope), but we re-check
        // here so the service is safe regardless of caller.
        $validIds = User::whereIn('id', $memberIds)->pluck('id')->all();

        $attributes = [
            'name'        => trim($data['name']),
            'description' => isset($data['description']) ? trim($data['description']) : null,
            'avatar'      => $photo ? $photo->store('group-avatars', 'public') : null,
        ];

        try {
            return $this->conversationRepository->createGroup($creator->id, $attributes, $validIds);
        } catch (\Throwable $e) {
            // Roll back the just-stored photo if the DB transaction failed.
            if (!empty($attributes['avatar'])) {
                Storage::disk('public')->delete($attributes['avatar']);
            }
            throw $e;
        }
    }

    public function updateGroup(Conversation $group, array $data): Conversation
    {
        $update = [];
        if (array_key_exists('name', $data) && $data['name'] !== null) {
            $update['name'] = trim($data['name']);
        }
        if (array_key_exists('description', $data)) {
            $update['description'] = $data['description'] !== null ? trim($data['description']) : null;
        }

        if (!empty($update)) {
            $group->update($update);
        }

        $this->broadcastChange($group->id, 'updated', [
            'name'        => $group->name,
            'description' => $group->description,
        ]);

        return $group->fresh(['participants', 'creator'])->loadCount('participants');
    }

    public function updatePhoto(Conversation $group, UploadedFile $photo): Conversation
    {
        if ($group->avatar) {
            Storage::disk('public')->delete($group->avatar);
        }

        $group->update(['avatar' => $photo->store('group-avatars', 'public')]);

        $this->broadcastChange($group->id, 'updated', ['avatar_url' => $group->avatar_url]);

        return $group->fresh(['participants', 'creator'])->loadCount('participants');
    }

    public function deletePhoto(Conversation $group): Conversation
    {
        if ($group->avatar) {
            Storage::disk('public')->delete($group->avatar);
            $group->update(['avatar' => null]);
            $this->broadcastChange($group->id, 'updated', ['avatar_url' => null]);
        }

        return $group->fresh(['participants', 'creator'])->loadCount('participants');
    }

    public function addMembers(Conversation $group, array $userIds): array
    {
        $added = $this->conversationRepository->addMembers($group, $userIds);

        if (!empty($added)) {
            $this->broadcastChange($group->id, 'members_added', ['user_ids' => $added]);
        }

        return $added;
    }

    public function removeMembers(Conversation $group, array $userIds): array
    {
        // The admin/creator cannot be removed through this path; that would
        // orphan the group. Removing yourself is "leave group" (separate).
        $protected = $group->participants()->wherePivot('is_admin', true)->pluck('user_id')->all();
        $requested = array_diff(array_unique($userIds), $protected);

        if (count($requested) !== count(array_unique($userIds))) {
            throw new InvalidActionException('Group admins cannot be removed.');
        }

        $removed = $this->conversationRepository->removeMembers($group, $requested);

        if (!empty($removed)) {
            $this->broadcastChange($group->id, 'members_removed', ['user_ids' => $removed]);
        }

        return $removed;
    }

    /**
     * Soft-delete the group and its messages inside a transaction, and remove
     * all stored media (group photo + per-user wallpapers). Memberships are
     * detached so the pivot doesn't keep stale rows.
     */
    public function deleteGroup(Conversation $group): void
    {
        $avatar     = $group->avatar;
        $wallpapers = $group->participants()
            ->get()
            ->pluck('pivot.wallpaper')
            ->filter(fn ($w) => $w && str_starts_with($w, 'wallpapers/'))
            ->all();

        DB::transaction(function () use ($group) {
            // Soft-delete messages (model uses SoftDeletes), then detach members
            // and soft-delete the group itself.
            $group->messages()->delete();
            $group->participants()->detach();
            $group->delete();
        });

        // File cleanup after the transaction commits (filesystem isn't
        // transactional — only delete once the DB change is durable).
        if ($avatar) {
            Storage::disk('public')->delete($avatar);
        }
        foreach ($wallpapers as $path) {
            Storage::disk('public')->delete($path);
        }

        $this->broadcastChange($group->id, 'deleted');
    }

    private function broadcastChange(int $conversationId, string $action, array $payload = []): void
    {
        try {
            broadcast(new GroupUpdated($conversationId, $action, $payload))->toOthers();
        } catch (\Throwable) {
            // Reverb not running — real-time sync silently skipped.
        }
    }
}
