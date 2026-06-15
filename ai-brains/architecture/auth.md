# Authentication Architecture

## Overview

Authentication uses **Laravel Sanctum** in **token mode** (not cookie/session mode). The SPA stores the token in `localStorage` and sends it as a Bearer header on every API request.

---

## Flow

```mermaid
sequenceDiagram
    participant U as User
    participant SPA as Vue SPA
    participant LS as localStorage
    participant API as Laravel API

    U->>SPA: Enter email + password
    SPA->>API: POST /api/auth/login
    API->>API: validate credentials, create token
    API-->>SPA: { token, user }
    SPA->>LS: set auth_token
    SPA->>SPA: authStore.token = token, authStore.user = user

    Note over SPA: On hard refresh / new tab
    SPA->>LS: read auth_token
    SPA->>API: GET /api/auth/me (Bearer token)
    API-->>SPA: { user }
    SPA->>SPA: authStore.user = user (hydrated)
    SPA->>SPA: router.isReady() → mount
```

---

## App Boot Sequence

`app.js` hydrates the user from the token **before** `router.isReady()`:

```js
const authStore = useAuthStore(pinia);
await authStore.fetchUser();   // ← must complete before router guards run
app.use(router);
await router.isReady();
app.mount('#app');
```

Without this order, a hard refresh on a protected route sends the guard unauthenticated (token is in localStorage but `authStore.user` is null), triggering an incorrect redirect to `/login`.

---

## Token Lifecycle

| Event | Action |
|---|---|
| Login | `POST /auth/login` → store token in localStorage |
| Register | `POST /auth/register` → same as login, token returned immediately |
| App boot | Read token from localStorage → `GET /auth/me` to hydrate user |
| Logout | `POST /auth/logout` (revokes token on server) → clear localStorage |
| 401 response | Axios interceptor clears token + redirects to `/login` |

---

## Axios Interceptors (api/client.js)

**Request interceptor** — attaches auth header and socket ID:
```js
config.headers['Authorization'] = `Bearer ${authStore.token}`;
config.headers['X-Socket-ID']   = window.Echo?.socketId() ?? '';
```

**Response interceptor** — handles expired/revoked tokens:
```js
if (error.response?.status === 401) {
    authStore.logout();
    router.push('/login');
}
```

---

## Route Guards (router/index.js)

```js
router.beforeEach((to, from) => {
    if (to.meta.requiresAuth && !authStore.isAuthenticated) return '/login';
    if (to.meta.guest && authStore.isAuthenticated) return '/chat';
});
```

`isAuthenticated` is `computed(() => !!token)` — it does not depend on `user` being loaded, only on the token existing.

---

## Sanctum Token Auth vs. Cookie Auth

This project uses **token auth** (not `web` guard / session cookies). The Sanctum stateful middleware is not in play for the API. Tokens are stored in `personal_access_tokens` and revoked on logout.

`SANCTUM_STATEFUL_DOMAINS` is set in `.env` but is only relevant if you ever add cookie-based auth — the current SPA flow does not use it.

---

## Security Notes

- All API routes (except register/login) are behind `auth:sanctum`
- `ForceJsonResponse` middleware ensures errors return JSON not HTML (prevents Laravel's HTML error page leaking stack traces)
- Passwords are hashed via `bcrypt` (Laravel default)
- Rate limiting: `throttle:auth` on register/login, `throttle:api` on all protected routes
