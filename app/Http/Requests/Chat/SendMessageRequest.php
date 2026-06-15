<?php

namespace App\Http\Requests\Chat;

use Illuminate\Contracts\Validation\Validator;
use Illuminate\Foundation\Http\FormRequest;

class SendMessageRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    /**
     * Turn PHP-level upload failures (which surface as the cryptic
     * "attachments.N failed to upload") into a clear, actionable message. The
     * most common cause is exceeding upload_max_filesize / post_max_size.
     */
    public function withValidator(Validator $validator): void
    {
        $validator->after(function (Validator $v) {
            foreach ((array) $this->file('attachments', []) as $i => $file) {
                if ($file && !$file->isValid()) {
                    $v->errors()->add(
                        "attachments.$i",
                        $this->uploadErrorMessage($file->getError())
                    );
                }
            }
        });
    }

    private function uploadErrorMessage(int $code): string
    {
        return match ($code) {
            UPLOAD_ERR_INI_SIZE, UPLOAD_ERR_FORM_SIZE =>
                'The file is too large for the server to accept. Each file must be 5 MB or smaller.',
            UPLOAD_ERR_PARTIAL =>
                'The upload was interrupted — please try again.',
            UPLOAD_ERR_NO_FILE =>
                'No file was received.',
            default =>
                'The file could not be uploaded. It may be too large or the total request size exceeded the server limit.',
        };
    }

    public function rules(): array
    {
        return [
            // Body is required only when there are no attachments — a message
            // may be pure attachment(s) with no text.
            'body'     => ['required_without:attachments', 'nullable', 'string', 'max:5000'],
            'type'     => ['sometimes', 'string', 'in:text,image,file'],
            'metadata' => ['sometimes', 'nullable', 'array'],

            // File attachments (multipart). Up to 10 files, each ≤ 5 MB,
            // images or PDFs only.
            'attachments'   => ['sometimes', 'array', 'max:10'],
            'attachments.*' => [
                'file',
                'max:5120', // 5 MB (kilobytes)
                'mimes:jpeg,jpg,png,webp,gif,pdf',
                'mimetypes:image/jpeg,image/png,image/webp,image/gif,application/pdf',
            ],
        ];
    }

    public function messages(): array
    {
        return [
            'attachments.max'         => 'You can attach up to 10 files per message.',
            'attachments.*.max'       => 'Each file must be 5 MB or smaller.',
            'attachments.*.mimes'     => 'Only images (JPG, PNG, WEBP, GIF) and PDF files are allowed.',
            'attachments.*.mimetypes' => 'Only images (JPG, PNG, WEBP, GIF) and PDF files are allowed.',
            'body.required_without'   => 'A message must contain text or at least one attachment.',
        ];
    }
}
