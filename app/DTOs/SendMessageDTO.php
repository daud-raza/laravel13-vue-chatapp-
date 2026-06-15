<?php

namespace App\DTOs;

readonly class SendMessageDTO
{
    /**
     * @param array<int,array<string,mixed>> $attachments Prepared attachment
     *        attribute arrays (already stored on disk by AttachmentService).
     */
    public function __construct(
        public int $conversationId,
        public int $senderId,
        public ?string $body,
        public string $type = 'text',
        public ?array $metadata = null,
        public array $attachments = [],
        public ?int $sharedPostId = null,
    ) {}

    /**
     * @param array<int,array<string,mixed>> $attachments
     */
    public static function fromArray(array $data, int $conversationId, int $senderId, array $attachments = []): self
    {
        // Derive type from attachments when present: 'image' if every
        // attachment is an image, otherwise 'file'. Falls back to the request's
        // type (or 'text') when there are no attachments.
        $type = $data['type'] ?? 'text';
        if (!empty($attachments)) {
            $allImages = collect($attachments)->every(fn ($a) => ($a['kind'] ?? null) === 'image');
            $type = $allImages ? 'image' : 'file';
        }

        return new self(
            conversationId: $conversationId,
            senderId:       $senderId,
            body:           $data['body'] ?? null,
            type:           $type,
            metadata:       $data['metadata'] ?? null,
            attachments:    $attachments,
        );
    }
}
