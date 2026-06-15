# Social Graph Architecture

## Overview

The social graph has three layers:
1. **Follow requests** — directed, pending until accepted or rejected
2. **Followers / Following** — the mutual-follow relationship (written on friendship acceptance)
3. **Friendships** — a normalized two-row index for O(1) `isFriend()` lookups
4. **Blocked users** — one-way block preventing interaction

Friendship in this app means **mutual follow**: when A accepts B's request, both A→B and B→A rows are written to `followers`. The `friendships` table mirrors this with two rows for efficient directional lookups.

---

## Follow Request Flow

```mermaid
stateDiagram-v2
    [*] --> Pending: A sends follow request to B
    Pending --> Accepted: B accepts
    Pending --> Rejected: B rejects
    Accepted --> [*]: Both followers rows + friendships rows written
    Rejected --> [*]: Request row deleted or marked rejected
```

```mermaid
sequenceDiagram
    participant A as User A
    participant API as Laravel API
    participant DB as Database

    A->>API: POST /users/{B}/follow
    API->>DB: INSERT follow_requests (sender=A, receiver=B, status=pending)
    API-->>A: 201 { message: "Follow request sent" }

    Note over B: B sees pending request in /follow-requests

    B->>API: POST /follow-requests/{id}/accept
    API->>DB: BEGIN TRANSACTION
    API->>DB: SELECT FOR UPDATE (prevent race)
    API->>DB: INSERT followers (A→B) + (B→A) via insertOrIgnore
    API->>DB: INSERT friendships (A,B) + (B,A) via insertOrIgnore
    API->>DB: UPDATE follow_requests SET status=accepted
    API->>DB: COMMIT
    API-->>B: 200 { message: "Follow request accepted" }
```

---

## Tables

| Table | Rows per pair | Purpose |
|---|---|---|
| `follow_requests` | 1 | Tracks pending/accepted/rejected state |
| `followers` | 2 (one per direction) | Powers "following" feed queries |
| `friendships` | 2 (one per direction) | Powers `isFriend()` check |
| `blocked_users` | 1 (one direction) | Prevents messages and follow from blocked user |

---

## Why Two Rows?

The `followers` and `friendships` tables each store **two rows per pair** (A→B and B→A). This makes the common query pattern efficient:

```sql
-- "Is A friends with B?" — single indexed lookup
SELECT 1 FROM friendships WHERE user_id = A AND friend_id = B LIMIT 1;

-- "All of A's friends" — single indexed scan
SELECT friend_id FROM friendships WHERE user_id = A;
```

Without the reverse row, "all of A's friends" would require a UNION of both directions.

---

## Feed Visibility Rules

| Content | Visible to |
|---|---|
| Posts | Author + their mutual friends (followers) |
| Statuses | Author + their mutual friends |
| User profile | Any authenticated user |
| Private conversations | Participants only |

The feed query uses `following()` relationship, which reads from the `followers` table:

```php
$followingIds = $user->following()->pluck('following_id');
Post::whereIn('user_id', $followingIds->push($user->id))...
```

Because friendship acceptance writes both `followers` rows, the feed correctly shows posts from friends without any special casing.

---

## Blocking

Blocked users cannot:
- Send a follow request to the blocker
- Start a direct conversation with the blocker
- See the blocker's posts/statuses in their feed

`ChatService` checks `$initiator->hasBlocked($recipient)` and `$recipient->hasBlocked($initiator)` before creating a conversation. `UserService` checks blocking before sending follow requests.

---

## Frontend Requests Tab

`AppLayout.vue` shows a badge on the **Requests** nav item when `requestsStore.pendingCount > 0`. The count is fetched on mount and after accepting/rejecting requests.

`RequestsPage.vue` shows the inbox of incoming follow requests with Accept/Reject buttons.
