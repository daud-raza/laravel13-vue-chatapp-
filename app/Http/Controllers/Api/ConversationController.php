<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\Chat\SetWallpaperRequest;
use App\Http\Requests\Chat\UploadWallpaperRequest;
use App\Http\Resources\ConversationResource;
use App\Models\User;
use App\Services\ChatService;
use App\Services\WallpaperService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class ConversationController extends Controller
{
    public function __construct(
        private readonly ChatService $chatService,
        private readonly WallpaperService $wallpaperService,
    ) {}

    public function index(Request $request): JsonResponse
    {
        $conversations = $this->chatService->getUserConversations(
            $request->user(),
            (int) $request->query('per_page', 20)
        );

        return response()->json(ConversationResource::collection($conversations)->response()->getData(true));
    }

    public function store(Request $request): JsonResponse
    {
        $request->validate([
            'user_id' => ['required', 'integer', 'exists:users,id'],
        ]);

        $recipient = User::findOrFail($request->user_id);

        $conversation = $this->chatService->getOrCreateConversation($request->user(), $recipient);

        return response()->json([
            'conversation' => new ConversationResource($conversation),
        ], 201);
    }

    public function show(Request $request, int $conversation): JsonResponse
    {
        $conv = $this->chatService->getConversation($conversation, $request->user());

        return response()->json([
            'conversation' => new ConversationResource($conv),
        ]);
    }

    public function wallpaper(Request $request, int $conversation): JsonResponse
    {
        $value = $this->chatService->getWallpaperValue($conversation, $request->user());

        return response()->json([
            'wallpaper' => $this->wallpaperService->resolve($value),
            'catalog'   => $this->wallpaperService->catalog(),
        ]);
    }

    public function setWallpaper(SetWallpaperRequest $request, int $conversation): JsonResponse
    {
        // Switching to a predefined wallpaper discards any prior custom upload.
        $previous = $this->chatService->getWallpaperValue($conversation, $request->user());
        $this->wallpaperService->deleteIfUpload($previous);

        $value = $request->validated('wallpaper');
        $this->chatService->setWallpaperValue($conversation, $request->user(), $value);

        return response()->json([
            'wallpaper' => $this->wallpaperService->resolve($value),
        ]);
    }

    public function uploadWallpaper(UploadWallpaperRequest $request, int $conversation): JsonResponse
    {
        $previous = $this->chatService->getWallpaperValue($conversation, $request->user());

        $path = $this->wallpaperService->store($request->file('wallpaper'), $previous);
        $this->chatService->setWallpaperValue($conversation, $request->user(), $path);

        return response()->json([
            'wallpaper' => $this->wallpaperService->resolve($path),
        ]);
    }
}
