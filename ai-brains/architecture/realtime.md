# Real-time Architecture

## Overview

Real-time features are powered by **Laravel Reverb** (WebSocket server) on port `8080`, with the frontend consuming events via **Laravel Echo + pusher-js**.

Reverb is a **separate process** from `artisan serve`. It must be running for any real-time feature to work:

```bash
php artisan reverb:start
```

---

## System Diagram

```mermaid
sequenceDiagram
    participant A as User A (Vue SPA)
    participant API as Laravel API (:8000)
    participant Q as Queue Worker
    participant REV as Reverb (:8080)
    participant B as User B (Vue SPA)

    A->>API: POST /messages (with X-Socket-ID header)
    API->>API: save message
    API->>Q: dispatch MessageSent event (queued)
    API-->>A: 201 JSON response
    Q->>REV: broadcast to conversation.{id} (toOthers)
    REV-->>B: push .message.sent payload
    B->>B: append to messagesByConv store
```

---

## Echo Setup (bootstrap.js)

```js
window.Echo = new Echo({
    broadcaster: 'reverb',
    key: import.meta.env.VITE_REVERB_APP_KEY,
    wsHost: import.meta.env.VITE_REVERB_HOST,
    wsPort: import.meta.env.VITE_REVERB_PORT,
    forceTLS: import.meta.env.VITE_REVERB_SCHEME === 'https',
    enabledTransports: ['ws', 'wss'],
    authorizer: (channel) => ({
        authorize: (socketId, callback) => {
            const token = localStorage.getItem('auth_token') ?? '';
            fetch(`${appUrl}/api/broadcasting/auth`, {
                method: 'POST',
                headers: { 'Authorization': `Bearer ${token}`, 'Content-Type': 'application/json' },
                body: JSON.stringify({ socket_id: socketId, channel_name: channel.name }),
            })
            .then(res => res.json())
            .then(data => callback(null, data))
            .catch(err => callback(err, null));
        },
    }),
});
```

**Why a custom `authorizer`?** The SPA authenticates *after* page load. A static `auth.headers` snapshot would always be empty on first load. The custom authorizer reads the token from `localStorage` fresh on every channel-auth request.

---

## Channels

| Channel | Type | Who can subscribe |
|---|---|---|
| `conversation.{id}` | private | Participants of that conversation only |
| `presence-users` | presence | Any authenticated user |

Authorization is defined in `routes/channels.php`:
```php
Broadcast::channel('conversation.{conversationId}', fn($user, $id) =>
    Conversation::find($id)?->hasParticipant($user->id)
);
Broadcast::channel('presence-users', fn($user) => ['id' => $user->id, 'name' => $user->name]);
```

---

## Events Table

| Event class | Channel | `broadcastAs()` | Payload includes | `toOthers()` | Frontend handler |
|---|---|---|---|---|---|
| `MessageSent` | `conversation.{id}` | `message.sent` | full message resource + attachments + shared post | yes | `ChatWindow.vue` |
| `MessageDeleted` | `conversation.{id}` | `message.deleted` | `message_id`, `conversation_id` | yes | `ChatWindow.vue` |
| `MessagesRead` | `conversation.{id}` | `messages.read` | `reader_id`, `conversation_id` | yes | `ChatWindow.vue` |
| `UserTyping` | `conversation.{id}` | `user.typing` | `user_id`, `name`, `is_typing` | yes | `ChatWindow.vue` / `TypingIndicator.vue` |
| `GroupUpdated` | `conversation.{id}` | `group.updated` | updated group resource | yes | `ChatWindow.vue` |
| `UserOnline` | `presence-users` | `user.online` | `user_id` | yes | `AppLayout.vue` via `useOnlinePresence` |
| `UserOffline` | `presence-users` | `user.offline` | `user_id` | yes | `AppLayout.vue` via `useOnlinePresence` |

---

## Critical Frontend Conventions

### Route by payload.conversation_id, never by prop

```js
// CORRECT
echo.listen('.message.sent', (payload) => {
    if (payload.conversation_id !== currentConversationId) return;
    // ...
});

// WRONG — ChatWindow is reused on navigation; the prop may be stale
echo.listen('.message.sent', (payload) => {
    if (payload.conversation_id !== props.conversationId) return;
    // ...
});
```

`ChatWindow` is a single Vue instance that is reused as the user navigates between conversations. `onMounted` does not re-fire. A `watch(() => props.conversationId, ...)` with `{ immediate: true }` drives channel subscribe/unsubscribe.

### X-Socket-ID for toOthers()

The axios request interceptor in `api/client.js` injects the `X-Socket-ID` header on every request:

```js
config.headers['X-Socket-ID'] = window.Echo?.socketId() ?? '';
```

The backend's `->toOthers()` call reads this header to exclude the sender from the broadcast — preventing the sender from receiving their own messages twice (once from the API response, once from the WebSocket).

### useEchoChannel composable

`composables/useEchoChannel.js` wraps `Echo.private()`. Keys are listened to with a leading `.`:

```js
useEchoChannel(
    () => `conversation.${props.conversationId}`,
    { '.message.sent': handleMessageSent }
)
```

---

## Debugging Real-time

1. **WebSocket connection failed** → Reverb is not running. Run `php artisan reverb:start`.
2. **Messages received by sender too** → `X-Socket-ID` header missing from the request. Check axios interceptor.
3. **Messages routed to wrong conversation** → Using `props.conversationId` instead of `payload.conversation_id`. Fix the filter.
4. **Channel auth 401** → Token not in localStorage yet when channel auth runs. The custom `authorizer` should handle this — verify it's not using a static header.
5. **No events after page refresh but present before** → Queue worker not running. Start `php artisan queue:listen`.
