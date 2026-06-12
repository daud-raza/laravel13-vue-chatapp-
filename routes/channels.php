<?php

use App\Models\Conversation;
use Illuminate\Support\Facades\Broadcast;

// User's personal notification channel
Broadcast::channel('App.Models.User.{id}', function ($user, $id) {
    return (int) $user->id === (int) $id;
});

// Private conversation channel — only participants can subscribe
Broadcast::channel('conversation.{conversationId}', function ($user, int $conversationId) {
    $conversation = Conversation::find($conversationId);

    if (!$conversation) {
        return false;
    }

    return $conversation->hasParticipant($user->id);
});

// Presence channel for global online status
Broadcast::channel('presence-users', function ($user) {
    return [
        'id'         => $user->id,
        'name'       => $user->name,
        'avatar_url' => $user->avatar_url,
    ];
});
