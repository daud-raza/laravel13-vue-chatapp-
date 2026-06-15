# Frontend Architecture

## Stack

| Component | Version / Note |
|---|---|
| Vue | 3.5 (Composition API, `<script setup>`) |
| Pinia | Setup-store pattern |
| Vue Router | 4 |
| Vite | 8 |
| Tailwind CSS | v4 |
| Laravel Echo + pusher-js | WebSocket client |
| emoji-picker-element | Web Component (custom element) |

---

## Critical: Runtime-Only Vue Build

The app imports `createApp` from `'vue'` (not `'vue/dist/vue.esm-bundler'`), which means **the template compiler is not included at runtime**. Consequence:

> **String `template:` on inline component objects silently renders nothing.** Use `<template>` blocks in SFCs or `h()` render functions.

This was a hard-won lesson. Do not pass `template: '<div>...</div>'` strings in component options objects anywhere in this codebase.

---

## Application Boot Sequence

```
index.html → app.js
    1. createApp(App)
    2. app.use(pinia)
    3. authStore.fetchUser()   ← hydrates token from localStorage BEFORE router.isReady()
    4. app.use(router)
    5. router.isReady()
    6. app.mount('#app')
```

`fetchUser()` runs before `router.isReady()` to prevent redirect loops on hard refresh: the auth guard reads `isAuthenticated` which depends on the user being hydrated.

---

## Pinia Stores

All stores use **setup-store style** (not Options API style).

| Store | Key State | Key Actions |
|---|---|---|
| `auth` | `token`, `user` | `login`, `logout`, `fetchUser`, `updateProfile` |
| `conversations` | `conversations[]`, `activeId` | `fetchConversations`, `updateLastMessage`, `createConversation` |
| `messages` | `messagesByConv{}`, `cursors{}` | `fetchMessages`, `sendMessage`, `appendMessage`, `deleteMessage` |
| `groups` | `groups[]` | `fetchGroups`, `createGroup`, `updateGroup` |
| `users` | `users{}` (by id cache) | `fetchUser`, `fetchFollowers`, `follow`, `unfollow` |
| `notifications` | `unreadCount` | `fetchCount`, `markRead` |
| `wallpaper` | `wallpapers{}` (by convId) | `fetchWallpaper`, `setWallpaper` |
| `requests` (follow) | `pendingCount`, `requests[]` | `fetchRequests`, `accept`, `reject` |

**Cross-store calls are fine.** Pinia stores are singletons — `messages.sendMessage()` calls `useConversationsStore().updateLastMessage()` so the sidebar reorders immediately on send.

**Token is the auth source of truth.** `isAuthenticated = !!token`. Token is persisted in `localStorage` as `auth_token`.

---

## Router

Routes are in `resources/js/router/index.js`. Guards in `beforeEach`:

- `meta.requiresAuth = true` → redirect to `/login` if not authenticated
- `meta.guest = true` → redirect to `/chat` if already authenticated

Protected pages render inside `AppLayout.vue`.

| Route | Component | Notes |
|---|---|---|
| `/` | redirect → `/chat` | |
| `/login` | `LoginPage` | guest only |
| `/register` | `RegisterPage` | guest only |
| `/chat` | `ChatPage` | requiresAuth |
| `/chat/:id` | `ChatPage` | requiresAuth |
| `/groups` | `GroupsPage` | requiresAuth |
| `/posts` | `PostsPage` | requiresAuth |
| `/status` | `StatusPage` | requiresAuth |
| `/users` | `UserListPage` | requiresAuth |
| `/users/:id` | `UserProfilePage` | requiresAuth |
| `/profile` | `ProfilePage` | requiresAuth |
| `/followers` | `FollowersPage` | requiresAuth |
| `/following` | `FollowingPage` | requiresAuth |
| `/requests` | `RequestsPage` | requiresAuth |
| `/shared/:token` | `SharedPostPage` | requiresAuth |

---

## Component Tree

```
AppLayout.vue  (nav rail + presence)
├── ChatPage.vue
│   ├── ConversationSidebar.vue
│   └── ChatWindow.vue
│       ├── MessageBubble.vue
│       │   ├── MessageAttachments.vue
│       │   └── SharedPostCard.vue
│       ├── MessageInput.vue
│       │   └── EmojiPicker.vue
│       ├── TypingIndicator.vue
│       └── WallpaperPicker.vue
├── GroupsPage.vue
│   ├── CreateGroupModal.vue
│   └── GroupInfoModal.vue
│       └── UserMultiSelect.vue
├── PostsPage.vue
│   └── PostCard.vue
│       ├── PostAttachments.vue
│       └── SharePostModal.vue
├── StatusPage.vue
│   ├── StatusCreator.vue
│   └── StatusViewer.vue
├── UserListPage.vue / UserProfilePage.vue
│   └── UserCard.vue / UserListItem.vue
└── RequestsPage.vue
```

---

## Composables

| Composable | Purpose |
|---|---|
| `useEchoChannel(channelNameFn, events)` | Wraps `Echo.private()`. Subscribes when `channelNameFn` returns a value, unsubscribes on cleanup. Event keys have a leading `.` (e.g. `.message.sent`). |
| `useOnlinePresence()` | Subscribes to `presence-users` channel. Updates `users` store on `user.online`/`user.offline`. |
| `useUserStatusViewer()` | Fetches and opens the status viewer for a single user (from avatar click in chat header or profile). |

---

## API Client

`resources/js/api/client.js` — axios instance with:
- `baseURL` from `VITE_APP_URL`
- Request interceptor: attaches `Authorization: Bearer <token>` from store + `X-Socket-ID` from `Echo.socketId()` (enables `->toOthers()` on backend)
- Response interceptor: redirects to `/login` on 401

---

## Web Component: emoji-picker-element

Requires two steps:
1. Declare in `vite.config.js` under `vue.template.compilerOptions.isCustomElement: tag => tag === 'emoji-picker'` — otherwise the production build silently drops the element.
2. Import `{ Picker }` synchronously and register with `customElements.define` (guard with `if (!customElements.get('emoji-picker'))` to avoid re-registration error).
3. Listen for `emoji-click` on `document` (the event is `composed: true, bubbles: true` so it escapes the shadow DOM). Add/remove listener while the picker is open.

Do **not** use Vue's `@emoji-click` sugar — it does not fire reliably for custom-element shadow-DOM events.
