<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\Post\StoreCommentRequest;
use App\Http\Resources\PostCommentResource;
use App\Models\Post;
use App\Models\PostComment;
use App\Services\PostService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class PostCommentController extends Controller
{
    public function __construct(private readonly PostService $postService) {}

    /** List a post's comments — viewer must be able to view the post. */
    public function index(Request $request, Post $post): JsonResponse
    {
        $this->authorize('view', $post);

        $comments = $this->postService->comments(
            $post->id,
            (int) $request->query('per_page', 15)
        );

        return response()->json([
            'data' => PostCommentResource::collection($comments->items()),
            'meta' => [
                'current_page' => $comments->currentPage(),
                'last_page'    => $comments->lastPage(),
                'per_page'     => $comments->perPage(),
                'total'        => $comments->total(),
                'has_more'     => $comments->hasMorePages(),
            ],
        ]);
    }

    /** Add a comment — only followers (or the owner) may comment. */
    public function store(StoreCommentRequest $request, Post $post): JsonResponse
    {
        $this->authorize('comment', $post);

        $comment = $this->postService->addComment(
            $request->user(),
            $post,
            $request->input('comment')
        );

        return response()->json(['comment' => new PostCommentResource($comment)], 201);
    }

    public function update(StoreCommentRequest $request, PostComment $comment): JsonResponse
    {
        $this->authorize('update', $comment);

        $updated = $this->postService->updateComment($comment, $request->input('comment'));

        return response()->json(['comment' => new PostCommentResource($updated)]);
    }

    public function destroy(Request $request, PostComment $comment): JsonResponse
    {
        $this->authorize('delete', $comment);

        $this->postService->deleteComment($comment);

        return response()->json(['message' => 'Comment deleted.']);
    }
}
