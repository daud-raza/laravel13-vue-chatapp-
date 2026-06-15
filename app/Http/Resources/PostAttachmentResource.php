<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class PostAttachmentResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id'        => $this->id,
            'kind'      => $this->kind,        // 'image' | 'file'
            'url'       => $this->url,         // accessor
            'file_name' => $this->file_name,
            'file_type' => $this->file_type,
            'file_size' => $this->file_size,
            'width'     => $this->width,
            'height'    => $this->height,
        ];
    }
}
