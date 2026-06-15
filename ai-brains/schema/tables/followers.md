# Table: followers

## Purpose

Directed follow relationship used by feed queries. Each row represents "follower_id follows following_id". Friendship creates two rows (both directions). One-way follows are not possible in the current system — follow is only established through friendship acceptance.

## Columns

| Column | Type | Nullable | Default | Notes |
|---|---|---|---|---|
| `id` | bigint unsigned | NO | auto | PK |
| `follower_id` | bigint unsigned | NO | — | FK → users(id) cascadeOnDelete |
| `following_id` | bigint unsigned | NO | — | FK → users(id) cascadeOnDelete |
| `created_at` | timestamp | NO | CURRENT_TIMESTAMP | No `updated_at` |

## Indexes

| Name | Columns | Type |
|---|---|---|
| PRIMARY | `id` | PK |
| UNIQUE | `(follower_id, following_id)` | UNIQUE |
| `followers_follower_id_index` | `follower_id` | INDEX |
| `followers_following_id_index` | `following_id` | INDEX |

## Notes

- No `updated_at` column
- `User::following()` → BelongsToMany via `followers` pivot (follower_id = me, following_id = them)
- `User::followers()` → BelongsToMany via `followers` pivot (following_id = me, follower_id = them)
- Feed query: `Post::whereIn('user_id', $user->following()->pluck('following_id')->push($user->id))`
- Written with `insertOrIgnore` so concurrent friendship accepts don't fail on the UNIQUE constraint

## Migration

`2024_01_01_000001_create_followers_table.php`
