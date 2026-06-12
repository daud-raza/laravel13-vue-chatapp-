<?php

namespace App\Repositories\Contracts;

use App\DTOs\SendMessageDTO;
use App\Models\Message;
use Illuminate\Contracts\Pagination\CursorPaginator;

interface MessageRepositoryInterface
{
    public function getConversationMessages(int $conversationId, int $perPage = 30): CursorPaginator;
    public function create(SendMessageDTO $dto): Message;
    public function markConversationRead(int $conversationId, int $userId): int;
    public function findById(int $id): ?Message;
}
