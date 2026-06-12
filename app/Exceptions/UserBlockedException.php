<?php

namespace App\Exceptions;

use Exception;
use Illuminate\Http\JsonResponse;

class UserBlockedException extends Exception
{
    public function __construct(string $message = 'You cannot interact with this user.')
    {
        parent::__construct($message, 403);
    }

    public function render(): JsonResponse
    {
        return response()->json(['message' => $this->getMessage()], 403);
    }
}
