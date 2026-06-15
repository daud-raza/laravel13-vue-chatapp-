# Tables: messages + message_reads

## Table: messages

### Purpose

Individual chat messages. Supports text, image, file, and shared-post message types. `body` is nullable to allow attachment-only or post-share-only messages.

### Columns

| Column | Type | Nullable | Default | Notes |
|---|---|---|---|---|
| `id` | bigint unsigned | NO | auto | PK |
| `conversation_id` | bigint unsigned | NO | — | FK → conversations(id) cascadeOnDelete |
| `sender_id` | bigint unsigned | NO | — | FK → users(id) cascadeOnDelete |
| `body` | text | YES | NULL | Nullable since `2026_06_15_000002` migration |
| `type` | enum('text','image','file','post') | NO | 'text' | `post` added by shared-post migration |
| `shared_post_id` | bigint unsigned | YES | NULL | FK → posts(id) nullOnDelete |
| `metadata` | json | YES | NULL | Reserved for future structured data |
| `created_at` | timestamp | YES | NULL | |
| `updated_at` | timestamp | YES | NULL | |
| `deleted_at` | timestamp | YES | NULL | Soft delete (is_deleted accessor) |

### Indexes

| Name | Columns | Type |
|---|---|---|
| PRIMARY | `id` | PK |
| `messages_conversation_id_index` | `conversation_id` | INDEX |
| `messages_sender_id_index` | `sender_id` | INDEX |
| `messages_created_at_index` | `created_at` | INDEX |
| `messages_shared_post_id_index` | `shared_post_id` | INDEX |

### Migrations

- `2024_01_01_000005_create_messages_table.php` — base table
- `2026_06_15_000002_make_messages_body_nullable.php` — makes `body` nullable
- `2026_06_15_120001_add_shared_post_to_messages.php` — adds `shared_post_id`, extends type enum

### Notes

- `is_deleted` is a virtual accessor: `!!$this->deleted_at`
- `MessageResource` includes `read_by` (array of user IDs who have read), `attachments`, and `shared_post` (embedded `PostResource`)
- Cursor pagination on `created_at` for message history

---

## Table: message_reads

### Purpose

Tracks which users have read which messages. One row per (message, user) pair — used for read receipt ticks.

### Columns

| Column | Type | Nullable | Default | Notes |
|---|---|---|---|---|
| `id` | bigint unsigned | NO | auto | PK |
| `message_id` | bigint unsigned | NO | — | FK → messages(id) cascadeOnDelete |
| `user_id` | bigint unsigned | NO | — | FK → users(id) cascadeOnDelete |
| `read_at` | timestamp | NO | CURRENT_TIMESTAMP | |

### Indexes

| Name | Columns | Type |
|---|---|---|
| PRIMARY | `id` | PK |
| UNIQUE | `(message_id, user_id)` | UNIQUE |
| `message_reads_user_id_index` | `user_id` | INDEX |

### Notes

- No `updated_at` — read receipts are immutable (once read, always read)
- `MessagesRead` event is broadcast when the recipient marks messages read
- The double-tick turns indigo when `read_by` contains any user ID other than the sender
