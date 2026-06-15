# Table: users

## Purpose

Central user table. Every other table in the system references users via foreign key.

## Columns

| Column | Type | Nullable | Default | Notes |
|---|---|---|---|---|
| `id` | bigint unsigned | NO | auto | PK |
| `name` | varchar(255) | NO | — | Display name |
| `username` | varchar(255) | NO | — | Unique login handle |
| `email` | varchar(255) | NO | — | Unique email |
| `email_verified_at` | timestamp | YES | NULL | |
| `password` | varchar(255) | NO | — | bcrypt hash |
| `bio` | text | YES | NULL | Profile bio |
| `avatar` | varchar(255) | YES | NULL | Storage path on `public` disk |
| `is_online` | tinyint(1) | NO | 0 | Updated by online presence events |
| `last_seen_at` | timestamp | YES | NULL | Set on UserOffline broadcast |
| `remember_token` | varchar(100) | YES | NULL | Laravel remember-me |
| `created_at` | timestamp | YES | NULL | |
| `updated_at` | timestamp | YES | NULL | |
| `deleted_at` | timestamp | YES | NULL | Soft delete |

## Indexes

| Name | Columns | Type |
|---|---|---|
| PRIMARY | `id` | PK |
| `users_username_unique` | `username` | UNIQUE |
| `users_email_unique` | `email` | UNIQUE |

## Relationships

| Relation | Table | Type | Notes |
|---|---|---|---|
| followers | `followers.follower_id` | has-many | Users I follow |
| following | `followers.following_id` | has-many | Users who follow me |
| blocked | `blocked_users.user_id` | has-many | Users I blocked |
| conversations | `conversation_participants.user_id` | belongs-to-many | Conversations I'm in |
| messages | `messages.sender_id` | has-many | Messages I sent |
| posts | `posts.user_id` | has-many | Posts I authored |
| statuses | `statuses.user_id` | has-many | My 24h statuses |
| friendships | `friendships.user_id` | has-many | My friends (two rows per pair) |

## Accessor

`avatar_url` — returns `Storage::disk('public')->url($avatar)` if avatar is set, else a placeholder URL.

## Key Methods

| Method | Description |
|---|---|
| `isFriend($userId)` | Queries `friendships` for one row — O(1) |
| `hasBlocked($userId)` | Checks `blocked_users` |
| `isBlockedBy($userId)` | Checks `blocked_users` in reverse |
| `following()` | BelongsToMany via `followers` pivot |
| `followers()` | BelongsToMany via `followers` pivot (reverse) |

## Migration

`0001_01_01_000000_create_users_table.php`
