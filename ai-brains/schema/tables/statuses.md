# Table: statuses

## Purpose

24-hour ephemeral statuses (stories). Automatically excluded from feeds once `expires_at` passes. Supports text with background color, image upload, and link types.

## Columns

| Column | Type | Nullable | Default | Notes |
|---|---|---|---|---|
| `id` | bigint unsigned | NO | auto | PK |
| `user_id` | bigint unsigned | NO | — | FK → users(id) cascadeOnDelete |
| `type` | enum('text','image','link') | NO | 'text' | |
| `content` | text | YES | NULL | Text body, caption (image), or URL (link) |
| `media_path` | varchar(255) | YES | NULL | Storage path for image type |
| `disk` | varchar(255) | NO | 'public' | |
| `background` | varchar(255) | YES | NULL | CSS color/gradient for text status backgrounds |
| `expires_at` | timestamp | NO | — | Set to `created_at + 24 hours` |
| `created_at` | timestamp | YES | NULL | |
| `updated_at` | timestamp | YES | NULL | |

## Indexes

| Name | Columns | Type |
|---|---|---|
| PRIMARY | `id` | PK |
| `statuses_user_id_index` | `user_id` | INDEX |
| `statuses_expires_at_index` | `expires_at` | INDEX |
| `statuses_user_id_expires_at_index` | `(user_id, expires_at)` | INDEX |

## Notes

- All queries include `WHERE expires_at > NOW()` to exclude expired statuses
- The compound index `(user_id, expires_at)` makes per-user active status queries very efficient
- `media_path` is only set for `type='image'`; `background` is only set for `type='text'`
- No soft delete — expired statuses are purged by a scheduled job (or left to accumulate; they're filtered by `expires_at`)

## Migration

`2026_06_15_110001_create_statuses_table.php`
