<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class UserResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        $authUser = $request->user();

        return [
            'id'          => $this->id,
            'name'        => $this->name,
            'username'    => $this->username,
            'email'       => $this->when($authUser?->id === $this->id, $this->email),
            'bio'         => $this->bio,
            'avatar_url'  => $this->avatar_url,
            'is_online'   => $this->is_online,
            'last_seen_at'=> $this->last_seen_at?->toIso8601String(),
            'created_at'  => $this->created_at->toIso8601String(),

            // Relationship context (only when loaded)
            'is_following'    => $this->when($authUser && isset($this->is_following), (bool) $this->is_following),
            'is_blocked'      => $this->when($authUser && isset($this->is_blocked), (bool) $this->is_blocked),
            // 'self' | 'friends' | 'request_sent' | 'request_received' | 'none'
            'friendship_status' => $this->when($authUser && isset($this->friendship_status), fn () => $this->friendship_status),
            'followers_count' => $this->whenCounted('followers'),
            'following_count' => $this->whenCounted('following'),
        ];
    }
}
