# Storage Architecture

## Disks

All user-uploaded files use the `public` disk (configured in `config/filesystems.php`), which maps to `storage/app/public`. The `public/storage` symlink created by `php artisan storage:link` exposes these files to the web.

| Content | Disk | Path pattern |
|---|---|---|
| User avatars | public | `avatars/{hash}.jpg` |
| Message attachments (images) | public | `attachments/{year}/{month}/{uuid}.{ext}` |
| Message attachments (files) | public | `attachments/{year}/{month}/{uuid}.{ext}` |
| Post attachments | public | `post-attachments/{year}/{month}/{uuid}.{ext}` |
| Status images | public | `statuses/{year}/{month}/{uuid}.{ext}` |
| Custom chat wallpapers | public | `wallpapers/{uuid}.{ext}` |
| Group avatars | public | `group-avatars/{uuid}.{ext}` |

---

## Upload Limits

PHP defaults (`upload_max_filesize=2M`, `post_max_size=8M`) are too low for multi-file chat uploads. The dev server is started with raised limits via `composer.json`:

```json
"php -d upload_max_filesize=10M -d post_max_size=60M artisan serve"
```

For production, set these in `php.ini` or the server configuration.

---

## Avatar Pipeline (Intervention Image)

Avatars are processed through Intervention Image before storage:
1. Resize to max 400×400 (preserving aspect ratio)
2. Convert to JPEG at 85% quality
3. Store to `public` disk under `avatars/`

The `User` model has an `avatar_url` accessor that returns the full public URL or a default placeholder.

---

## AttachmentService

`app/Services/AttachmentService.php` handles storing and associating attachments for both messages and posts.

For each uploaded file it:
1. Determines `kind` (`image` for image MIME types, `file` for everything else)
2. Stores to appropriate subdirectory with a UUID filename
3. For images: reads width/height using `getimagesize()`
4. Creates the `MessageAttachment` or `PostAttachment` model record

The attachment model records `disk`, `path`, `original_name`, `mime_type`, `kind`, `size`, `width`, `height`.

---

## Message Attachments

Messages can carry zero or more `MessageAttachment` rows (one per file). The `messages.body` column is **nullable** to support attachment-only messages (no text).

The `MessageResource` always includes an `attachments` array (empty if none). The `MessageAttachments.vue` component renders images inline (lightbox-style) and documents as download links.

---

## Post Attachments

Posts can carry zero or more `PostAttachment` rows. Same pattern as message attachments but stored under `post-attachments/`.

`PostAttachments.vue` renders a grid of images or file download cards.

---

## Shared Media Panel

`SharedMediaService` queries `message_attachments` filtered by conversation and `kind`. Three separate paginated endpoints:
- `/conversations/{id}/shared/images` — `kind = 'image'`
- `/conversations/{id}/shared/documents` — `kind = 'file'`
- `/conversations/{id}/shared/links` — extracted from message bodies (URL regex scan)

---

## Generating Public URLs

```php
// In a Resource:
Storage::disk($attachment->disk)->url($attachment->path)
```

Frontend reads the URL directly from the resource response — no signed URLs, no expiry (all public disk).
