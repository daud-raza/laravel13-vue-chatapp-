<?php

namespace App\Http\Requests\Post;

use Illuminate\Foundation\Http\FormRequest;

class SharePostRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true; // post-visibility enforced in the service via PostPolicy
    }

    public function rules(): array
    {
        return [
            'share_type'      => ['required', 'in:chat,users,link'],
            'note'            => ['sometimes', 'nullable', 'string', 'max:2000'],

            // chat: a single conversation id
            'conversation_id' => ['required_if:share_type,chat', 'integer', 'exists:conversations,id'],

            // users: a list of recipient user ids
            'user_ids'        => ['required_if:share_type,users', 'array', 'min:1', 'max:50'],
            'user_ids.*'      => ['integer', 'distinct', 'exists:users,id'],
        ];
    }

    public function messages(): array
    {
        return [
            'conversation_id.required_if' => 'Select a chat to share into.',
            'user_ids.required_if'        => 'Select at least one person to share with.',
        ];
    }
}
