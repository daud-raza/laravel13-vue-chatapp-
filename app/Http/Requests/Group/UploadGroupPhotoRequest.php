<?php

namespace App\Http\Requests\Group;

use Illuminate\Foundation\Http\FormRequest;

class UploadGroupPhotoRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true; // Admin authorization handled in the controller via policy.
    }

    public function rules(): array
    {
        return [
            'photo' => [
                'required', 'image', 'mimes:jpeg,jpg,png,webp', 'max:5120',
                'dimensions:min_width=50,min_height=50,max_width=4000,max_height=4000',
            ],
        ];
    }
}
