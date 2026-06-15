# Tables: conversations + conversation_participants

## Table: conversations

### Purpose

Container for both direct (1-to-1) and group chats. A "group" is simply a conversation with `type='group'` and additional metadata columns (`name`, `description`, `avatar`). There is no separate Group model.

### Columns

| Column | Type | Nullable | Default | Notes |
|---|---|---|---|---|
| `id` | bigint unsigned | NO | auto | PK |
| `type` | enum('direct','group') | NO | 'direct' | |
| `created_by` | bigint unsigned | NO | — | FK → users(id) cascadeOnDelete |
| `name` | varchar(255) | YES | NULL | Groups only |
| `description` | text | YES | NULL | Groups only |
| `avatar` | varchar(255) | YES | NULL | Groups only — storage path |
| `last_message_at` | timestamp | YES | NULL | Updated on each new message |
| `created_at` | timestamp | YES | NULL | |
| `updated_at` | timestamp | YES | NULL | |
| `deleted_at` | timestamp | YES | NULL | Soft delete |

### Indexes

| Name | Columns | Type |
|---|---|---|
| PRIMARY | `id` | PK |
| `conversations_created_by_index` | `created_by` | INDEX |
| `conversations_last_message_at_index` | `last_message_at` | INDEX |

### Key Methods

| Method | Description |
|---|---|
| `isGroup()` | `$this->type === 'group'` |
| `hasParticipant($userId)` | Checks `conversation_participants` |
| `isAdmin($userId)` | Checks `is_admin` on participant pivot |
| `getOtherParticipant($userId)` | Returns the other participant for direct conversations |

### Migrations

- `2024_01_01_000003_create_conversations_table.php` — base table (direct only)
- `2024_01_03_000001_add_group_fields_to_conversations.php` — adds `name`, `description`, `avatar`, extends type enum to include 'group'

---

## Table: conversation_participants

### Purpose

Pivot table linking users to conversations. Carries per-user state: when they joined, when they left, their wallpaper choice, and their admin status.

### Columns

| Column | Type | Nullable | Default | Notes |
|---|---|---|---|---|
| `id` | bigint unsigned | NO | auto | PK |
| `conversation_id` | bigint unsigned | NO | — | FK → conversations(id) cascadeOnDelete |
| `user_id` | bigint unsigned | NO | — | FK → users(id) cascadeOnDelete |
| `joined_at` | timestamp | NO | CURRENT_TIMESTAMP | |
| `left_at` | timestamp | YES | NULL | Null while active member |
| `wallpaper` | varchar(255) | YES | NULL | Predefined key or storage path |
| `is_admin` | tinyint(1) | NO | 0 | Group admin flag |

### Indexes

| Name | Columns | Type |
|---|---|---|
| PRIMARY | `id` | PK |
| UNIQUE | `(conversation_id, user_id)` | UNIQUE |
| `conversation_participants_user_id_index` | `user_id` | INDEX |

### Migrations

- `2024_01_01_000004_create_conversation_participants_table.php`
- `2024_01_02_000001_add_wallpaper_to_conversation_participants.php` — adds `wallpaper`
- `2024_01_03_000001_add_group_fields_to_conversations.php` — adds `is_admin`
