# Table: blocked_users

## Purpose

Records one-way blocks. `user_id` has blocked `blocked_user_id`. The blocked user cannot send messages to or follow the blocker.

## Columns

| Column | Type | Nullable | Default | Notes |
|---|---|---|---|---|
| `id` | bigint unsigned | NO | auto | PK |
| `user_id` | bigint unsigned | NO | — | FK → users(id) cascadeOnDelete — the blocker |
| `blocked_user_id` | bigint unsigned | NO | — | FK → users(id) cascadeOnDelete — the blocked user |
| `created_at` | timestamp | YES | NULL | |
| `updated_at` | timestamp | YES | NULL | |

## Indexes

| Name | Columns | Type |
|---|---|---|
| PRIMARY | `id` | PK |
| UNIQUE | `(user_id, blocked_user_id)` | UNIQUE |

## Notes

- `User::hasBlocked($id)` queries `WHERE user_id = $this->id AND blocked_user_id = $id`
- `User::isBlockedBy($id)` queries the reverse direction
- `ChatService` checks both directions before allowing conversation creation
- `UserService` checks blocking before allowing a follow request

## Migration

`2024_01_01_000002_create_blocked_users_table.php`
