# Feature: Post Likes

## Overview

Users can like and unlike posts. The like button uses optimistic UI — the count and state update instantly on click, then reconcile with the server response (or roll back on failure).

## Purpose

Provide lightweight positive-reaction feedback on posts without requiring a comment.

## User Flow

1. User sees a post with a heart icon showing like count
2. Click the heart → count increments immediately (optimistic)
3. If already liked → count decrements immediately (optimistic unlike)
4. API call fires in background
5. Server confirms → UI reconciles with authoritative count
6. Server error → UI rolls back to previous state

## Database Tables Used

| Table | Role |
|---|---|
| `post_likes` | `(post_id, user_id)` with UNIQUE constraint — one like per user per post |

## API Endpoints

| Method | Path | Description |
|---|---|---|
| POST | `/posts/{id}/like` | Toggle like. Returns `{ liked: bool, likes_count: int }` |

Same endpoint handles both like and unlike (server checks if a row exists, inserts or deletes accordingly).

## Frontend Components

| Component | Purpose |
|---|---|
| `PostCard.vue` | Contains the like button and count; handles optimistic toggle |

Key implementation in `PostCard.vue`:
```js
async function toggleLike() {
    if (liking.value) return;           // guard against double-click
    liking.value = true;
    const prevLiked = props.post.liked;
    const prevCount = props.post.likes_count || 0;
    props.post.liked = !prevLiked;      // optimistic flip
    props.post.likes_count = prevCount + (prevLiked ? -1 : 1);
    try {
        const { data } = await postsApi.toggleLike(props.post.id);
        props.post.liked = data.liked;           // reconcile
        props.post.likes_count = data.likes_count;
    } catch {
        props.post.liked = prevLiked;            // rollback
        props.post.likes_count = prevCount;
    } finally {
        liking.value = false;
    }
}
```

## Authorization Rules

- Only authenticated users can like
- `PostPolicy::view` is enforced before toggling — you can only like posts you can see (own or from a user you follow)

## Edge Cases

- **Race condition on double-click**: `liking` ref guards against a second in-flight request while the first is pending. Only one toggle request at a time.
- **Race condition on server**: `insertOrIgnore` + a conditional delete means concurrent requests from different devices are safe — no duplicate rows possible due to UNIQUE constraint.
- **`liked_by_me` in feed response**: The feed API returns the per-viewer liked state as `liked_by_me` (from a `withCount` subquery). `PostResource` maps this to `liked: (bool)`.

## Performance Considerations

- UNIQUE index on `(post_id, user_id)` makes the existence check implicit — `insertOrIgnore` is a single query
- The `liked_by_me` flag is a subquery aggregation in the feed SELECT, not N individual queries
- `post_likes` has separate indexes on `post_id` and `user_id` for efficient count and "did I like" lookups

## Future Enhancements

- Reaction types (love, laugh, wow, etc.) instead of a single like
- Like notifications
- List of who liked a post
- Dislike / downvote
