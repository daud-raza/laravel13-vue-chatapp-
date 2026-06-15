<?php

namespace App\Services;

use App\Models\MessageAttachment;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;

class AttachmentService
{
    /** Image mime types we treat as inline previews. */
    private const IMAGE_MIMES = [
        'image/jpeg',
        'image/png',
        'image/webp',
        'image/gif',
    ];

    /**
     * Store one uploaded file for a conversation and return the attribute array
     * for a MessageAttachment row (not yet persisted). Files are stored on the
     * public disk under messages/{conversationId}/ with a hashed name, so the
     * original (possibly executable) filename never touches the filesystem.
     *
     * @return array<string,mixed>
     */
    public function storeForConversation(UploadedFile $file, int $conversationId): array
    {
        $mime = $file->getClientMimeType();
        $isImage = in_array($mime, self::IMAGE_MIMES, true);

        // store() generates a random, extension-only filename — the original
        // user filename is kept separately for display, never used on disk.
        $path = $file->store("messages/{$conversationId}", 'public');

        $width = null;
        $height = null;
        if ($isImage) {
            // getimagesize reads only the header, not the whole file.
            $dimensions = @getimagesize($file->getRealPath());
            if ($dimensions !== false) {
                [$width, $height] = $dimensions;
            }
        }

        return [
            'disk'          => 'public',
            'path'          => $path,
            'original_name' => $this->sanitizeName($file->getClientOriginalName()),
            'mime_type'     => $mime,
            'kind'          => $isImage ? 'image' : 'file',
            'size'          => $file->getSize(),
            'width'         => $width,
            'height'        => $height,
        ];
    }

    /**
     * Store one uploaded file for a post and return the attribute array for a
     * PostAttachment row (column names differ from message attachments). Files
     * land under posts/{ownerId}/ with a hashed name. ownerId is used (not a
     * post id) because posts are stored in a transaction before any id exists;
     * grouping by owner keeps the path stable and unguessable.
     *
     * @return array<string,mixed>
     */
    public function storeForPost(UploadedFile $file, int $ownerId): array
    {
        $mime = $file->getClientMimeType();
        $isImage = in_array($mime, self::IMAGE_MIMES, true);

        $path = $file->store("posts/{$ownerId}", 'public');

        $width = null;
        $height = null;
        if ($isImage) {
            $dimensions = @getimagesize($file->getRealPath());
            if ($dimensions !== false) {
                [$width, $height] = $dimensions;
            }
        }

        return [
            'disk'      => 'public',
            'file_path' => $path,
            'file_name' => $this->sanitizeName($file->getClientOriginalName()),
            'file_type' => $mime,
            'kind'      => $isImage ? 'image' : 'file',
            'file_size' => $file->getSize(),
            'width'     => $width,
            'height'    => $height,
        ];
    }

    /**
     * Roll back already-stored POST files (key name differs from messages).
     *
     * @param array<int,array<string,mixed>> $stored
     */
    public function rollbackPosts(array $stored): void
    {
        foreach ($stored as $a) {
            Storage::disk($a['disk'] ?? 'public')->delete($a['file_path']);
        }
    }

    /**
     * Store a status image under statuses/{ownerId}/ with a hashed name.
     *
     * @return array{disk:string, path:string}
     */
    public function storeForStatus(UploadedFile $file, int $ownerId): array
    {
        return [
            'disk' => 'public',
            'path' => $file->store("statuses/{$ownerId}", 'public'),
        ];
    }

    /**
     * Delete the underlying file for an attachment from its disk.
     */
    public function deleteFile(MessageAttachment $attachment): void
    {
        Storage::disk($attachment->disk)->delete($attachment->path);
    }

    /**
     * Roll back already-stored files (used when message creation fails after
     * some uploads have landed on disk).
     *
     * @param array<int,array<string,mixed>> $stored
     */
    public function rollback(array $stored): void
    {
        foreach ($stored as $a) {
            Storage::disk($a['disk'] ?? 'public')->delete($a['path']);
        }
    }

    private function sanitizeName(string $name): string
    {
        // Strip directory components and control chars; cap length.
        $base = basename(str_replace('\\', '/', $name));
        $base = preg_replace('/[\x00-\x1F\x7F]/u', '', $base) ?? 'file';

        return mb_substr($base, 0, 255);
    }
}
