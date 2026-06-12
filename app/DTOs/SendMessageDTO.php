<?php

namespace App\DTOs;

readonly class SendMessageDTO
{
    public function __construct(
        public int $conversationId,
        public int $senderId,
        public string $body,
        public string $type = 'text',
        public ?array $metadata = null,
    ) {}

    public static function fromArray(array $data, int $conversationId, int $senderId): self
    {
        return new self(
            conversationId: $conversationId,
            senderId:       $senderId,
            body:           $data['body'],
            type:           $data['type'] ?? 'text',
            metadata:       $data['metadata'] ?? null,
        );
    }
}
