<?php

use App\Http\Controllers\Api\AuthController;
use App\Http\Controllers\Api\ConversationController;
use App\Http\Controllers\Api\FollowRequestController;
use App\Http\Controllers\Api\GroupController;
use App\Http\Controllers\Api\MessageController;
use App\Http\Controllers\Api\PostCommentController;
use App\Http\Controllers\Api\PostController;
use App\Http\Controllers\Api\PostShareController;
use App\Http\Controllers\Api\SharedMediaController;
use App\Http\Controllers\Api\StatusController;
use App\Http\Controllers\Api\UserController;
use Illuminate\Support\Facades\Broadcast;
use Illuminate\Support\Facades\Route;

// ─── Broadcast channel auth (uses Bearer token via Sanctum) ──────────────────
Broadcast::routes(['middleware' => ['auth:sanctum']]);

// ─── Authentication ────────────────────────────────────────────────────────────
Route::prefix('auth')->middleware('throttle:auth')->group(function () {
    Route::post('register', [AuthController::class, 'register']);
    Route::post('login', [AuthController::class, 'login']);

    Route::middleware('auth:sanctum')->group(function () {
        Route::post('logout', [AuthController::class, 'logout']);
        Route::get('me', [AuthController::class, 'me']);
        Route::put('profile', [AuthController::class, 'updateProfile']);
        Route::post('avatar', [AuthController::class, 'uploadAvatar']);
        Route::put('password', [AuthController::class, 'changePassword']);
    });
});

// ─── Protected Routes ──────────────────────────────────────────────────────────
Route::middleware(['auth:sanctum', 'throttle:api'])->group(function () {

    // Users
    Route::prefix('users')->group(function () {
        Route::get('/', [UserController::class, 'index']);

        // Authenticated user's own following list — MUST precede the {user}
        // wildcard routes so "me" is not captured as a route-model-bound id.
        Route::get('me/following', [UserController::class, 'myFollowing']);

        Route::get('{user}', [UserController::class, 'show']);
        Route::post('{user}/follow', [UserController::class, 'follow']);
        Route::delete('{user}/follow', [UserController::class, 'unfollow']);
        Route::get('{user}/followers', [UserController::class, 'followers']);
        Route::get('{user}/following', [UserController::class, 'following']);
        Route::post('{user}/block', [UserController::class, 'block']);
        Route::delete('{user}/block', [UserController::class, 'unblock']);
    });

    // Conversations
    Route::prefix('conversations')->group(function () {
        Route::get('/', [ConversationController::class, 'index']);
        Route::post('/', [ConversationController::class, 'store']);
        Route::get('{conversation}', [ConversationController::class, 'show']);

        // Per-user chat wallpaper
        Route::get('{conversation}/wallpaper', [ConversationController::class, 'wallpaper']);
        Route::put('{conversation}/wallpaper', [ConversationController::class, 'setWallpaper']);
        Route::post('{conversation}/wallpaper/upload', [ConversationController::class, 'uploadWallpaper']);

        // Messages within a conversation
        Route::prefix('{conversation}/messages')->middleware('throttle:messages')->group(function () {
            Route::get('/', [MessageController::class, 'index']);
            Route::post('/', [MessageController::class, 'store']);
            Route::post('/read', [MessageController::class, 'markRead']);
            Route::post('/typing', [MessageController::class, 'typing']);
        });

        // Shared media panel — images / documents / links for this conversation
        Route::prefix('{conversation}/shared')->group(function () {
            Route::get('images',    [SharedMediaController::class, 'images']);
            Route::get('documents', [SharedMediaController::class, 'documents']);
            Route::get('links',     [SharedMediaController::class, 'links']);
        });
    });

    // Groups
    Route::prefix('groups')->group(function () {
        Route::get('/', [GroupController::class, 'index']);
        Route::post('/', [GroupController::class, 'store']);
        Route::get('{group}', [GroupController::class, 'show']);
        Route::put('{group}', [GroupController::class, 'update']);
        Route::delete('{group}', [GroupController::class, 'destroy']);

        // Members (admin only — enforced in controller)
        Route::post('{group}/members', [GroupController::class, 'addMembers']);
        Route::delete('{group}/members', [GroupController::class, 'removeMembers']);

        // Photo (admin only)
        Route::post('{group}/photo', [GroupController::class, 'uploadPhoto']);
        Route::delete('{group}/photo', [GroupController::class, 'deletePhoto']);
    });

    // Message actions
    Route::delete('messages/{message}', [MessageController::class, 'destroy']);

    // ─── Posts / Feed (followers-only) ──────────────────────────────────────────
    Route::prefix('posts')->group(function () {
        Route::get('/', [PostController::class, 'index']);          // feed
        Route::post('/', [PostController::class, 'store']);
        Route::get('{post}', [PostController::class, 'show']);
        Route::put('{post}', [PostController::class, 'update']);
        Route::delete('{post}', [PostController::class, 'destroy']);

        // Comments on a post
        Route::get('{post}/comments',  [PostCommentController::class, 'index']);
        Route::post('{post}/comments', [PostCommentController::class, 'store']);

        // Share a post (chat / users / link)
        Route::post('{post}/share', [PostShareController::class, 'store']);

        // Toggle like
        Route::post('{post}/like', [PostController::class, 'toggleLike']);
    });

    // Resolve a public share link (auth required, privacy enforced)
    Route::get('shared-posts/{token}', [PostShareController::class, 'show']);

    // Comment actions (owner only)
    Route::put('comments/{comment}',    [PostCommentController::class, 'update']);
    Route::delete('comments/{comment}', [PostCommentController::class, 'destroy']);

    // A specific user's posts (follow-gated in the service)
    Route::get('users/{user}/posts', [PostController::class, 'userPosts']);

    // ─── Status (24-hour stories) ───────────────────────────────────────────────
    Route::prefix('statuses')->group(function () {
        Route::get('/', [StatusController::class, 'index']);            // grouped feed
        Route::post('/', [StatusController::class, 'store']);
        Route::post('{status}/view', [StatusController::class, 'markViewed']);
        Route::get('{status}/viewers', [StatusController::class, 'viewers']); // owner-only analytics
        Route::delete('{status}', [StatusController::class, 'destroy']);
    });
    Route::get('users/{user}/statuses', [StatusController::class, 'userStatuses']);

    // ─── Follow requests / friendships ──────────────────────────────────────────
    Route::prefix('follow-requests')->group(function () {
        Route::get('/', [FollowRequestController::class, 'index']);          // incoming inbox
        Route::get('outgoing', [FollowRequestController::class, 'outgoing']);
        Route::get('count', [FollowRequestController::class, 'count']);
        Route::post('{followRequest}/accept', [FollowRequestController::class, 'accept']);
        Route::post('{followRequest}/reject', [FollowRequestController::class, 'reject']);
    });
});
