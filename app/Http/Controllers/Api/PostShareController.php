<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\Post\SharePostRequest;
use App\Http\Resources\PostResource;
use App\Models\Post;
use App\Services\PostShareService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class PostShareController extends Controller
{
    public function __construct(private readonly PostShareService $shareService) {}

    /** Share a post to a chat, to users, or as a public link. */
    public function store(SharePostRequest $request, Post $post): JsonResponse
    {
        $user = $request->user();
        $note = $request->input('note');

        switch ($request->input('share_type')) {
            case 'chat':
                $this->shareService->shareToConversation($user, $post, (int) $request->input('conversation_id'), $note);
                return response()->json(['message' => 'Shared to chat.'], 201);

            case 'users':
                $count = $this->shareService->shareToUsers($user, $post, $request->input('user_ids', []), $note);
                return response()->json(['message' => "Shared with {$count} " . ($count === 1 ? 'person' : 'people') . '.', 'shared_count' => $count], 201);

            case 'link':
            default:
                $share = $this->shareService->generateLink($user, $post);
                return response()->json([
                    'share_token' => $share->share_token,
                    'url'         => rtrim(config('app.url'), '/') . "/post/{$share->share_token}/share",
                ], 201);
        }
    }

    /** Resolve a public share link (login required, privacy enforced). */
    public function show(Request $request, string $token): JsonResponse
    {
        $post = $this->shareService->resolveLink($request->user(), $token);

        return response()->json(['post' => new PostResource($post)]);
    }
}
