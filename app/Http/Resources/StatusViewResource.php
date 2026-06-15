<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class StatusViewResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id'        => $this->id,
            'viewed_at' => $this->viewed_at?->toIso8601String(),
            // Viewer may be null if the account was deleted (FK cascades, but
            // guard defensively for in-flight rows).
            'viewer'    => $this->whenLoaded('viewer', fn () => $this->viewer ? [
                'id'         => $this->viewer->id,
                'name'       => $this->viewer->name,
                'username'   => $this->viewer->username,
                'avatar_url' => $this->viewer->avatar_url,
            ] : null),
        ];
    }
}
