# Feature: Chat (Direct & Group)

## Overview

The core messaging feature. Supports direct (1-to-1) and group conversations with real-time message delivery, typing indicators, read receipts, per-conversation wallpapers, in-chat search, and message deletion.

## Purpose

Allow users who are friends to communicate in real time, either privately or in named groups.

## User Flow

**Direct chat:**
1. User navigates to `/chat` or clicks on a contact in UserListPage
2. App calls `POST /conversations` with the target user's ID
3. Backend creates (or returns existing) direct conversation
4. ChatWindow opens, loads message history (cursor-paginated, newest-first from API, reversed to oldest-first in store)
5. User types → typing indicator broadcast to other participant
6. User sends message → `POST /conversations/{id}/messages` → MessageSent event broadcast → recipient sees message in real time
7. Recipient opens chat → `POST /conversations/{id}/messages/read` → MessagesRead event → sender's double-ticks turn indigo

**Group chat:**
1. User navigates to `/groups` → creates a group with name, optional avatar, initial members
2. Group is a `Conversation` with `type='group'`
3. All participants see messages in real time on the same `conversation.{id}` channel

## Database Tables Used

| Table | Role |
|---|---|
| `conversations` | Conversation record (`type`, `name`, `description`, `avatar`, `last_message_at`) |
| `conversation_participants` | M2M link: who is in which conversation, with `wallpaper` and `is_admin` per user |
| `messages` | Message body, type, sender, shared post reference |
| `message_reads` | Per-message per-user read tracking |
| `message_attachments` | Files attached to messages |

## API Endpoints

| Method | Path | Description |
|---|---|---|
| GET | `/conversations` | List all conversations for auth user |
| POST | `/conversations` | Create or return existing direct conversation |
| GET | `/conversations/{id}` | Single conversation detail |
| GET | `/conversations/{id}/messages` | Cursor-paginated message history |
| POST | `/conversations/{id}/messages` | Send a message (text, file, or post share) |
| POST | `/conversations/{id}/messages/read` | Mark all unread messages as read |
| POST | `/conversations/{id}/messages/typing` | Broadcast typing indicator |
| DELETE | `/messages/{id}` | Soft-delete a message (sender only) |
| GET | `/conversations/{id}/wallpaper` | Get current user's wallpaper for this conv |
| PUT | `/conversations/{id}/wallpaper` | Set wallpaper (predefined key) |
| POST | `/conversations/{id}/wallpaper/upload` | Upload custom wallpaper image |
| GET | `/groups` | List groups the auth user belongs to |
| POST | `/groups` | Create a group |
| PUT | `/groups/{id}` | Update group name/description (admin only) |
| DELETE | `/groups/{id}` | Delete group (admin only) |
| POST | `/groups/{id}/members` | Add members (admin only) |
| DELETE | `/groups/{id}/members` | Remove members (admin only) |
| POST | `/groups/{id}/photo` | Upload group avatar (admin only) |
| DELETE | `/groups/{id}/photo` | Delete group avatar (admin only) |

## Frontend Components

| Component | Purpose |
|---|---|
| `ChatPage.vue` | Page layout: sidebar + window |
| `ConversationSidebar.vue` | Conversation list with last message preview, unread badge, online dot |
| `ChatWindow.vue` | Full chat view: header, message list, input bar |
| `MessageBubble.vue` | Single message bubble (own / received, group name, avatar, ticks, search highlight) |
| `MessageInput.vue` | Text input with emoji, file attach, send button |
| `EmojiPicker.vue` | emoji-picker-element Web Component wrapper |
| `TypingIndicator.vue` | Animated dots shown when other participant is typing |
| `WallpaperPicker.vue` | Modal to choose/upload chat background |
| `MessageAttachments.vue` | Renders inline image gallery or file download cards |
| `SharedPostCard.vue` | Compact post preview card inside a message bubble |

## Authorization Rules

- Only conversation participants may read messages, send messages, mark read, or change wallpaper
- Only the sender may delete their own message (soft delete)
- Only group admins may update group metadata, add/remove members, manage photo
- Conversations can only be created between friends (blocked check + friendship check in `ChatService`)

## Edge Cases

- **Component reuse on navigation**: `ChatWindow` is not remounted on route change. All channel logic is driven by `watch(() => props.conversationId, ..., { immediate: true })`.
- **Message routing**: Echo events must be filtered by `payload.conversation_id` (not `props.conversationId`) to prevent misrouting during navigation.
- **Attachment-only messages**: `messages.body` is nullable. Frontend checks `hasBody` before rendering text.
- **Deleted messages**: `is_deleted` flag causes soft-deleted messages to show as "This message was deleted" — body and attachments hidden.
- **Group "other participant"**: Groups have no `other_participant`. Sidebar uses `conversation.name` / group avatar for display.

## Performance Considerations

- Cursor pagination for messages prevents loading entire history
- `withCount(['reads'])` on conversation list avoids N+1 unread count
- `->toOthers()` prevents the sender's own WebSocket from receiving the echo
- Messages are stored oldest-first in the Pinia store (reversed from API) so appending new messages is O(1) at the end of the array

## Future Enhancements

- Message reactions (emoji react)
- Message replies/threading
- Voice messages
- Message forwarding
- Pinned messages in groups
- Admin privilege transfer
