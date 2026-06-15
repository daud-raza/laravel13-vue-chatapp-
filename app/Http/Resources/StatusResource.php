<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class StatusResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id'              => $this->id,
            'user_id'         => $this->user_id,
            'type'            => $this->type,
            'content'         => $this->content,
            'media_url'       => $this->media_url,
            'background'      => $this->background,
            'created_at'      => $this->created_at->toIso8601String(),
            'expires_at'      => $this->expires_at->toIso8601String(),
            // Seconds until expiry (frontend shows time-remaining; never negative).
            'expires_in'      => (int) max(0, now()->diffInSeconds($this->expires_at, false)),
            'user'            => new UserResource($this->whenLoaded('user')),
            // Whether the requesting viewer has already seen this status.
            'seen'            => $this->whenLoaded('views', fn () => $this->views->isNotEmpty()),
            'is_own'          => $this->when(
                $request->user(),
                fn () => $request->user()->id === $this->user_id
            ),
            // View analytics are OWNER-ONLY — never exposed to other viewers.
            'views_count'     => $this->when(
                $request->user() && $request->user()->id === $this->user_id,
                fn () => $this->views_count ?? 0
            ),
        ];
    }
}
