<?php

namespace App\Services;

use App\Models\Status;
use App\Models\StatusView;
use App\Models\User;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;

class StatusService
{
    public function __construct(private readonly AttachmentService $attachments) {}

    /**
     * The set of user ids whose statuses $user may see:
     * followed users ∪ direct-conversation partners ∪ self.
     * Returned as a de-duplicated array including the user's own id.
     *
     * @return int[]
     */
    public function visibleUserIds(User $user): array
    {
        $following = $user->following()->pluck('users.id');

        // Direct (1-to-1) conversation partners: other participants of the
        // user's direct conversations.
        $directPartners = DB::table('conversation_participants as me')
            ->join('conversations', 'conversations.id', '=', 'me.conversation_id')
            ->join('conversation_participants as other', 'other.conversation_id', '=', 'me.conversation_id')
            ->where('me.user_id', $user->id)
            ->where('other.user_id', '!=', $user->id)
            ->where('conversations.type', 'direct')
            ->whereNull('conversations.deleted_at')
            ->pluck('other.user_id');

        return $following
            ->merge($directPartners)
            ->push($user->id)
            ->unique()
            ->values()
            ->all();
    }

    /**
     * Active status feed grouped by user. Each group: { user, statuses[],
     * has_unseen }. The user's own group is surfaced first, then groups with
     * unseen statuses, then the rest — newest activity first.
     *
     * @return array<int,array<string,mixed>>
     */
    public function feed(User $user): array
    {
        $visibleIds = $this->visibleUserIds($user);

        /** @var Collection<int,Status> $statuses */
        $statuses = Status::query()
            ->active()
            ->whereIn('user_id', $visibleIds)
            ->with(['user', 'views' => fn ($q) => $q->where('viewer_id', $user->id)])
            ->withCount('views')           // total views (exposed only to the owner)
            ->orderBy('created_at')        // chronological within a user's story
            ->get();

        $grouped = $statuses->groupBy('user_id')->map(function ($items) use ($user) {
            $owner = $items->first()->user;
            $hasUnseen = $items->contains(fn (Status $s) => $s->views->isEmpty());

            return [
                'user'         => $owner,
                'statuses'     => $items->values(),
                'has_unseen'   => $user->id === $owner->id ? false : $hasUnseen,
                'is_own'       => $user->id === $owner->id,
                'last_at'      => $items->max('created_at'),
            ];
        })->values();

        // Sort: own first, then unseen groups, then by latest activity.
        return $grouped->sortBy([
            fn ($a, $b) => ($b['is_own'] <=> $a['is_own']),
            fn ($a, $b) => ($b['has_unseen'] <=> $a['has_unseen']),
            fn ($a, $b) => ($b['last_at'] <=> $a['last_at']),
        ])->values()->all();
    }

    /**
     * Active statuses for a single user, if $viewer is allowed to see them.
     * Returns null when not authorized (caller maps to 403/404).
     *
     * @return Collection<int,Status>|null
     */
    public function forUser(User $viewer, User $owner): ?Collection
    {
        if (!in_array($owner->id, $this->visibleUserIds($viewer), true)) {
            return null;
        }

        return Status::query()
            ->active()
            ->where('user_id', $owner->id)
            ->with(['user', 'views' => fn ($q) => $q->where('viewer_id', $viewer->id)])
            ->withCount('views')
            ->orderBy('created_at')
            ->get();
    }

    /**
     * Create a status. Text/link → content required; image → media required.
     * Expiry is set to 24h from creation, enforced server-side.
     */
    public function create(User $user, string $type, ?string $content, ?UploadedFile $media, ?string $background): Status
    {
        $mediaPath = null;
        $disk = 'public';

        if ($type === 'image') {
            $stored = $this->attachments->storeForStatus($media, $user->id);
            $mediaPath = $stored['path'];
            $disk = $stored['disk'];
        }

        try {
            return DB::transaction(function () use ($user, $type, $content, $mediaPath, $disk, $background) {
                $status = Status::create([
                    'user_id'    => $user->id,
                    'type'       => $type,
                    'content'    => $content,
                    'media_path' => $mediaPath,
                    'disk'       => $disk,
                    'background' => $background,
                    'expires_at' => now()->addHours(24),
                ]);

                return $status->load('user');
            });
        } catch (\Throwable $e) {
            if ($mediaPath) {
                Storage::disk($disk)->delete($mediaPath);
            }
            throw $e;
        }
    }

    /**
     * Record that $viewer has seen $status (idempotent). The viewer must be
     * authorized to see the owner's statuses, and the status must be active.
     */
    public function markViewed(User $viewer, Status $status): void
    {
        if ($status->isExpired()) {
            abort(404, 'This status has expired.');
        }
        if (!in_array($status->user_id, $this->visibleUserIds($viewer), true)) {
            abort(403, 'You are not allowed to view this status.');
        }
        if ($viewer->id === $status->user_id) {
            return; // don't record self-views
        }

        StatusView::firstOrCreate(
            ['status_id' => $status->id, 'viewer_id' => $viewer->id],
            ['viewed_at' => now()]
        );
    }

    /**
     * Paginated viewer list for a status — OWNER ONLY. Returns StatusView rows
     * with the viewer user eager-loaded, newest view first. Aborts 403 for
     * anyone who isn't the owner (blocks direct-URL access to analytics).
     */
    public function viewers(User $requester, Status $status, ?string $search = null, int $perPage = 20)
    {
        if ($status->user_id !== $requester->id) {
            abort(403, 'Only the owner can see who viewed this status.');
        }

        return $status->views()
            ->with('viewer:id,name,username,avatar')
            ->when($search, function ($q) use ($search) {
                $q->whereHas('viewer', function ($vq) use ($search) {
                    $vq->where('name', 'like', "%{$search}%")
                       ->orWhere('username', 'like', "%{$search}%");
                });
            })
            ->latest('viewed_at')
            ->paginate($perPage);
    }

    /** Total view count for a status (owner-only). */
    public function viewCount(User $requester, Status $status): int
    {
        if ($status->user_id !== $requester->id) {
            abort(403, 'Only the owner can see view analytics.');
        }

        return $status->views()->count();
    }

    public function delete(Status $status): void
    {
        if ($status->media_path) {
            Storage::disk($status->disk)->delete($status->media_path);
        }
        $status->views()->delete();
        $status->delete();
    }

    /** Hard-delete expired statuses and their media. Used by the scheduler. */
    public function purgeExpired(): int
    {
        $expired = Status::where('expires_at', '<=', now())->get();
        foreach ($expired as $status) {
            if ($status->media_path) {
                Storage::disk($status->disk)->delete($status->media_path);
            }
            $status->views()->delete();
            $status->delete();
        }

        return $expired->count();
    }
}
