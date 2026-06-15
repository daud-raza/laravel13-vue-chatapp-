# Table: post_attachments

## Purpose

Stores metadata for files attached to posts. Same pattern as `message_attachments` but linked to posts.

## Columns

| Column | Type | Nullable | Default | Notes |
|---|---|---|---|---|
| `id` | bigint unsigned | NO | auto | PK |
| `post_id` | bigint unsigned | NO | — | FK → posts(id) cascadeOnDelete |
| `disk` | varchar(255) | NO | 'public' | |
| `file_name` | varchar(255) | NO | — | Original filename |
| `file_path` | varchar(255) | NO | — | Storage path |
| `file_type` | varchar(255) | NO | — | MIME type |
| `kind` | varchar(255) | NO | — | `'image'` or `'file'` |
| `file_size` | bigint unsigned | NO | — | Bytes |
| `width` | int unsigned | YES | NULL | Images only |
| `height` | int unsigned | YES | NULL | Images only |
| `created_at` | timestamp | YES | NULL | |
| `updated_at` | timestamp | YES | NULL | |

## Indexes

| Name | Columns | Type |
|---|---|---|
| PRIMARY | `id` | PK |
| `post_attachments_post_id_index` | `post_id` | INDEX |

## Notes

- Column naming differs slightly from `message_attachments` (`file_name` vs `original_name`, `file_path` vs `path`, `file_type` vs `mime_type`, `file_size` vs `size`) — this is a historical inconsistency. Both serve the same purpose.
- Files stored under `post-attachments/{year}/{month}/` on the public disk

## Migration

`2026_06_15_100002_create_post_attachments_table.php`
