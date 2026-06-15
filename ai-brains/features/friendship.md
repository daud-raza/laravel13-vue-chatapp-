# Feature: Follow Requests → Friendship System

## Overview

Users must send a follow request and have it accepted before they become friends. Friendship is defined as mutual follow. Once friends, users can chat and see each other's posts and statuses. Blocking prevents any interaction.

## Purpose

Replace the implicit one-way follow with an explicit two-way friendship gate — users control who can contact them and see their content.

## User Flow

```mermaid
sequenceDiagram
    participant A as User A
    participant API as Laravel API
    participant B as User B

    A->>API: POST /users/{B}/follow
    API->>API: Create follow_requests row (pending)
    API-->>A: "Follow request sent"

    Note over B: Requests badge appears in nav
    B->>API: GET /follow-requests
    API-->>B: [{ sender: A, status: pending }]

    B->>API: POST /follow-requests/{id}/accept
    API->>API: BEGIN TRANSACTION
    API->>API: insertOrIgnore followers A→B + B→A
    API->>API: insertOrIgnore friendships A,B + B,A
    API->>API: UPDATE follow_requests status=accepted
    API->>API: COMMIT
    API-->>B: "Follow request accepted"

    Note over A,B: Both can now chat + see each other's posts
```

**Rejecting:**
- `POST /follow-requests/{id}/reject` → row marked `rejected` (or deleted)
- A is not notified (by design)

**Cancelling (sender):**
- The sender can re-send a request if the previous one was rejected (the old rejected row is deleted on new request)

**Unfollowing:**
- `DELETE /users/{id}/follow` — removes the friendship rows in both tables (both directions)
- Also removes any associated follow request row

**Blocking:**
- `POST /users/{id}/block` — creates a row in `blocked_users`
- Automatically removes any friendship/follow relationship
- Blocked user cannot send a follow request or initiate a chat

## Database Tables Used

| Table | Role |
|---|---|
| `follow_requests` | Tracks pending/accepted/rejected requests per ordered pair |
| `followers` | Two rows per friendship (A→B + B→A) |
| `friendships` | Two rows per friendship — O(1) `isFriend()` lookup |
| `blocked_users` | One-way block records |

## API Endpoints

| Method | Path | Description |
|---|---|---|
| POST | `/users/{id}/follow` | Send a follow request |
| DELETE | `/users/{id}/follow` | Unfollow / cancel friendship |
| GET | `/follow-requests` | Incoming pending requests |
| GET | `/follow-requests/outgoing` | Outgoing requests I sent |
| GET | `/follow-requests/count` | Count of pending incoming requests |
| POST | `/follow-requests/{id}/accept` | Accept a request |
| POST | `/follow-requests/{id}/reject` | Reject a request |
| POST | `/users/{id}/block` | Block a user |
| DELETE | `/users/{id}/block` | Unblock a user |

## Frontend Components

| Component | Purpose |
|---|---|
| `AppLayout.vue` | Requests nav badge (pink dot with count) |
| `RequestsPage.vue` | Inbox of incoming requests with Accept/Reject |
| `UserCard.vue` / `UserListItem.vue` | "Follow" / "Pending" / "Friends" button states |
| `UserProfilePage.vue` | Follow button + friendship status indicator |

## Authorization Rules

- Only the receiver of a follow request can accept or reject it
- Blocked users cannot send requests or messages to the blocker
- Chat creation is gated: `ChatService` throws `InvalidActionException` if the two users are not friends

## Edge Cases

- **Concurrent accept**: `FriendshipService::accept` uses `DB::transaction` + `lockForUpdate` on the request row. A second concurrent accept on the same request sees `status !== 'pending'` and returns without double-writing rows.
- **Re-request after rejection**: The old rejected row is deleted (or overwritten) before the new pending row is inserted.
- **Friendship on follow-back (legacy)**: The old codebase allowed one-way follow. The friendship system replaced this — only mutual acceptance creates a friendship. Existing follower rows from before the friendship migration are not automatically converted.
- **`isFriend()` helper**: `User::isFriend($otherId)` queries `friendships WHERE user_id=$this->id AND friend_id=$otherId` — single indexed lookup.

## Performance Considerations

- UNIQUE constraint on `follow_requests(sender_id, receiver_id)` prevents duplicates at DB level
- `friendships` and `followers` both have indexes on `user_id` for efficient membership queries
- `insertOrIgnore` used for the double-write on accept — idempotent and avoids duplicate-key errors

## Future Enhancements

- Follow request notifications (push or in-app)
- Mutual friends display on user profile
- Suggested friends (friends-of-friends)
- Close friends / restricted list
