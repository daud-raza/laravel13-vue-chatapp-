<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Resources\SharedAttachmentResource;
use App\Services\SharedMediaService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class SharedMediaController extends Controller
{
    public function __construct(private readonly SharedMediaService $sharedMedia) {}

    public function images(Request $request, int $conversation): JsonResponse
    {
        $paginator = $this->sharedMedia->images(
            $conversation,
            $request->user(),
            (int) $request->query('per_page', 24)
        );

        return $this->paginated(SharedAttachmentResource::collection($paginator->items()), $paginator);
    }

    public function documents(Request $request, int $conversation): JsonResponse
    {
        $paginator = $this->sharedMedia->documents(
            $conversation,
            $request->user(),
            (int) $request->query('per_page', 24)
        );

        return $this->paginated(SharedAttachmentResource::collection($paginator->items()), $paginator);
    }

    public function links(Request $request, int $conversation): JsonResponse
    {
        $result = $this->sharedMedia->links(
            $conversation,
            $request->user(),
            (int) $request->query('per_page', 30),
            (int) $request->query('page', 1)
        );

        return response()->json([
            'data' => $result['data']->map(fn ($link) => [
                'url'       => $link['url'],
                'message_id' => $link['message_id'],
                'shared_at' => $link['shared_at']?->toIso8601String(),
                'sender'    => $link['sender'] ? [
                    'id'         => $link['sender']->id,
                    'name'       => $link['sender']->name,
                    'username'   => $link['sender']->username,
                    'avatar_url' => $link['sender']->avatar_url,
                ] : null,
            ])->values(),
            'meta' => $result['meta'],
        ]);
    }

    /**
     * Standardized paginated JSON envelope for LengthAwarePaginator results.
     */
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
