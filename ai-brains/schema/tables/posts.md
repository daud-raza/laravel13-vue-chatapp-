# Table: posts

## Purpose

Social feed posts authored by users. Visible only to the author and their mutual friends (followers). Content is optional — a post can be attachment-only.

## Columns

| Column | Type | Nullable | Default | Notes |
|---|---|---|---|---|
| `id` | bigint unsigned | NO | auto | PK |
| `user_id` | bigint unsigned | NO | — | FK → users(id) cascadeOnDelete |
| `content` | text | YES | NULL | Text body (nullable for attachment-only posts) |
| `created_at` | timestamp | YES | NULL | |
| `updated_at` | timestamp | YES | NULL | |
| `deleted_at` | timestamp | YES | NULL | Soft delete |

## Indexes

| Name | Columns | Type |
|---|---|---|
| PRIMARY | `id` | PK |
| `posts_user_id_index` | `user_id` | INDEX |
| `posts_created_at_index` | `created_at` | INDEX |
| `posts_user_id_created_at_index` | `(user_id, created_at)` | INDEX |

## Notes

- Feed query: `WHERE user_id IN ($followingIds) ORDER BY created_at DESC` — uses the compound index
- `can_modify` virtual field in `PostResource`: `$authUser->id === $post->user_id`
- `liked` virtual field: derived from `liked_by_me` subquery count (`> 0 → true`)
- Cursor pagination is used for the feed (not offset-based)

## Migration

`2026_06_15_100001_create_posts_table.php`
