<?php

namespace App\Exceptions;

use Exception;
use Illuminate\Http\JsonResponse;

class ConversationNotFoundException extends Exception
{
    public function __construct(string $message = 'Conversation not found.')
    {
        parent::__construct($message, 404);
    }

    public function render(): JsonResponse
    {
        return response()->json(['message' => $this->getMessage()], 404);
    }
}
