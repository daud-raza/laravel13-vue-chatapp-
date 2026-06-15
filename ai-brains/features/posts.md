# Feature: Posts / Feed System

## Overview

A followers-only social feed. Users can publish text posts with optional image/PDF attachments, comment on posts, and see posts from people they are friends with (mutual follow). Posts are visible only to the author's followers (and the author themselves).

## Purpose

Enable social content sharing within the friend network — a private timeline visible only to connected users.

## User Flow

**Creating a post:**
1. User navigates to `/posts`
2. Clicks "New Post" button
3. Enters text content (optional) and/or attaches files
4. Submits → `POST /posts` (multipart if files present)
5. New post appears at the top of the feed

**Viewing the feed:**
1. Feed loads on `/posts` — shows posts from followed users + own posts, newest first
2. Cursor pagination — "Load more" appends older posts
3. Each post shows: author avatar (→ profile), name, timestamp, content, attachments, like count, comment count, share button

**Viewing a profile's posts:**
1. Navigate to `/users/{id}`
2. `UserProfilePage` calls `GET /users/{id}/posts`
3. Only shown if the viewer follows the profile owner (or is the owner)

**Comments:**
1. Click comment count → `PostCommentsModal.vue` opens
2. Loads comments (length-aware paginated)
3. User types a comment and submits → appended to list

## Database Tables Used

| Table | Role |
|---|---|
| `posts` | Post record (user_id, content, soft-delete) |
| `post_attachments` | Files attached to the post |
| `post_comments` | Comments on posts (user_id, post_id, comment text) |
| `post_likes` | Like join table (post_id, user_id, UNIQUE) |
| `followers` | Used in feed query to determine visible posts |

## API Endpoints

| Method | Path | Description |
|---|---|---|
| GET | `/posts` | Paginated feed (followers + own, cursor) |
| POST | `/posts` | Create post (multipart for files) |
| GET | `/posts/{id}` | Single post detail |
| PUT | `/posts/{id}` | Update post content (author only) |
| DELETE | `/posts/{id}` | Soft-delete post (author only) |
| GET | `/users/{id}/posts` | Profile's posts (follow-gated) |
| GET | `/posts/{id}/comments` | Paginated comments |
| POST | `/posts/{id}/comments` | Add a comment |
| PUT | `/comments/{id}` | Edit own comment |
| DELETE | `/comments/{id}` | Delete own comment |
| POST | `/posts/{id}/like` | Toggle like (see likes.md) |

## Frontend Components

| Component | Purpose |
|---|---|
| `PostsPage.vue` | Feed page with create form and post list |
| `PostCard.vue` | Single post: header, content, attachments, like/comment/share footer |
| `PostAttachments.vue` | Image grid or file list for post attachments |
| `PostCommentsModal.vue` | Slide-in comment panel |
| `SharePostModal.vue` | Post sharing modal (see post-sharing.md) |

## Authorization Rules

- `PostPolicy`:
  - `view`: author OR viewer follows the author
  - `update`: author only
  - `delete`: author only
- Comments: `PostCommentPolicy` — `update/delete` for comment author only
- The feed query is pre-filtered to following IDs — no extra policy check needed per post

## Edge Cases

- **Attachment-only posts**: `content` is nullable — a post can be images/files with no text.
- **N+1 for liked_by_me**: The feed uses `withCount(['likes as liked_by_me' => fn($q) => $q->where('user_id', $viewerId)])` — a single subquery per page, not per post.
- **Soft deletes**: Deleted posts are not shown in feeds. Comments on deleted posts cascade-delete.
- **can_modify flag**: `PostResource` includes `can_modify: $user->id === $post->user_id` so the frontend shows the ⋯ menu only to the author.

## Performance Considerations

- Cursor pagination for the feed — efficient on large tables compared to OFFSET
- `withCount(['comments', 'likes'])` + `liked_by_me` subquery in a single query per page
- `[user_id, created_at]` compound index on `posts` table for efficient feed queries
- Eager-load `user`, `attachments` with every post query

## Future Enhancements

- Post editing with history
- Hashtags / mentions
- Trending posts
- Post bookmarks
- Notification on comment/like
- Video post support
