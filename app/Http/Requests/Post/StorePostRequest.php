<?php

namespace App\Http\Requests\Post;

use Illuminate\Contracts\Validation\Validator;
use Illuminate\Foundation\Http\FormRequest;

class StorePostRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            // A post needs text OR at least one attachment (no empty posts).
            'content'         => ['required_without:attachments', 'nullable', 'string', 'max:5000'],
            'attachments'     => ['sometimes', 'array', 'max:10'],
            'attachments.*'   => [
                'file',
                'max:5120', // 5 MB
                'mimes:jpeg,jpg,png,webp,gif,pdf',
                'mimetypes:image/jpeg,image/png,image/webp,image/gif,application/pdf',
            ],
        ];
    }

    public function messages(): array
    {
        return [
            'content.required_without' => 'A post must contain text or at least one attachment.',
            'attachments.max'          => 'You can attach up to 10 files per post.',
            'attachments.*.max'        => 'Each file must be 5 MB or smaller.',
            'attachments.*.mimes'      => 'Only images (JPG, PNG, WEBP, GIF) and PDF files are allowed.',
            'attachments.*.mimetypes'  => 'Only images (JPG, PNG, WEBP, GIF) and PDF files are allowed.',
        ];
    }

    /** Surface PHP-level upload failures with a clear message. */
    public function withValidator(Validator $validator): void
    {
        $validator->after(function (Validator $v) {
            foreach ((array) $this->file('attachments', []) as $i => $file) {
                if ($file && !$file->isValid()) {
                    $v->errors()->add(
                        "attachments.$i",
                        'The file could not be uploaded. It may exceed the server size limit.'
                    );
                }
            }
        });
    }
}
