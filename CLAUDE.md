# CLAUDE.md

Guidance for working in this repository. Read this before making changes.

## Project Overview

A real-time chat application: **Laravel 13 API backend** + **Vue 3.5 SPA frontend**, with **Laravel Reverb** WebSockets for real-time messaging. Supports direct (1-to-1) and group chats, message read receipts, typing indicators, online presence, user following/blocking, per-conversation wallpapers, and emoji.

- **Backend:** PHP ^8.3, Laravel ^13.8, Sanctum (token auth), Reverb ^1.10 (WebSockets), Intervention Image
- **Frontend:** Vue 3.5, Pinia (setup-store pattern), Vue Router 4, Laravel Echo + pusher-js, Tailwind CSS v4, Vite 8
- **DB:** MySQL/MariaDB, `utf8mb4` / `utf8mb4_unicode_ci` (full emoji/Unicode support)

## Commands

```bash
# Everything at once (server + queue + logs + vite) — preferred for dev
composer dev

# Or run pieces individually (4 separate terminals):
php artisan serve                 # HTTP API on :8000
php artisan reverb:start          # WebSocket server on :8080  (REQUIRED for real-time)
php artisan queue:listen          # broadcasts are queued
npm run dev                       # Vite HMR on :5173

# Production build of frontend assets
npm run build

# Tests
composer test          # or: php artisan test
./vendor/bin/pint      # PHP code formatting (Laravel Pint)
```

**`npm`/`node` note:** node is at `~/.nvm/versions/node/v22.22.3/bin` and may not be on PATH in non-interactive shells. Prefix with:
`export PATH="$HOME/.nvm/versions/node/v22.22.3/bin:$PATH"` before `npm`.

**Reverb gotcha:** If the browser console shows `WebSocket connection to 'ws://localhost:8080/...' failed`, the Reverb server is not running. Start it with `php artisan reverb:start`. Real-time messaging, typing, presence, and read receipts all break without it.

**Serving model:** `php artisan serve` serves the **built** assets from `public/build` (no `public/hot` file). Run `npm run build` after frontend changes, OR run `npm run dev` for HMR. Vite config changes require restarting `npm run dev`.

## Architecture

### Backend layering (strict)

```
Route → FormRequest (validation) → Controller → Service → Repository → Eloquent Model
                                         ↓
                                    Event (ShouldBroadcast) → Reverb → frontend
                                         ↓
                                    Resource (API response shaping)
```

- **Controllers** (`app/Http/Controllers/Api/`) are thin — they validate via FormRequests and delegate to Services. Never put business logic here.
- **Services** (`app/Services/`) hold business logic and broadcast events. `ChatService`, `GroupService`, `UserService`, `AuthService`, `WallpaperService`.
- **Repositories** (`app/Repositories/`) own all DB queries, bound to interfaces in `app/Repositories/Contracts/` (registered in a service provider). `ChatService` depends on `ConversationRepositoryInterface` + `MessageRepositoryInterface`.
- **DTOs** (`app/DTOs/`) carry validated data into Services (`RegisterDTO`, `SendMessageDTO`).
- **Resources** (`app/Http/Resources/`) shape every JSON response (`UserResource`, `ConversationResource`, `MessageResource`, `GroupResource`).
- **Custom exceptions** (`app/Exceptions/`) self-render JSON: `ConversationNotFoundException` (404), `InvalidActionException` (422), `UserBlockedException` (403).
- **`ForceJsonResponse` middleware** forces `Accept: application/json` so errors return JSON, not HTML.

### Data model

- **User** — has followers/following (self-referential M2M via `followers`), blocked/blockedBy (via `blocked_users`), conversations (M2M via `conversation_participants`), messages. Soft-deletes. `avatar_url` accessor. Online tracking via `is_online` + `last_seen_at`.
- **Conversation** — `type` is `'direct'` or `'group'`. Participants M2M with pivot (`joined_at`, `left_at`, `wallpaper`, `is_admin`). Key methods: `isGroup()`, `hasParticipant($userId)`, `isAdmin($userId)`, `getOtherParticipant($userId)`. Group fields (`name`, `description`, `avatar`) live on this same table.
- **Message** — `conversation_id`, `sender_id`, `body` (text), `type` (`text`/`image`/`file`), `metadata` (json). Soft-deletes. `reads()` → MessageRead.
- **MessageRead** — join of `message_id` + `user_id` + `read_at`. No timestamps.

