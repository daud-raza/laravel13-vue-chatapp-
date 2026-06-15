# Table: follow_requests

## Purpose

Tracks follow requests between users. One row per ordered (sender, receiver) pair. The state machine: pending → accepted | rejected.

## Columns

| Column | Type | Nullable | Default | Notes |
|---|---|---|---|---|
| `id` | bigint unsigned | NO | auto | PK |
| `sender_id` | bigint unsigned | NO | — | FK → users(id) cascadeOnDelete |
| `receiver_id` | bigint unsigned | NO | — | FK → users(id) cascadeOnDelete |
| `status` | enum('pending','accepted','rejected') | NO | 'pending' | |
| `created_at` | timestamp | YES | NULL | |
| `updated_at` | timestamp | YES | NULL | |

## Indexes

| Name | Columns | Type |
|---|---|---|
| PRIMARY | `id` | PK |
| UNIQUE | `(sender_id, receiver_id)` | UNIQUE |
| `follow_requests_receiver_id_index` | `receiver_id` | INDEX |
| `follow_requests_sender_id_index` | `sender_id` | INDEX |
| `follow_requests_status_index` | `status` | INDEX |

## Notes

- UNIQUE on `(sender_id, receiver_id)` prevents duplicate requests at DB level
- On accept: `FriendshipService::accept` wraps the full operation in a `DB::transaction` with `lockForUpdate` to prevent race conditions on concurrent accepts
- On reject: row is updated to `status=rejected` (kept for history) or deleted (implementation detail)
- Frontend shows pending count badge via `GET /follow-requests/count`

## Migration

`2026_06_15_130001_create_follow_requests_table.php`
