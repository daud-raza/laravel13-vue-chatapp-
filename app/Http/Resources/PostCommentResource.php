<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class PostCommentResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id'         => $this->id,
            'post_id'    => $this->post_id,
            'comment'    => $this->comment,
            'created_at' => $this->created_at->toIso8601String(),
            'updated_at' => $this->updated_at->toIso8601String(),
            'user'       => new UserResource($this->whenLoaded('user')),
            // Whether the current user owns this comment (for edit/delete UI).
            'can_modify' => $this->when(
                $request->user(),
                fn () => $request->user()->id === $this->user_id
            ),
        ];
    }
}
