# AI Brains — Project Knowledge Base

This folder is the canonical reference for AI-assisted development on this project.
It documents every implemented feature, the full architecture, and the complete DB schema.
Read the relevant file before making changes to an area — it saves you from re-discovering
constraints that were already learned.

---

## Project Overview

A real-time chat and social application built with:

| Layer | Stack |
|---|---|
| Backend API | Laravel 13, PHP 8.3, Sanctum (token auth) |
| WebSockets | Laravel Reverb 1.10 |
| Frontend SPA | Vue 3.5, Pinia, Vue Router 4, Vite 8 |
| CSS | Tailwind CSS v4 |
| DB | MySQL/MariaDB `utf8mb4_unicode_ci` |

---

## Feature Summary

| Feature | Status | Doc |
|---|---|---|
| Direct & Group Chat | ✅ | [features/chat.md](features/chat.md) |
| File Sharing (images + PDFs) | ✅ | [features/file-sharing.md](features/file-sharing.md) |
| Shared Media Panel | ✅ | [features/shared-media.md](features/shared-media.md) |
| Posts / Feed (followers-only) | ✅ | [features/posts.md](features/posts.md) |
| Post Likes | ✅ | [features/likes.md](features/likes.md) |
| Post Comments | ✅ | [features/posts.md](features/posts.md) |
| Post Sharing (chat / users / link) | ✅ | [features/post-sharing.md](features/post-sharing.md) |
| 24-Hour Status (Stories) | ✅ | [features/status.md](features/status.md) |
| Follow Requests → Friendship | ✅ | [features/friendship.md](features/friendship.md) |
| Per-chat Wallpapers | ✅ | [features/chat.md](features/chat.md) |
| Online Presence | ✅ | [architecture/realtime.md](architecture/realtime.md) |
| Read Receipts | ✅ | [features/chat.md](features/chat.md) |
| Typing Indicators | ✅ | [features/chat.md](features/chat.md) |
| In-chat Search | ✅ | [features/chat.md](features/chat.md) |

---

## Architecture Summary

```
Browser SPA (Vue 3.5)
    │  axios (REST)          Laravel Echo (WebSocket)
    ▼                                  ▼
Laravel 13 API  ──────────  Laravel Reverb (ws :8080)
    │                                  ▲
    ▼                                  │
Route → FormRequest → Controller → Service → Repository → Eloquent
                                        └── Event (ShouldBroadcast) ──►
    │
    ▼
MySQL / Storage (avatars, attachments, wallpapers, status media)
```

---

## Documentation Index

### Architecture
- [Backend](architecture/backend.md) — layering, conventions, request lifecycle
- [Frontend](architecture/frontend.md) — Pinia stores, router, component tree
- [Real-time](architecture/realtime.md) — Reverb, Echo, channel auth, events
- [Storage](architecture/storage.md) — file uploads, disks, avatar pipeline
- [Auth](architecture/auth.md) — Sanctum token flow, boot sequence
- [Social Graph](architecture/social-graph.md) — followers, friendship, blocking

### Features
- [Chat](features/chat.md)
- [File Sharing](features/file-sharing.md)
- [Shared Media Panel](features/shared-media.md)
- [Posts](features/posts.md)
- [Post Likes](features/likes.md)
- [Post Sharing](features/post-sharing.md)
- [Status (Stories)](features/status.md)
- [Friendship System](features/friendship.md)

### Schema
- [Overview](schema/overview.md) — ERD + table relationships
- **Tables:** [users](schema/tables/users.md) · [conversations](schema/tables/conversations.md) · [messages](schema/tables/messages.md) · [message_attachments](schema/tables/message_attachments.md) · [posts](schema/tables/posts.md) · [post_attachments](schema/tables/post_attachments.md) · [post_comments](schema/tables/post_comments.md) · [post_likes](schema/tables/post_likes.md) · [post_shares](schema/tables/post_shares.md) · [statuses](schema/tables/statuses.md) · [status_views](schema/tables/status_views.md) · [follow_requests](schema/tables/follow_requests.md) · [friendships](schema/tables/friendships.md) · [followers](schema/tables/followers.md)

---

## Documentation Update Checklist

Run through this checklist whenever a new feature is added or an existing one changes.
Paste it into your prompt or run it manually before closing a PR.

### For every new feature
- [ ] Add a new file in `ai-brains/features/<feature-name>.md` using the standard template below
- [ ] Add the feature to the Feature Summary table in this README
- [ ] Create or update any new DB tables in `ai-brains/schema/tables/<table>.md`
- [ ] Add new tables to the Schema Overview ERD in `ai-brains/schema/overview.md`
- [ ] Update the relevant architecture doc if the feature introduces a new pattern or service
- [ ] Update `CLAUDE.md` if a new gotcha or key path is introduced

### For every schema change
- [ ] Update the relevant table doc in `ai-brains/schema/tables/`
- [ ] Update the ERD in `ai-brains/schema/overview.md`
- [ ] Note the migration filename so future devs can trace when the column was added

### For every new API endpoint
- [ ] Add the route to the relevant feature doc's **API Endpoints** table
- [ ] Note throttle group (`auth` / `api` / `messages`) and auth requirement

### For every new real-time event
- [ ] Add a row to the Events table in `ai-brains/architecture/realtime.md`
- [ ] Document the channel, `broadcastAs` name, and the frontend handler

### Standard feature-doc template

```markdown
# Feature: <Name>

## Overview
## Purpose
## User Flow
## Database Tables Used
## API Endpoints
## Frontend Components
## Authorization Rules
## Edge Cases
## Performance Considerations
## Future Enhancements
```
