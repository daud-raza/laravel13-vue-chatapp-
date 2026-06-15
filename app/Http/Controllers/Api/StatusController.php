<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\Status\StoreStatusRequest;
use App\Http\Resources\StatusResource;
use App\Http\Resources\StatusViewResource;
use App\Http\Resources\UserResource;
use App\Models\Status;
use App\Models\User;
use App\Services\StatusService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class StatusController extends Controller
{
    public function __construct(private readonly StatusService $statusService) {}

    /** Grouped active status feed (own + followed + chat contacts). */
    public function index(Request $request): JsonResponse
    {
        $groups = $this->statusService->feed($request->user());

        return response()->json([
            'data' => array_map(fn ($g) => [
                'user'       => new UserResource($g['user']),
                'has_unseen' => $g['has_unseen'],
                'is_own'     => $g['is_own'],
                'statuses'   => StatusResource::collection($g['statuses']),
            ], $groups),
        ]);
    }

    /** Active statuses for a specific user (visibility-gated). */
    public function userStatuses(Request $request, User $user): JsonResponse
    {
        $statuses = $this->statusService->forUser($request->user(), $user);

        if ($statuses === null) {
            abort(403, 'You are not allowed to view this user\'s status.');
        }

        return response()->json([
            'data' => StatusResource::collection($statuses),
            'user' => new UserResource($user),
        ]);
    }

    public function store(StoreStatusRequest $request): JsonResponse
    {
        $status = $this->statusService->create(
            $request->user(),
            $request->input('type'),
            $request->input('content'),
            $request->file('media'),
            $request->input('background'),
        );

        return response()->json(['status' => new StatusResource($status)], 201);
    }

    public function markViewed(Request $request, Status $status): JsonResponse
    {
        $this->statusService->markViewed($request->user(), $status);

        return response()->json(['message' => 'Marked as viewed.']);
    }

    /** Owner-only paginated viewer list + total count for a status. */
    public function viewers(Request $request, Status $status): JsonResponse
    {
        $views = $this->statusService->viewers(
            $request->user(),
            $status,
            $request->query('search'),
            (int) $request->query('per_page', 20)
        );

        return response()->json([
            'data'  => StatusViewResource::collection($views->items()),
            'count' => $views->total(),
            'meta'  => [
                'current_page' => $views->currentPage(),
                'last_page'    => $views->lastPage(),
                'per_page'     => $views->perPage(),
                'total'        => $views->total(),
                'has_more'     => $views->hasMorePages(),
            ],
        ]);
    }

    public function destroy(Request $request, Status $status): JsonResponse
    {
        // Owner-only delete.
        if ($status->user_id !== $request->user()->id) {
            abort(403, 'You can only delete your own status.');
        }

        $this->statusService->delete($status);

        return response()->json(['message' => 'Status deleted.']);
    }
}
