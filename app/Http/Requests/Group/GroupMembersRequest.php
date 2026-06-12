<?php

namespace App\Http\Requests\Group;

use Illuminate\Foundation\Http\FormRequest;

/**
 * Shared validation for add-members and remove-members. `exists:users,id`
 * rejects deleted/non-existent accounts; the service further filters against
 * current membership (idempotent add, safe no-op remove).
 */
class GroupMembersRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true; // Admin authorization handled in the controller via policy.
    }

    public function rules(): array
    {
        return [
            'member_ids'   => ['required', 'array', 'min:1', 'max:5000'],
            'member_ids.*' => ['integer', 'distinct', 'exists:users,id'],
        ];
    }
}