**A "group" is just a Conversation with `type='group'`.** There is no separate Group model — `GroupController`/`GroupService` operate on `Conversation`.

### Real-time (the part that breaks most often)

Events broadcast on **private** `conversation.{id}` channels (authorized in `routes/channels.php` — only participants may subscribe) and a **presence** `presence-users` channel.

| Event | Channel | `broadcastAs` | Frontend handler location |
|-------|---------|---------------|---------------------------|
| MessageSent | `conversation.{id}` | `message.sent` | ChatWindow.vue |
| MessageDeleted | `conversation.{id}` | `message.deleted` | ChatWindow.vue |
| MessagesRead | `conversation.{id}` | `messages.read` | ChatWindow.vue |
| UserTyping | `conversation.{id}` | `user.typing` | ChatWindow.vue |
| GroupUpdated | `conversation.{id}` | `group.updated` | ChatWindow.vue |
| UserOnline / UserOffline | `presence-users` | `user.online` / `user.offline` | AppLayout.vue via `useOnlinePresence` |

**Frontend Echo wiring lives in [resources/js/bootstrap.js](resources/js/bootstrap.js):** Echo uses a custom **`authorizer`** function (NOT static `auth.headers`) that reads the Sanctum token from `localStorage` fresh on every channel-auth call and POSTs to `/api/broadcasting/auth` with a Bearer header. This is required because the SPA logs in *after* page load — a one-time header snapshot would always be empty/stale.

Broadcasts are excluded from the sender via `->toOthers()`, which relies on the `X-Socket-ID` header injected by the axios request interceptor in [resources/js/api/client.js](resources/js/api/client.js).

**Critical conventions when touching real-time code:**
- Always route incoming events by **`payload.conversation_id`**, never `props.conversationId` — the `ChatWindow` component instance is *reused* across conversation switches, so trusting the prop misroutes messages into the wrong conversation.
- Channel subscribe/unsubscribe is driven by a `watch(() => props.conversationId, ..., { immediate: true })` in ChatWindow, **not** `onMounted` — because the reused component instance does not re-fire `onMounted` on navigation. Unsubscribe the old channel, subscribe the new one.
- `useEchoChannel(channelNameFn, events)` composable ([resources/js/composables/useEchoChannel.js](resources/js/composables/useEchoChannel.js)) wraps `Echo.private()`; event keys are listened to with a leading `.` (e.g. `.message.sent`).

### Frontend state (Pinia, setup-store style)

`stores/`: `auth`, `conversations`, `messages`, `groups`, `users`, `notifications`, `wallpaper`.

