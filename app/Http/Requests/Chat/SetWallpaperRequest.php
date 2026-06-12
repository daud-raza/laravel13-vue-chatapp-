<?php

namespace App\Http\Requests\Chat;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class SetWallpaperRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        // null clears the wallpaper back to the app default; otherwise it must
        // be one of the predefined keys.
        return [
            'wallpaper' => [
                'nullable',
                'string',
                Rule::in(array_keys(config('wallpapers'))),
            ],
        ];
    }
}
