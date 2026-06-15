# Table: status_views

## Purpose

Records which users have viewed which statuses. One row per (status, viewer) pair — prevents double-counting and drives the "seen" ring logic.

## Columns

| Column | Type | Nullable | Default | Notes |
|---|---|---|---|---|
| `id` | bigint unsigned | NO | auto | PK |
| `status_id` | bigint unsigned | NO | — | FK → statuses(id) cascadeOnDelete |
| `viewer_id` | bigint unsigned | NO | — | FK → users(id) cascadeOnDelete |
| `viewed_at` | timestamp | NO | — | Explicit timestamp (not `useCurrent`) |

## Indexes

| Name | Columns | Type |
|---|---|---|
| PRIMARY | `id` | PK |
| UNIQUE | `(status_id, viewer_id)` | UNIQUE |
| `status_views_viewer_id_index` | `viewer_id` | INDEX |

## Notes

- No `created_at`/`updated_at` — only `viewed_at`
- UNIQUE constraint + `insertOrIgnore` ensures idempotent mark-viewed calls (viewer opening the same status twice doesn't create duplicate rows or throw an error)
- The owner's own views are skipped at the application layer (`!is_own` check in `StatusViewer.vue`)
- View count: `$status->views()->count()` — no denormalized counter
- Viewer list (analytics): `$status->views()->with('viewer')->orderBy('viewed_at')->get()`

## Migration

`2026_06_15_110002_create_status_views_table.php`
