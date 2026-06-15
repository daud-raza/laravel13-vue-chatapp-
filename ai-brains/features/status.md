# Feature: 24-Hour Status (Stories)

## Overview

Users can post ephemeral statuses (text, image, or link) that expire 24 hours after creation. Friends can view statuses. The status feed is grouped by user with an unread ring indicator on the avatar. Owners can see a viewer list (analytics).

## Purpose

Enable ephemeral, low-pressure sharing of moments — content that disappears automatically rather than accumulating in a permanent feed.

## User Flow

```mermaid
stateDiagram-v2
    [*] --> Active: User posts status (expires_at = now + 24h)
    Active --> Viewed: Friend opens and views status
    Active --> Expired: expires_at passes
    Expired --> [*]: Excluded from all feed queries
```

**Posting:**
1. User navigates to `/status`
2. Clicks "Add Status" → `StatusCreator.vue` opens
3. Chooses type: text (with background color), image (upload), or link
4. Submits → `POST /statuses`
5. Appears at the top of their own statuses list

**Viewing:**
1. Status feed shows grouped cards per user (only users with active statuses)
2. Unseen statuses show an indigo ring on the avatar
3. Click a user's card → `StatusViewer.vue` opens in full-screen
4. Statuses play/advance automatically (or on tap)
5. Each status marks itself as viewed on open (`POST /statuses/{id}/view`)
6. After the last status is viewed, the ring changes to gray

**Viewing from chat header:**
1. Click the avatar in the `ChatWindow` header
2. `useUserStatusViewer` composable checks if that user has statuses
3. If yes → `StatusViewer.vue` opens
4. If no → falls through to profile navigation

**Analytics (owner only):**
1. Owner taps their own status while it's playing
2. A "Seen by X" badge appears
3. Tap it → `StatusViewersModal.vue` lists all viewers with timestamps

## Database Tables Used

| Table | Role |
|---|---|
| `statuses` | Status record (`type`, `content`, `media_path`, `background`, `expires_at`) |
| `status_views` | Per-status per-viewer view tracking (UNIQUE: one row per viewer) |
| `followers` | Feed query: only show statuses from users the viewer follows |

## API Endpoints

| Method | Path | Description |
|---|---|---|
| GET | `/statuses` | Grouped status feed (following only, active only) |
| POST | `/statuses` | Create a status |
| POST | `/statuses/{id}/view` | Mark a status as viewed by auth user |
| GET | `/statuses/{id}/viewers` | Viewer list (owner only) |
| DELETE | `/statuses/{id}` | Delete own status |
| GET | `/users/{id}/statuses` | All active statuses for a specific user |

## Frontend Components

| Component | Purpose |
|---|---|
| `StatusPage.vue` | Feed of status groups |
| `StatusCreator.vue` | Form to post text/image/link status |
| `StatusViewer.vue` | Full-screen status playback with progress bar |
| `StatusViewersModal.vue` | Owner-only list of who viewed each status |
| `useUserStatusViewer.js` | Composable to open the viewer for a specific user's statuses |

## Authorization Rules

- `StatusPolicy`:
  - `view`: the status owner OR a follower of the owner
  - `destroy`: owner only
  - `viewers`: owner only
- `markViewed` requires auth and that the viewer can `view` the status (policy check)

## Edge Cases

- **Status ring race condition**: When a status is viewed, `StatusViewer.vue` immediately sets `c.seen = true` on the local composable state — it does not wait for the API call to complete. This prevents the ring re-appearing between the mark-viewed call and the next feed refresh.
- **Own statuses**: The owner's own statuses are shown in their status group but marking them viewed is skipped (`!c.is_own` check).
- **Expiry**: The backend `WHERE expires_at > NOW()` filter excludes expired statuses. The frontend does not need to handle expiry locally — a refresh of the feed will drop them.
- **Image status**: The `media_path` is a stored file path on the `public` disk. The frontend constructs the full URL from the path.
- **Multiple statuses per user**: `StatusViewer.vue` advances through all statuses in the group, marking each viewed in turn.

## Performance Considerations

- `expires_at` index + compound `(user_id, expires_at)` index for feed queries
- Feed groups statuses by user in PHP (not SQL), avoiding complex GROUP BY
- `status_views` UNIQUE index prevents duplicate view rows; `insertOrIgnore` used on mark-viewed
- View count is `status_views.count()` — no denormalized counter column (acceptable for now)

## Future Enhancements

- Status reactions (emoji react to a status)
- Status reply (direct message from viewer to poster)
- Link preview card (og:image, title for link-type statuses)
- Video statuses
- Status highlights (saved beyond 24h)
- View count analytics chart over time
