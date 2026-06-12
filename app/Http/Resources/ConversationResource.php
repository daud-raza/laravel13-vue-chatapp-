<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class ConversationResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        $authUser = $request->user();

        return [
            'id'              => $this->id,
            'type'            => $this->type,
            'last_message_at' => $this->last_message_at?->toIso8601String(),
            'created_at'      => $this->created_at->toIso8601String(),

            // Group metadata (null for direct conversations).
            'name'            => $this->name,
            'description'     => $this->description,
            'avatar_url'      => $this->avatar_url,
            'is_group'        => $this->type === 'group',
            'members_count'   => $this->whenCounted('participants'),
            'is_admin'        => $this->when(
                $authUser && $this->relationLoaded('participants'),
                fn () => (bool) optional(
                    $this->participants->firstWhere('id', $authUser?->id)
                )?->pivot?->is_admin
            ),

            // The other participant (for direct conversations)
            'other_participant' => $this->whenLoaded('participants', function () use ($authUser) {
                if ($this->type === 'group') {
                    return null;
                }
                $other = $authUser
                    ? $this->participants->firstWhere('id', '!=', $authUser->id)
                    : $this->participants->first();
                return $other ? new UserResource($other) : null;
            }),

            // All participants
            'participants' => UserResource::collection($this->whenLoaded('participants')),

            // Latest message preview
            'latest_message' => $this->whenLoaded('latestMessage', function () {
                $latest = $this->latestMessage->first();
                return $latest ? new MessageResource($latest) : null;
            }),

            // Unread count for the auth user
            'unread_count' => $this->when(
                $authUser,
                fn () => $this->messages()
                    ->whereDoesntHave('reads', fn ($q) => $q->where('user_id', $authUser->id))
                    ->count()
            ),
        ];
    }
}
