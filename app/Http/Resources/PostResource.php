<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class PostResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id'             => $this->id,
            'content'        => $this->content,
            'created_at'     => $this->created_at->toIso8601String(),
            'updated_at'     => $this->updated_at->toIso8601String(),
            'comments_count' => $this->comments_count ?? $this->whenCounted('comments'),
            'likes_count'    => (int) ($this->likes_count ?? 0),
            'liked'          => (bool) ($this->liked_by_me ?? 0),
            'user'           => new UserResource($this->whenLoaded('user')),
            'attachments'    => PostAttachmentResource::collection($this->whenLoaded('attachments')),
            // Whether the current user owns this post (for edit/delete UI).
            'can_modify'     => $this->when(
                $request->user(),
                fn () => $request->user()->id === $this->user_id
            ),
        ];
    }
}
