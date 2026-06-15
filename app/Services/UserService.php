<?php

namespace App\Services;

use App\Exceptions\InvalidActionException;
use App\Exceptions\UserBlockedException;
use App\Models\User;
use App\Repositories\Contracts\UserRepositoryInterface;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;

class UserService
{
    public function __construct(
        private readonly UserRepositoryInterface $userRepository
    ) {}

    public function listUsers(?string $search, int $perPage, ?int $excludeId = null): LengthAwarePaginator
    {
        return $this->userRepository->paginate($perPage, $search, $excludeId);
    }

    public function updateProfile(User $user, array $data): User
    {
        $user->update(array_filter($data, fn ($v) => !is_null($v)));
        return $user->fresh();
    }

    public function uploadAvatar(User $user, UploadedFile $file): User
    {
        // Delete old avatar
        if ($user->avatar) {
            Storage::disk('public')->delete($user->avatar);
        }

        $path = $file->store('avatars', 'public');

        $user->update(['avatar' => $path]);

        return $user->fresh();
    }

    public function followUser(User $follower, User $target): void
    {
        if ($follower->id === $target->id) {
            throw new InvalidActionException('You cannot follow yourself.');
        }

        if ($follower->hasBlocked($target) || $target->hasBlocked($follower)) {
            throw new UserBlockedException();
        }

        // insertOrIgnore handles idempotent follows
        DB::table('followers')->insertOrIgnore([
            'follower_id'  => $follower->id,
            'following_id' => $target->id,
            'created_at'   => now(),
        ]);
    }

    public function unfollowUser(User $follower, User $target): void
    {
        if ($follower->id === $target->id) {
            throw new InvalidActionException('You cannot unfollow yourself.');
        }

        // Idempotent: deleting a non-existent follow row simply affects 0 rows,
        // so unfollowing someone you don't follow is a safe no-op.
        DB::table('followers')
            ->where('follower_id', $follower->id)
            ->where('following_id', $target->id)
            ->delete();
    }

    /**
     * Remove a friendship entirely: drop both friendship rows, both mutual
     * follow rows, and any leftover follow_requests between the two users.
     */
    public function unfriend(User $a, User $b): void
    {
        DB::transaction(function () use ($a, $b) {
            DB::table('friendships')
                ->whereIn('user_id', [$a->id, $b->id])
                ->whereIn('friend_id', [$a->id, $b->id])
                ->delete();

            DB::table('followers')
                ->whereIn('follower_id', [$a->id, $b->id])
                ->whereIn('following_id', [$a->id, $b->id])
                ->delete();

            DB::table('follow_requests')
                ->whereIn('sender_id', [$a->id, $b->id])
                ->whereIn('receiver_id', [$a->id, $b->id])
                ->delete();
        });
    }

    public function blockUser(User $blocker, User $target): void
    {
        if ($blocker->id === $target->id) {
            throw new InvalidActionException('You cannot block yourself.');
        }

        DB::transaction(function () use ($blocker, $target) {
            DB::table('blocked_users')->insertOrIgnore([
                'blocker_id' => $blocker->id,
                'blocked_id' => $target->id,
                'created_at' => now(),
            ]);

            // Unfollow both directions when blocked
            DB::table('followers')
                ->where(fn ($q) => $q->where('follower_id', $blocker->id)->where('following_id', $target->id))
                ->orWhere(fn ($q) => $q->where('follower_id', $target->id)->where('following_id', $blocker->id))
                ->delete();
        });
    }

    public function unblockUser(User $blocker, User $target): void
    {
        DB::table('blocked_users')
            ->where('blocker_id', $blocker->id)
            ->where('blocked_id', $target->id)
            ->delete();
    }

    public function getFollowers(User $user, int $perPage = 15): LengthAwarePaginator
    {
        return $this->userRepository->getFollowers($user, $perPage);
    }

    public function getFollowing(User $user, int $perPage = 15): LengthAwarePaginator
    {
        return $this->userRepository->getFollowing($user, $perPage);
    }

    public function getMyFollowing(User $user, ?string $search = null, int $perPage = 15): LengthAwarePaginator
    {
        return $this->userRepository->getMyFollowing($user, $search, $perPage);
    }
}
