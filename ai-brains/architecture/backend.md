# Backend Architecture

## Stack

| Component | Version |
|---|---|
| PHP | ^8.3 |
| Laravel | ^13.8 |
| Sanctum | token auth (no session cookies for SPA) |
| Reverb | ^1.10 (WebSockets) |
| Intervention Image | avatar processing |
| Pint | PSR-12 code style |

---

## Request Lifecycle

```mermaid
sequenceDiagram
    participant C as Vue SPA
    participant R as Laravel Router
    participant FJ as ForceJsonResponse MW
    participant FR as FormRequest
    participant CT as Controller
    participant SV as Service
    participant RP as Repository
    participant M as Eloquent Model
    participant EV as Event (Broadcast)

    C->>R: HTTP request (Bearer token)
    R->>FJ: middleware forces Accept: application/json
    FJ->>FR: validate via FormRequest
    FR-->>C: 422 JSON on validation failure
    FR->>CT: validated data
    CT->>SV: delegate business logic
    SV->>RP: query via Repository interface
    RP->>M: Eloquent ORM
    M-->>RP: result
    RP-->>SV: result
    SV->>EV: broadcast event (queued)
    SV-->>CT: return data
    CT-->>C: JSON Resource response
```

---

## Layering Rules

```
Route → FormRequest → Controller → Service → Repository → Model
                                       └── Event → Reverb
                                       └── Resource (response shaping)
```

**Controllers** (`app/Http/Controllers/Api/`) — thin orchestrators only. Never contain business logic. Receive validated data from FormRequests, call one Service method, return a Resource.

**Services** (`app/Services/`) — all business logic lives here. May call multiple repositories, fire events, invoke other services (e.g. `AttachmentService` from within `ChatService`).

**Repositories** (`app/Repositories/`) — all DB queries. Bound to interfaces in `app/Repositories/Contracts/` and registered in a ServiceProvider. Services depend on the interface, never the concrete class.

**DTOs** (`app/DTOs/`) — immutable value objects carrying validated input into services. Use PHP 8 `readonly` constructor promotion.

**Resources** (`app/Http/Resources/`) — shape every JSON response. No raw `$model->toArray()` in controllers.

**Custom Exceptions** (`app/Exceptions/`) — self-render JSON with appropriate status codes:
- `ConversationNotFoundException` → 404
- `InvalidActionException` → 422
- `UserBlockedException` → 403

---

## Services

| Service | Responsibility |
|---|---|
| `AuthService` | Register, login, logout, profile update, avatar upload, password change |
| `ChatService` | Create/fetch conversations, send messages, mark read, typing events |
| `GroupService` | Create/update/delete groups, manage members, group photo |
| `UserService` | Follow/unfollow, block/unblock, online presence, user search |
| `AttachmentService` | Store and retrieve file attachments for messages and posts |
| `PostService` | CRUD posts, feed query, toggle like, per-user liked flag |
| `PostShareService` | Share post to chat/users/link, resolve share token |
| `StatusService` | Create/delete statuses, grouped feed, mark viewed, viewer analytics |
| `FriendshipService` | Send/accept/reject follow requests, mutual-follow write on accept |
| `SharedMediaService` | Paginate images/documents/links per conversation |
| `WallpaperService` | Set/upload per-user-per-conversation wallpaper |

---

## Middleware

| Middleware | Effect |
|---|---|
| `ForceJsonResponse` | Sets `Accept: application/json` on every request so errors return JSON not HTML |
| `auth:sanctum` | Validates Bearer token, binds `$request->user()` |
| `throttle:auth` | Rate-limits register/login endpoints |
| `throttle:api` | General API rate limit |
| `throttle:messages` | Tighter limit on message send/typing endpoints |

---

## Authorization

Policies are auto-discovered (Laravel 13 convention). Key policies:

| Model | Policy | Key rules |
|---|---|---|
| `Post` | `PostPolicy` | `view`: author or follower of author; `update/delete`: author only |
| `Message` | `MessagePolicy` | `delete`: sender only |
| `PostComment` | `PostCommentPolicy` | `update/delete`: comment author only |
| `Status` | `StatusPolicy` | `destroy`: owner only; `viewers`: owner only |
| `Conversation` | checked in `ChatService` | participant check via `hasParticipant()` |

---

## Broadcast Events

All events implement `ShouldBroadcast` and are queued (via `QUEUE_CONNECTION`). See [realtime.md](realtime.md) for the full event table.

---

## Key Conventions

- Constructor property promotion everywhere: `public function __construct(private readonly PostService $svc) {}`
- Typed properties and return types on all public methods
- `insertOrIgnore` for idempotent writes (likes, status views, friendship rows)
- `lockForUpdate()` inside DB transactions for state-machine transitions (follow request accept)
- Feed queries use `withCount(['likes as liked_by_me' => fn($q) => $q->where('user_id', $id)])` to avoid N+1 per-user liked status
