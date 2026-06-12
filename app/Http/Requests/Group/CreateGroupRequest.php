<?php

namespace App\Http\Requests\Group;

use Illuminate\Foundation\Http\FormRequest;

class CreateGroupRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            // 'required' + a regex that forbids whitespace-only names.
            'name'         => ['required', 'string', 'min:1', 'max:100', 'regex:/\S/'],
            'description'  => ['nullable', 'string', 'max:1000'],
            'photo'        => [
                'nullable', 'image', 'mimes:jpeg,jpg,png,webp', 'max:5120',
                'dimensions:min_width=50,min_height=50,max_width=4000,max_height=4000',
            ],
            // member_ids may arrive as member_ids[] (multipart) — validate each
            // exists (soft-deleted users are excluded by the default scope).
            'member_ids'   => ['nullable', 'array', 'max:5000'],
            'member_ids.*' => ['integer', 'distinct', 'exists:users,id'],
        ];
    }

    public function messages(): array
    {
        return [
            'name.regex' => 'The group name cannot be empty.',
        ];
    }
}
