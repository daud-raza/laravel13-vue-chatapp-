<?php

namespace App\Services;

use App\Exceptions\InvalidActionException;
use App\Exceptions\UserBlockedException;
use App\Models\FollowRequest;
use App\Models\Friendship;
use App\Models\User;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Support\Facades\DB;

class FriendshipService
{
    /**
     * Send a follow request from $sender to $target. Idempotent-ish: re-sending
     * when a pending request already exists is a no-op; blocked / self / already
     * -friends cases throw. Returns the request row.
     */
    public function sendRequest(User $sender, User $target): FollowRequest
    {
        if ($sender->id === $target->id) {
            throw new InvalidActionException('You cannot send a request to yourself.');
        }
        if ($sender->hasBlocked($target) || $target->hasBlocked($sender)) {
            throw new UserBlockedException();
        }
        if ($sender->isFriend($target)) {
            throw new InvalidActionException('You are already friends.');
        }

        // If the OTHER user already sent ME a pending request, accept it instead
        // of creating a competing one (mutual intent → instant friendship).
        $incoming = FollowRequest::where('sender_id', $target->id)
            ->where('receiver_id', $sender->id)
            ->where('status', 'pending')
            ->first();
        if ($incoming) {
            $this->accept($sender, $incoming);
            return $incoming->fresh();
        }

        // Create (or revive) the request. updateOrCreate keeps the unique pair
        // constraint happy and resets a previously rejected request to pending.
        return FollowRequest::updateOrCreate(
            ['sender_id' => $sender->id, 'receiver_id' => $target->id],
            ['status' => 'pending']
        );
    }

    /** Sender cancels their own pending request. */
    public function cancelRequest(User $sender, User $target): void
    {
        FollowRequest::where('sender_id', $sender->id)
            ->where('receiver_id', $target->id)
            ->where('status', 'pending')
            ->delete();
    }

    /**
     * Receiver accepts a request → create the mutual friendship. Wrapped in a
     * transaction with a row lock to be safe against simultaneous accept/reject
     * and double-accept races.
     */
    public function accept(User $receiver, FollowRequest $request): void
    {
        if ($request->receiver_id !== $receiver->id) {
            abort(403, 'You can only respond to your own requests.');
        }

        DB::transaction(function () use ($request) {
            // Re-read under lock; if already processed, do nothing.
            $fresh = FollowRequest::where('id', $request->id)->lockForUpdate()->first();
            if (!$fresh || $fresh->status !== 'pending') {
                return;
            }

            $a = $fresh->sender_id;
            $b = $fresh->receiver_id;

            // Friendship = mutual follow, so existing follower-based features
            // (posts/status/feeds) keep working. Write both directions.
            DB::table('followers')->insertOrIgnore([
                ['follower_id' => $a, 'following_id' => $b, 'created_at' => now()],
                ['follower_id' => $b, 'following_id' => $a, 'created_at' => now()],
            ]);

            // Friendship rows (both directions for O(1) lookup either way).
            Friendship::insertOrIgnore([
                ['user_id' => $a, 'friend_id' => $b, 'created_at' => now(), 'updated_at' => now()],
                ['user_id' => $b, 'friend_id' => $a, 'created_at' => now(), 'updated_at' => now()],
            ]);

            $fresh->update(['status' => 'accepted']);
        });
    }

    /** Receiver rejects a request → delete it (no connection created). */
    public function reject(User $receiver, FollowRequest $request): void
    {
        if ($request->receiver_id !== $receiver->id) {
            abort(403, 'You can only respond to your own requests.');
        }

        DB::transaction(function () use ($request) {
            $fresh = FollowRequest::where('id', $request->id)->lockForUpdate()->first();
            if ($fresh && $fresh->status === 'pending') {
                $fresh->delete();
            }
        });
    }

    /** Paginated incoming pending requests for the receiver inbox. */
    public function incoming(User $user, int $perPage = 20): LengthAwarePaginator
    {
        return FollowRequest::where('receiver_id', $user->id)
            ->where('status', 'pending')
            ->with('sender')
            ->latest()
            ->paginate($perPage);
    }

    /** Outgoing pending requests (for "Requested" button state / cancel). */
    public function outgoing(User $user, int $perPage = 20): LengthAwarePaginator
    {
        return FollowRequest::where('sender_id', $user->id)
            ->where('status', 'pending')
            ->with('receiver')
            ->latest()
            ->paginate($perPage);
    }

    public function pendingIncomingCount(User $user): int
    {
        return FollowRequest::where('receiver_id', $user->id)->where('status', 'pending')->count();
    }

    /**
     * Relationship status of $other relative to $user, for UI buttons:
     * 'self' | 'friends' | 'request_sent' | 'request_received' | 'none'.
     */
    public function statusWith(User $user, User $other): string
    {
        if ($user->id === $other->id) {
            return 'self';
        }
        if ($user->isFriend($other)) {
            return 'friends';
        }
        if (FollowRequest::where('sender_id', $user->id)->where('receiver_id', $other->id)->where('status', 'pending')->exists()) {
            return 'request_sent';
        }
        if (FollowRequest::where('sender_id', $other->id)->where('receiver_id', $user->id)->where('status', 'pending')->exists()) {
            return 'request_received';
        }
        return 'none';
    }
}
