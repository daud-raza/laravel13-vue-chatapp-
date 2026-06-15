# Table: friendships

## Purpose

Normalized two-row representation of mutual friendship. When A and B become friends, two rows are inserted: `(user_id=A, friend_id=B)` and `(user_id=B, friend_id=A)`. This makes `isFriend()` a single indexed lookup.

## Columns

| Column | Type | Nullable | Default | Notes |
|---|---|---|---|---|
| `id` | bigint unsigned | NO | auto | PK |
| `user_id` | bigint unsigned | NO | — | FK → users(id) cascadeOnDelete |
| `friend_id` | bigint unsigned | NO | — | FK → users(id) cascadeOnDelete |
| `created_at` | timestamp | YES | NULL | |
| `updated_at` | timestamp | YES | NULL | |

## Indexes

| Name | Columns | Type |
|---|---|---|
| PRIMARY | `id` | PK |
| UNIQUE | `(user_id, friend_id)` | UNIQUE |
| `friendships_user_id_index` | `user_id` | INDEX |
| `friendships_friend_id_index` | `friend_id` | INDEX |

## Notes

- Always written in pairs: A→B and B→A. A single `insertOrIgnore` call inserts both in one statement.
- `User::isFriend($id)` queries `WHERE user_id = $this->id AND friend_id = $id` — single row lookup
- On unfollow: both rows are deleted (the `UserService` removes both directions)
- On accept: written together with the `followers` rows in the same transaction

## Relationship to followers table

| Table | Purpose |
|---|---|
| `followers` | Powers feed queries (`following()` relationship) |
| `friendships` | Powers `isFriend()` check |

Both are written on friendship acceptance. They are redundant data but serve different query patterns efficiently.

## Migration

`2026_06_15_130002_create_friendships_table.php`
