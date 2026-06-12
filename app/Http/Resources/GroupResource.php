<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * Detailed group representation for the Group Info screen. Includes the member
 * list (each tagged with their admin flag) and the current user's admin status.
 */
class GroupResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        $authUser = $request->user();

        return [
            'id'            => $this->id,
            'type'          => $this->type,
            'name'          => $this->name,
            'description'   => $this->description,
            'avatar_url'    => $this->avatar_url,
            'is_group'      => true,
            'created_at'    => $this->created_at->toIso8601String(),
            'updated_at'    => $this->updated_at->toIso8601String(),
            'last_message_at' => $this->last_message_at?->toIso8601String(),

            'members_count' => $this->whenCounted('participants', $this->participants_count ?? null)
                ?? ($this->relationLoaded('participants') ? $this->participants->count() : null),

            'created_by'    => $this->created_by,
            'admin'         => $this->whenLoaded('creator', fn () => new UserResource($this->creator)),

            'is_admin'      => $this->when(
                $authUser && $this->relationLoaded('participants'),
                fn () => (bool) optional(
                    $this->participants->firstWhere('id', $authUser?->id)
                )?->pivot?->is_admin
            ),

            'members' => $this->whenLoaded('participants', function () {
                return $this->participants->map(function ($member) {
                    $data = (new UserResource($member))->toArray(request());
                    $data['is_group_admin'] = (bool) $member->pivot->is_admin;
                    $data['joined_at']      = $member->pivot->joined_at;
                    return $data;
                });
            }),
        ];
    }
}
