<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class MessageResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id'              => $this->id,
            'conversation_id' => $this->conversation_id,
            'sender_id'       => $this->sender_id,
            'body'            => $this->body,
            'type'            => $this->type,
            'metadata'        => $this->metadata,
            'is_deleted'      => (bool) $this->deleted_at,
            'created_at'      => $this->created_at->toIso8601String(),
            'updated_at'      => $this->updated_at->toIso8601String(),
            'sender'          => new UserResource($this->whenLoaded('sender')),
            'attachments'     => MessageAttachmentResource::collection($this->whenLoaded('attachments')),
            // Shared post preview (type='post'). Null if the post was deleted.
            'shared_post'     => $this->when(
                $this->shared_post_id !== null,
                fn () => $this->sharedPost ? new PostResource($this->sharedPost) : null
            ),
            'read_by'         => $this->whenLoaded('reads', fn () => $this->reads->pluck('user_id')),
            'is_read'         => $this->when(
                $request->user(),
                fn () => $this->isReadBy($request->user()->id)
            ),
        ];
    }
}
