# Table: post_likes

## Purpose

Records which users have liked which posts. UNIQUE constraint ensures one like per user per post. Used for toggle-like (insert or delete).

## Columns

| Column | Type | Nullable | Default | Notes |
|---|---|---|---|---|
| `id` | bigint unsigned | NO | auto | PK |
| `post_id` | bigint unsigned | NO | — | FK → posts(id) cascadeOnDelete |
| `user_id` | bigint unsigned | NO | — | FK → users(id) cascadeOnDelete |
| `created_at` | timestamp | YES | NULL | No `updated_at` — likes are immutable |

## Indexes

| Name | Columns | Type |
|---|---|---|
| PRIMARY | `id` | PK |
| UNIQUE | `(post_id, user_id)` | UNIQUE |
| `post_likes_post_id_index` | `post_id` | INDEX |
| `post_likes_user_id_index` | `user_id` | INDEX |

## Notes

- No `updated_at` column — this table only has `created_at`
- Toggle logic: check existence → `insertOrIgnore` (like) or `DELETE` (unlike)
- Per-user liked status in feed: `withCount(['likes as liked_by_me' => fn($q) => $q->where('user_id', $viewerId)])` — returns 0 or 1, cast to bool in the resource
- `likes_count` computed via `withCount('likes')` on post queries

## Migration

`2026_06_15_140001_create_post_likes_table.php`
