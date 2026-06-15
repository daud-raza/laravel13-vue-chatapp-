<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class MessageAttachmentResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id'            => $this->id,
            'kind'          => $this->kind,          // 'image' | 'file'
            'url'           => $this->url,           // accessor → Storage::url()
            'original_name' => $this->original_name,
            'mime_type'     => $this->mime_type,
            'size'          => $this->size,          // bytes
            'width'         => $this->width,
            'height'        => $this->height,
            'created_at'    => $this->created_at->toIso8601String(),
        ];
    }
}
