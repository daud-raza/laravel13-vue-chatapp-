# Feature: Shared Media, Documents & Links Panel

## Overview

A modal panel accessible from the chat header that shows all media, documents, and links exchanged in the current conversation. Organized into three tabs: Images, Documents, Links.

## Purpose

Let users browse all content ever shared in a conversation without scrolling through the full message history.

## User Flow

1. User opens a conversation and clicks the media/attachments icon in the chat header
2. A modal opens with three tabs: **Images**, **Documents**, **Links**
3. **Images tab**: grid of all images shared in this conversation, newest first. Click to view full-size.
4. **Documents tab**: list of all non-image file attachments with filename, size, and download link.
5. **Links tab**: list of URLs extracted from message bodies, with the message timestamp.
6. Each tab is paginated (load more on scroll or button click).

## Database Tables Used

| Table | Role |
|---|---|
| `message_attachments` | Images and documents — filtered by `kind` |
| `messages` | Links extracted from `body` text via regex |

## API Endpoints

| Method | Path | Description |
|---|---|---|
| GET | `/conversations/{id}/shared/images` | Paginated images (kind=image) |
| GET | `/conversations/{id}/shared/documents` | Paginated documents (kind=file) |
| GET | `/conversations/{id}/shared/links` | Paginated URL extractions from message bodies |

All three endpoints require the authenticated user to be a participant of the conversation.

## Frontend Components

| Component | Purpose |
|---|---|
| `SharedMediaPanel.vue` | Modal container with three tab panels |
| (inline in SharedMediaPanel) | Image grid, document list, link list |

## Authorization Rules

- Participant-only access (enforced in `SharedMediaController` via `ConversationRepositoryInterface`)
- Read-only — no upload or delete via this panel

## Edge Cases

- **Links extraction**: The backend scans `messages.body` for URLs using a regex. This can produce false positives for URL-like strings. Links are not deduplicated.
- **Deleted messages**: Soft-deleted message bodies are excluded from link extraction.
- **Empty tabs**: Each tab handles the case where no content exists (shows an empty state message).

## Performance Considerations

- `SharedMediaService` uses separate queries per content type — avoids loading all messages into memory
- Standard length-aware pagination (not cursor) — links tab needs a count for UI
- Images tab returns thumbnail-ready URLs (width/height stored so the grid can pre-allocate space)

## Future Enhancements

- Image lightbox/carousel within the panel
- Search/filter by date range
- Starred/pinned shared items
