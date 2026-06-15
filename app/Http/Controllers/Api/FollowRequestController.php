<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Resources\FollowRequestResource;
use App\Models\FollowRequest;
use App\Services\FriendshipService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class FollowRequestController extends Controller
{
    public function __construct(private readonly FriendshipService $friendship) {}

    /** Incoming pending requests for the authenticated user (inbox). */
    public function index(Request $request): JsonResponse
    {
        $requests = $this->friendship->incoming($request->user(), (int) $request->query('per_page', 20));

        return $this->paginated(FollowRequestResource::collection($requests->items()), $requests);
    }

    /** Outgoing pending requests (for cancel / "Requested" state). */
    public function outgoing(Request $request): JsonResponse
    {
        $requests = $this->friendship->outgoing($request->user(), (int) $request->query('per_page', 20));

        return $this->paginated(FollowRequestResource::collection($requests->items()), $requests);
    }

    /** Count of pending incoming requests (for the nav badge). */
    public function count(Request $request): JsonResponse
    {
        return response()->json(['count' => $this->friendship->pendingIncomingCount($request->user())]);
    }

    public function accept(Request $request, FollowRequest $followRequest): JsonResponse
    {
        $this->friendship->accept($request->user(), $followRequest);

        return response()->json(['message' => 'Request accepted. You are now friends.']);
    }

    public function reject(Request $request, FollowRequest $followRequest): JsonResponse
    {
        $this->friendship->reject($request->user(), $followRequest);

        return response()->json(['message' => 'Request rejected.']);
    }

    private function paginated($data, $paginator): JsonResponse
    {
        return response()->json([
            'data' => $data,
            'meta' => [
                'current_page' => $paginator->currentPage(),
                'last_page'    => $paginator->lastPage(),
                'per_page'     => $paginator->perPage(),
                'total'        => $paginator->total(),
                'has_more'     => $paginator->hasMorePages(),
            ],
        ]);
    }
}
