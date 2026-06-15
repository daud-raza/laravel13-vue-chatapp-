# Schema Overview

## Entity Relationship Diagram

```mermaid
erDiagram
    users {
        bigint id PK
        string name
        string username UK
        string email UK
        string password
        text bio
        string avatar
        boolean is_online
        timestamp last_seen_at
        timestamp deleted_at
    }

    followers {
        bigint id PK
        bigint follower_id FK
        bigint following_id FK
    }

    blocked_users {
        bigint id PK
        bigint user_id FK
        bigint blocked_user_id FK
    }

    follow_requests {
        bigint id PK
        bigint sender_id FK
        bigint receiver_id FK
        enum status
    }

    friendships {
        bigint id PK
        bigint user_id FK
        bigint friend_id FK
    }

    conversations {
        bigint id PK
        enum type
        bigint created_by FK
        string name
        text description
        string avatar
        timestamp last_message_at
        timestamp deleted_at
    }

    conversation_participants {
        bigint id PK
        bigint conversation_id FK
        bigint user_id FK
        timestamp joined_at
        timestamp left_at
        string wallpaper
        boolean is_admin
    }

    messages {
        bigint id PK
        bigint conversation_id FK
        bigint sender_id FK
        text body
        enum type
        bigint shared_post_id FK
        json metadata
        timestamp deleted_at
    }

    message_reads {
        bigint id PK
        bigint message_id FK
        bigint user_id FK
        timestamp read_at
    }

    message_attachments {
        bigint id PK
        bigint message_id FK
        string disk
        string path
        string original_name
        string mime_type
        string kind
        bigint size
        int width
        int height
    }

    posts {
        bigint id PK
        bigint user_id FK
        text content
        timestamp deleted_at
    }

    post_attachments {
        bigint id PK
        bigint post_id FK
        string disk
        string file_name
        string file_path
        string file_type
        string kind
        bigint file_size
        int width
        int height
    }

    post_comments {
        bigint id PK
        bigint post_id FK
        bigint user_id FK
        text comment
        timestamp deleted_at
    }

    post_likes {
        bigint id PK
        bigint post_id FK
        bigint user_id FK
        timestamp created_at
    }

    post_shares {
        bigint id PK
        bigint post_id FK
        bigint sender_id FK
        bigint receiver_id FK
        bigint conversation_id FK
        enum share_type
        string share_token UK
        timestamp expires_at
    }

    statuses {
        bigint id PK
        bigint user_id FK
        enum type
        text content
        string media_path
        string disk
        string background
        timestamp expires_at
    }

    status_views {
        bigint id PK
        bigint status_id FK
        bigint viewer_id FK
        timestamp viewed_at
    }

    users ||--o{ followers : "follower_id"
    users ||--o{ followers : "following_id"
    users ||--o{ blocked_users : "user_id"
    users ||--o{ blocked_users : "blocked_user_id"
    users ||--o{ follow_requests : "sender_id"
    users ||--o{ follow_requests : "receiver_id"
    users ||--o{ friendships : "user_id"
    users ||--o{ friendships : "friend_id"
    users ||--o{ conversations : "created_by"
    users ||--o{ conversation_participants : "user_id"
    conversations ||--o{ conversation_participants : "conversation_id"
    conversations ||--o{ messages : "conversation_id"
    users ||--o{ messages : "sender_id"
    messages ||--o{ message_reads : "message_id"
    users ||--o{ message_reads : "user_id"
    messages ||--o{ message_attachments : "message_id"
    users ||--o{ posts : "user_id"
    posts ||--o{ post_attachments : "post_id"
    posts ||--o{ post_comments : "post_id"
    users ||--o{ post_comments : "user_id"
    posts ||--o{ post_likes : "post_id"
    users ||--o{ post_likes : "user_id"
    posts ||--o{ post_shares : "post_id"
    users ||--o{ post_shares : "sender_id"
    users ||--o{ statuses : "user_id"
    statuses ||--o{ status_views : "status_id"
    users ||--o{ status_views : "viewer_id"
    messages }o--|| posts : "shared_post_id"
```

---

## Table Index

| Table | Purpose | Doc |
|---|---|---|
| `users` | All registered users | [users.md](tables/users.md) |
| `followers` | Directed follow edges | [followers.md](tables/followers.md) |
| `blocked_users` | One-way blocks | [blocked_users.md](tables/blocked_users.md) |
| `follow_requests` | Pending/accepted/rejected requests | [follow_requests.md](tables/follow_requests.md) |
| `friendships` | Two-row mutual friendship index | [friendships.md](tables/friendships.md) |
| `conversations` | Direct + group chat containers | [conversations.md](tables/conversations.md) |
| `conversation_participants` | Membership pivot with wallpaper/admin | [conversations.md](tables/conversations.md) |
| `messages` | Chat messages | [messages.md](tables/messages.md) |
| `message_reads` | Per-message read receipts | [messages.md](tables/messages.md) |
| `message_attachments` | File uploads in chat | [message_attachments.md](tables/message_attachments.md) |
| `posts` | Social feed posts | [posts.md](tables/posts.md) |
| `post_attachments` | File uploads on posts | [post_attachments.md](tables/post_attachments.md) |
| `post_comments` | Comments on posts | [post_comments.md](tables/post_comments.md) |
| `post_likes` | Like toggles on posts | [post_likes.md](tables/post_likes.md) |
| `post_shares` | Share audit log | [post_shares.md](tables/post_shares.md) |
| `statuses` | 24-hour ephemeral statuses | [statuses.md](tables/statuses.md) |
| `status_views` | Who viewed which status | [status_views.md](tables/status_views.md) |

---

## Charset

All tables use `utf8mb4` / `utf8mb4_unicode_ci` — full emoji and Unicode support with no migration needed.

---

## Soft Deletes

Tables with `deleted_at` column (soft-delete via `SoftDeletes` trait):
`users`, `conversations`, `messages`, `posts`, `post_comments`

All other tables use hard deletes (or cascade from parent soft-delete).
