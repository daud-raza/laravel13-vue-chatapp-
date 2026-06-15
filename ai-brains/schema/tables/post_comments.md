# Table: post_comments

## Purpose

Comments on posts. Each comment belongs to one post and one user. Soft-deleted when removed.

## Columns

| Column | Type | Nullable | Default | Notes |
|---|---|---|---|---|
| `id` | bigint unsigned | NO | auto | PK |
| `post_id` | bigint unsigned | NO | — | FK → posts(id) cascadeOnDelete |
| `user_id` | bigint unsigned | NO | — | FK → users(id) cascadeOnDelete |
| `comment` | text | NO | — | Comment text |
| `created_at` | timestamp | YES | NULL | |
| `updated_at` | timestamp | YES | NULL | |
| `deleted_at` | timestamp | YES | NULL | Soft delete |

## Indexes

| Name | Columns | Type |
|---|---|---|
| PRIMARY | `id` | PK |
| `post_comments_post_id_index` | `post_id` | INDEX |
| `post_comments_post_id_created_at_index` | `(post_id, created_at)` | INDEX |

## Notes

- `comments_count` is denormalized via `withCount('comments')` in post queries
- `PostCommentPolicy`: only the comment author can update or delete their comment
- Length-aware pagination (not cursor) — UI shows "X of Y" count

## Migration

`2026_06_15_100003_create_post_comments_table.php`
