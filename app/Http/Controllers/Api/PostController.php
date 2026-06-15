<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\Post\StorePostRequest;
use App\Http\Requests\Post\UpdatePostRequest;
use App\Http\Resources\PostResource;
use App\Models\Post;
use App\Models\User;
use App\Services\PostService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class PostController extends Controller
{
    public function __construct(private readonly PostService $postService) {}

    /** Feed: followed users' posts + own, newest first (cursor paginated). */
    public function index(Request $request): JsonResponse
    {
        $feed = $this->postService->feed(
            $request->user(),
            (int) $request->query('per_page', 10)
        );

        return $this->cursorResponse(PostResource::collection($feed->items()), $feed);
    }

    /** Posts authored by a given user (follow-gated in the service). */
    public function userPosts(Request $request, User $user): JsonResponse
    {
        $posts = $this->postService->userPosts(
            $request->user(),
            $user,
            (int) $request->query('per_page', 10)
        );

        return $this->cursorResponse(PostResource::collection($posts->items()), $posts);
    }

    public function store(StorePostRequest $request): JsonResponse
    {
        $post = $this->postService->create(
            $request->user(),
            $request->input('content'),
            $request->file('attachments', [])
        );

        return response()->json(['post' => new PostResource($post)], 201);
    }

    public function show(Request $request, Post $post): JsonResponse
    {
        $this->authorize('view', $post);

        return response()->json([
            'post' => new PostResource($this->postService->show($post->id, $request->user()->id)),
        ]);
    }

    /** Toggle the authenticated user's like (followers-only visibility enforced). */
    public function toggleLike(Request $request, Post $post): JsonResponse
    {
        $this->authorize('view', $post);

        $result = $this->postService->toggleLike($request->user(), $post);

        return response()->json($result);
    }

    public function update(UpdatePostRequest $request, Post $post): JsonResponse
    {
        $this->authorize('update', $post);

        $updated = $this->postService->update($post, $request->input('content'));

        return response()->json(['post' => new PostResource($updated)]);
    }

    public function destroy(Request $request, Post $post): JsonResponse
    {
        $this->authorize('delete', $post);

        $this->postService->delete($post);

        return response()->json(['message' => 'Post deleted.']);
    }

    private function cursorResponse($data, $paginator): JsonResponse
    {
        return response()->json([
            'data'        => $data,
            'next_cursor' => $paginator->nextCursor()?->encode(),
            'per_page'    => $paginator->perPage(),
        ]);
    }
}