- **Token is the source of truth for auth** (`auth.js`), persisted in `localStorage` as `auth_token`. `isAuthenticated = !!token`.
- App boot ([resources/js/app.js](resources/js/app.js)) hydrates the user from the token via `authStore.fetchUser()` *before* `router.isReady()`, preventing redirect loops on hard refresh.
- **Cross-store calls are fine** (Pinia singletons): `messages.sendMessage()` calls `useConversationsStore().updateLastMessage()` so the sidebar reorders immediately on send (Echo events only cover *other* users' messages).
- `messages.js` keeps messages in `messagesByConv` keyed by conversation id; cursor pagination via `cursors`. API returns newest-first, store reverses to oldest-first.

### Routing

- API routes: [routes/api.php](routes/api.php) — all under `auth:sanctum` except register/login. Throttle groups: `auth`, `api`, `messages`. Note `users/me/following` is declared **before** `users/{user}` so "me" isn't captured by the wildcard.
- SPA fallback: [routes/web.php](routes/web.php) serves `view('app')` for any non-`/api` path.
- Frontend routes: [resources/js/router/index.js](resources/js/router/index.js) — `meta.requiresAuth` / `meta.guest` guards in `beforeEach`. Protected pages render inside `AppLayout.vue`.

## Conventions

- **PHP:** PSR-12 via Pint. Constructor property promotion, typed properties, `readonly` DTOs. Business logic in Services, queries in Repositories.
- **Vue:** Composition API with `<script setup>`. Tailwind utility classes inline; scoped `<style>` only when necessary. Match the indigo theme (`#6366f1` accent, `#1e1b4b` nav rail).
- **Match surrounding code** — comment density, naming, and idiom. The codebase favors small focused components and thin controllers.
- **Web Components in Vue:** Custom elements (e.g. `<emoji-picker>`) **must** be declared in [vite.config.js](vite.config.js) under `vue.template.compilerOptions.isCustomElement`, or Vue's compiler silently drops them from the production build. For their native events (e.g. `emoji-click`), bind via `document.addEventListener` while open (the events are `composed`+`bubbles`) — Vue's `@event` sugar and template refs are unreliable for custom-element events. See `EmojiPicker.vue`.

## Environment

Key `.env` vars (see `.env.example` for the full list):
- `DB_*` — MySQL connection (`utf8mb4` charset assumed)
- `BROADCAST_CONNECTION=reverb`
- `REVERB_*` — app id/key/secret, host `localhost`, port `8080`
- `VITE_APP_URL`, `VITE_REVERB_APP_KEY`, `VITE_REVERB_HOST`, `VITE_REVERB_PORT`, `VITE_REVERB_SCHEME` — mirrored to the frontend at build time (rebuild after changing)
- `SANCTUM_STATEFUL_DOMAINS`, `QUEUE_CONNECTION` (broadcasts are queued)

## Key Paths

```
app/
  Http/Controllers/Api/   AuthController, UserController, ConversationController, MessageController, GroupController
  Http/Requests/          Auth/  Chat/  Group/   (validation rules)
  Http/Resources/         UserResource, ConversationResource, MessageResource, GroupResource
  Http/Middleware/        ForceJsonResponse
  Services/               ChatService, GroupService, UserService, AuthService, WallpaperService
  Repositories/           + Contracts/  (interface-bound data access)
  DTOs/                   RegisterDTO, SendMessageDTO
  Events/                 MessageSent, MessageDeleted, MessagesRead, UserTyping, GroupUpdated, UserOnline, UserOffline
  Exceptions/             ConversationNotFoundException, InvalidActionException, UserBlockedException
  Models/                 User, Conversation, Message, MessageRead
routes/                   api.php, web.php, channels.php
config/                   wallpapers.php (predefined wallpaper catalog + bubble colors), broadcasting.php
database/migrations/      users → followers → blocked_users → conversations → participants → messages → reads → wallpaper/group add-ons → personal_access_tokens

resources/js/
  app.js                  bootstrap: pinia, hydrate-from-token, router, mount
  bootstrap.js            axios + Echo/Reverb (custom authorizer)
  router/index.js         routes + auth guards
  api/                    client.js (axios instance + interceptors), auth, conversations, users, groups
  stores/                 auth, conversations, messages, groups, users, notifications, wallpaper
  composables/            useEchoChannel.js, useOnlinePresence.js
  components/chat/         ChatWindow, ConversationSidebar, MessageBubble, MessageInput, TypingIndicator, WallpaperPicker, EmojiPicker
  components/group/        CreateGroupModal, GroupInfoModal, GroupAvatar, UserMultiSelect
  components/layout/       AppLayout (nav rail + presence subscription)
  components/ui/           BaseButton, BaseInput, BaseConfirmDialog, UserAvatar
  components/user/         UserCard, UserListItem
  pages/                   LoginPage, RegisterPage, ProfilePage, ChangePasswordPage, ChatPage,
                           GroupsPage, UserListPage, UserProfilePage, MyFollowingPage, FollowersPage, FollowingPage
```

## Gotchas Learned

- **Reverb must be running** for any real-time feature (separate process from `artisan serve`).
- **Route incoming Echo events by `payload.conversation_id`**, not the component prop (instance reuse).
- **Echo auth uses a dynamic `authorizer`**, not static headers (token set after page load).
- **Custom elements need `isCustomElement` in vite.config.js** or they vanish from the production build.
- **Rebuild frontend** (`npm run build`) after JS/Vue/Vite changes when serving via `artisan serve`.
- DB is already `utf8mb4` — emojis/Unicode store and render with no migration needed.
