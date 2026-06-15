# Feature: Post Sharing

## Overview

Users can share any post they can view through three channels:
1. **Chat** — send the post as a message in a conversation
2. **Users** — send to specific friends/followers directly
3. **Link** — generate a shareable token URL

## Purpose

Amplify content within the network and allow private sharing of posts between friends without requiring them to visit the feed.

## User Flow

```mermaid
flowchart LR
    A[Click Share on PostCard] --> B[SharePostModal opens]
    B --> C{Choose share type}
    C --> D[Chat: pick a conversation]
    C --> E[Users: search + pick recipients]
    C --> F[Link: generate token URL]
    D --> G[POST /posts/{id}/share type=chat]
    E --> H[POST /posts/{id}/share type=users]
    F --> I[POST /posts/{id}/share type=link]
    G --> J[Message created with type=post + shared_post_id]
    H --> K[Direct conversation opened + message sent per recipient]
    I --> L[Token URL copied to clipboard]
```

**Receiving a shared post in chat:**
1. Recipient's ChatWindow receives a `message.sent` event
2. Message has `type = 'post'` and includes `shared_post` embedded in payload
3. `MessageBubble.vue` renders a `SharedPostCard.vue` inside the bubble
4. Clicking "View post" opens the full `PostModal.vue`

**Opening a share link:**
1. Navigate to `/shared/{token}`
2. `SharedPostPage.vue` calls `GET /shared-posts/{token}`
3. Backend validates token, checks viewer's follow relationship, returns post
4. Full post is shown in a standalone page

## Database Tables Used

| Table | Role |
|---|---|
| `post_shares` | Audit record for each share action |
| `messages` | Chat/user share creates a message with `type='post'`, `shared_post_id` |
| `conversations` | User share creates a direct conversation if one doesn't exist |

## API Endpoints

| Method | Path | Description |
|---|---|---|
| POST | `/posts/{id}/share` | Share a post (see payload below) |
| GET | `/shared-posts/{token}` | Resolve a share link token |

**Share payload:**
```json
{
    "share_type": "chat",        // "chat" | "users" | "link"
    "conversation_id": 5,        // required for share_type=chat
    "user_ids": [2, 3],          // required for share_type=users
    "message": "Check this out"  // optional caption
}
```

## Frontend Components

| Component | Purpose |
|---|---|
| `SharePostModal.vue` | Modal with three share-type tabs |
| `SharedPostCard.vue` | Compact post preview rendered inside a message bubble |
| `PostModal.vue` | Full post view opened from SharedPostCard |
| `SharedPostPage.vue` | Standalone page for share link resolution |

## Authorization Rules

- Sharer must be able to `view` the post (`PostPolicy::view`)
- Link shares: the viewer resolving the token must follow the original author OR be the author
- Chat/user shares: the created conversation requires friendship between participants

## Edge Cases

- **Post deleted after share**: `messages.shared_post_id` is `nullOnDelete` — if the original post is deleted, the message remains but `shared_post` is null. `SharedPostCard.vue` renders a "Post no longer available" fallback.
- **Link expiry**: `post_shares.expires_at` is nullable. If set, the backend rejects resolution after that time.
- **User share to multiple recipients**: Each recipient gets their own message in their own direct conversation — `PostShareService` loops and calls `ChatService::sendMessage` per recipient.
- **Circular share prevention**: Not currently enforced — a shared post card does not itself have a share button.

## Performance Considerations

- `shared_post_id` is indexed on `messages` table
- Each share audit record is a single `post_shares` INSERT
- The `GET /shared-posts/{token}` endpoint is indexed on `share_token` (unique index)

## Future Enhancements

- Share to external platforms (copy link only today)
- Share count visible on the post
- Revoke share link
- Link expiry configuration by the sharer
