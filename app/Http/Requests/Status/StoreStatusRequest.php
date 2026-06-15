<?php

namespace App\Http\Requests\Status;

use Illuminate\Foundation\Http\FormRequest;

class StoreStatusRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'type'       => ['required', 'in:text,image,link'],
            // Text/link require content; image requires media. No empty status.
            'content'    => ['required_unless:type,image', 'nullable', 'string', 'max:2000'],
            'media'      => ['required_if:type,image', 'nullable', 'file', 'image', 'mimes:jpeg,jpg,png,webp,gif', 'max:5120'],
            'background' => ['sometimes', 'nullable', 'string', 'max:120'],
        ];
    }

    public function messages(): array
    {
        return [
            'content.required_unless' => 'A text or link status cannot be empty.',
            'media.required_if'       => 'An image status requires an image.',
            'media.max'               => 'The image must be 5 MB or smaller.',
            'media.mimes'             => 'Only JPG, PNG, WEBP, or GIF images are allowed.',
        ];
    }
}
