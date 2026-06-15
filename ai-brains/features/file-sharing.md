# Feature: File Sharing

## Overview

Users can attach images and PDF documents to chat messages. Files are uploaded as multipart form data alongside the message body (which is optional). Multiple files can be attached to a single message.

## Purpose

Enable rich media exchange in conversations beyond text — share photos, screenshots, and documents directly in chat.

## User Flow

1. User clicks the paperclip icon in `MessageInput.vue`
2. File picker opens (accepts `image/*,application/pdf`)
3. Selected files appear in a preview tray below the input
4. User can remove individual files before sending
5. On send, files + message body are submitted as `multipart/form-data`
6. Backend stores each file, creates `MessageAttachment` records linked to the message
7. The message is returned with an `attachments` array in the API response
8. The message is also broadcast via `MessageSent` so recipients see it in real time
9. Images render inline in the chat; PDFs render as a download card

## Database Tables Used

| Table | Role |
|---|---|
| `messages` | Parent record (`body` nullable for attachment-only messages) |
| `message_attachments` | One row per file: path, MIME, dimensions (images), size |

## API Endpoints

| Method | Path | Description |
|---|---|---|
| POST | `/conversations/{id}/messages` | Send message with optional `attachments[]` files (multipart) |

The same endpoint handles text-only, attachment-only (body = null), and mixed messages. The `type` column is set to `'image'` or `'file'` based on the first attachment; with mixed content it defaults to `'file'`.

## Frontend Components

| Component | Purpose |
|---|---|
| `MessageInput.vue` | File picker trigger, preview tray, sends multipart form |
| `MessageAttachments.vue` | Renders images inline (grid) and documents as download cards |

## Authorization Rules

- Only conversation participants can upload files to that conversation
- File upload is gated behind `auth:sanctum` + participant check

## Edge Cases

- **`messages.body` nullable**: Before the file-sharing migration, `body` had a `NOT NULL` constraint. The migration `2026_06_15_000002_make_messages_body_nullable.php` removed it. Any code that inserts a message must not assume `body` is present.
- **PHP upload limits**: The dev server must be started with raised limits (`-d upload_max_filesize=10M -d post_max_size=60M`). Without these, `attachments.1 failed to upload` is the symptom for any file beyond the second in a batch.
- **MIME detection**: `kind` is set to `'image'` for any `image/*` MIME type; everything else is `'file'`. This drives rendering logic in `MessageAttachments.vue`.
- **File size displayed**: The `size` column stores bytes; the frontend formats it as KB/MB.

## Performance Considerations

- Files are stored on the `public` disk — no signed URL overhead on reads
- Width/height are stored on creation (not read on the fly) so image layout is known before the image loads (prevents reflow)
- `AttachmentService` is injected into `ChatService` — no fat controller

## Future Enhancements

- Video file support
- Audio messages
- Image compression on upload (currently only avatars are processed by Intervention Image)
- File preview before download for PDFs
- Bulk file download from Shared Media panel
