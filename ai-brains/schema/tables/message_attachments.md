# Table: message_attachments

## Purpose

Stores metadata for files attached to chat messages. One row per file. Actual files are on the `public` disk.

## Columns

| Column | Type | Nullable | Default | Notes |
|---|---|---|---|---|
| `id` | bigint unsigned | NO | auto | PK |
| `message_id` | bigint unsigned | NO | — | FK → messages(id) cascadeOnDelete |
| `disk` | varchar(255) | NO | 'public' | Laravel filesystem disk name |
| `path` | varchar(255) | NO | — | Path on the disk (e.g. `attachments/2026/06/uuid.jpg`) |
| `original_name` | varchar(255) | NO | — | User-facing filename as uploaded |
| `mime_type` | varchar(255) | NO | — | Full MIME type (e.g. `image/jpeg`) |
| `kind` | varchar(255) | NO | — | `'image'` or `'file'` |
| `size` | bigint unsigned | NO | — | File size in bytes |
| `width` | int unsigned | YES | NULL | Image width in pixels (images only) |
| `height` | int unsigned | YES | NULL | Image height in pixels (images only) |
| `created_at` | timestamp | YES | NULL | |
| `updated_at` | timestamp | YES | NULL | |

## Indexes

| Name | Columns | Type |
|---|---|---|
| PRIMARY | `id` | PK |
| `message_attachments_message_id_index` | `message_id` | INDEX |

## Notes

- `kind` drives rendering logic: `'image'` → inline preview; `'file'` → download card
- `width` and `height` are stored at upload time (via `getimagesize()`) so the frontend can pre-allocate layout space without waiting for the image to load
- The public URL is built with `Storage::disk($disk)->url($path)`
- `SharedMediaService` queries this table for the Shared Media Panel using `WHERE kind = 'image'` or `WHERE kind = 'file'`

## Migration

`2026_06_15_000001_create_message_attachments_table.php`
