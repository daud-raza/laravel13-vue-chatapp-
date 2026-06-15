<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * A shared image/document for the Shared Media panel — includes the sender and
 * the time it was shared (the parent message's timestamp).
 */
class SharedAttachmentResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id'            => $this->id,
            'kind'          => $this->kind,
            'url'           => $this->url,
            'original_name' => $this->original_name,
            'mime_type'     => $this->mime_type,
            'size'          => $this->size,
            'width'         => $this->width,
            'height'        => $this->height,
            'message_id'    => $this->message_id,
            'shared_at'     => $this->whenLoaded('message', fn () => $this->message->created_at?->toIso8601String()),
            'sender'        => $this->whenLoaded('message', fn () => $this->message->sender ? [
                'id'         => $this->message->sender->id,
                'name'       => $this->message->sender->name,
                'username'   => $this->message->sender->username,
                'avatar_url' => $this->message->sender->avatar_url,
            ] : null),
        ];
    }
}
