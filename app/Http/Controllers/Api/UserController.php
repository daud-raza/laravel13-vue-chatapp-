<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Resources\UserResource;
use App\Models\User;
use App\Services\UserService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class UserController extends Controller
{
    public function __construct(private readonly UserService $userService) {}

    public function index(Request $request): JsonResponse
    {
        $users = $this->userService->listUsers(
            search:    $request->query('search'),
            perPage:   (int) $request->query('per_page', 15),
            excludeId: $request->user()->id,
        );

        return response()->json(UserResource::collection($users)->response()->getData(true));
    }

    public function show(Request $request, User $user): JsonResponse
    {
        $user->loadCount(['followers', 'following']);
        $user->is_following = $request->user()->isFollowing($user);
        $user->is_blocked   = $request->user()->hasBlocked($user);

        return response()->json(['user' => new UserResource($user)]);
    }

    public function follow(Request $request, User $user): JsonResponse
    {
        $this->userService->followUser($request->user(), $user);

        return response()->json(['message' => "You are now following {$user->name}."]);
    }

    public function unfollow(Request $request, User $user): JsonResponse
    {
        $this->userService->unfollowUser($request->user(), $user);

        return response()->json(['message' => "You unfollowed {$user->name}."]);
    }

    public function followers(Request $request, User $user): JsonResponse
    {
        $followers = $this->userService->getFollowers($user, (int) $request->query('per_page', 15));

        return response()->json(UserResource::collection($followers)->response()->getData(true));
    }

    public function following(Request $request, User $user): JsonResponse
    {
        $following = $this->userService->getFollowing($user, (int) $request->query('per_page', 15));

        return response()->json(UserResource::collection($following)->response()->getData(true));
    }

    public function myFollowing(Request $request): JsonResponse
    {
        $following = $this->userService->getMyFollowing(
            user:    $request->user(),
            search:  $request->query('search'),
            perPage: (int) $request->query('per_page', 15),
        );

        // The list is, by definition, users the authenticated user follows —
        // surface that so the frontend renders the correct "Following" state.
        $following->getCollection()->each(fn (User $u) => $u->is_following = true);

        return response()->json(UserResource::collection($following)->response()->getData(true));
    }

    public function block(Request $request, User $user): JsonResponse
    {
        $this->userService->blockUser($request->user(), $user);

        return response()->json(['message' => "{$user->name} has been blocked."]);
    }

    public function unblock(Request $request, User $user): JsonResponse
    {
        $this->userService->unblockUser($request->user(), $user);

        return response()->json(['message' => "{$user->name} has been unblocked."]);
    }
}
