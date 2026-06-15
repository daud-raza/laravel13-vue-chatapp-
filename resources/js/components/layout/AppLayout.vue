<template>
  <div class="flex h-screen bg-[#f0f2f5] overflow-hidden">

    <!-- Icon-only nav rail (far left, dark indigo) -->
    <nav class="w-16 bg-[#1e1b4b] flex flex-col items-center py-4 shrink-0 z-20">
      <!-- Logo -->
      <div class="w-9 h-9 bg-indigo-500 rounded-xl flex items-center justify-center mb-6 shrink-0">
        <svg class="w-5 h-5 text-white" fill="currentColor" viewBox="0 0 24 24">
          <path d="M20 2H4C2.9 2 2 2.9 2 4v18l4-4h14c1.1 0 2-.9 2-2V4c0-1.1-.9-2-2-2z"/>
        </svg>
      </div>

      <!-- Nav icons -->
      <div class="flex flex-col items-center gap-1 flex-1">
        <RouterLink
          v-for="link in navLinks" :key="link.to"
          :to="link.to" :title="link.label"
          :class="['relative w-10 h-10 flex items-center justify-center rounded-xl transition-colors',
            isActive(link.to) ? 'bg-indigo-500 text-white' : 'text-indigo-300 hover:text-white hover:bg-indigo-700']">
          <span class="w-5 h-5" v-html="link.icon"></span>
          <span v-if="link.badge && requestsStore.pendingCount > 0"
            class="absolute -top-0.5 -right-0.5 min-w-[16px] h-4 px-1 bg-pink-500 text-white text-[10px] font-bold rounded-full flex items-center justify-center ring-2 ring-[#1e1b4b]">
            {{ requestsStore.pendingCount > 9 ? '9+' : requestsStore.pendingCount }}
          </span>
        </RouterLink>
      </div>

      <!-- Bottom: profile + logout + avatar -->
      <div class="flex flex-col items-center gap-3 mt-auto">
        <RouterLink
          to="/profile" title="Profile"
          :class="['w-10 h-10 flex items-center justify-center rounded-xl transition-colors',
            isActive('/profile') ? 'bg-indigo-500 text-white' : 'text-indigo-300 hover:text-white hover:bg-indigo-700']">
          <span class="w-5 h-5" v-html="icons.profile"></span>
        </RouterLink>

        <button @click="handleLogout"
          class="w-10 h-10 flex items-center justify-center rounded-xl text-indigo-300 hover:text-white hover:bg-indigo-700 transition-colors"
          title="Logout">
          <span class="w-5 h-5" v-html="icons.logout"></span>
        </button>

        <div class="mt-1">
          <UserAvatar :user="authStore.user" size="sm" />
        </div>
      </div>
    </nav>

    <!-- Main content (fills rest) -->
    <main class="flex-1 overflow-hidden">
      <RouterView />
    </main>
  </div>
</template>

<script setup>
import { onMounted } from 'vue';
import { useRouter, useRoute, RouterView, RouterLink } from 'vue-router';
import { useAuthStore } from '@/stores/auth.js';
import { useRequestsStore } from '@/stores/requests.js';
import UserAvatar from '@/components/ui/UserAvatar.vue';
import { useOnlinePresence } from '@/composables/useOnlinePresence.js';

const router        = useRouter();
const route         = useRoute();
const authStore     = useAuthStore();
const requestsStore = useRequestsStore();

onMounted(() => requestsStore.fetchCount());

useOnlinePresence();

// ── Inline SVG markup ────────────────────────────────────────────────────────
// Rendered via v-html (raw <path> markup) rather than string-template inline
// components, because the app uses the runtime-only Vue build (no template
// compiler at runtime) — string `template:` components silently render nothing.
const SVG = (paths, fill = false) =>
  `<svg xmlns="http://www.w3.org/2000/svg" fill="${fill ? 'currentColor' : 'none'}" viewBox="0 0 24 24" stroke-width="1.5" stroke="${fill ? 'none' : 'currentColor'}" class="w-full h-full">${paths}</svg>`;

const icons = {
  messages:  SVG(`<path stroke-linecap="round" stroke-linejoin="round" d="M20.25 8.511c.884.284 1.5 1.128 1.5 2.097v4.286c0 1.136-.847 2.1-1.98 2.193-.34.027-.68.052-1.02.072v3.091l-3-3c-1.354 0-2.694-.055-4.02-.163a2.115 2.115 0 01-.825-.242m9.345-8.334a2.126 2.126 0 00-.476-.095 48.64 48.64 0 00-8.048 0c-1.131.094-1.976 1.057-1.976 2.192v4.286c0 .837.46 1.58 1.155 1.951m9.345-8.334V6.637c0-1.621-1.152-3.026-2.76-3.235A48.455 48.455 0 0011.25 3c-2.115 0-4.198.137-6.24.402-1.608.209-2.76 1.614-2.76 3.235v6.226c0 1.621 1.152 3.026 2.76 3.235.577.075 1.157.14 1.74.194V21l4.155-4.155" />`),
  groups:    SVG(`<path stroke-linecap="round" stroke-linejoin="round" d="M18 18.72a9.094 9.094 0 003.741-.479 3 3 0 00-4.682-2.72m.94 3.198l.001.031c0 .225-.012.447-.037.666A11.944 11.944 0 0112 21c-2.17 0-4.207-.576-5.963-1.584A6.062 6.062 0 016 18.719m12 0a5.971 5.971 0 00-.941-3.197m0 0A5.995 5.995 0 0012 12.75a5.995 5.995 0 00-5.058 2.772m0 0a3 3 0 00-4.681 2.72 8.986 8.986 0 003.74.477m.94-3.197a5.971 5.971 0 00-.94 3.197M15 6.75a3 3 0 11-6 0 3 3 0 016 0zm6 3a2.25 2.25 0 11-4.5 0 2.25 2.25 0 014.5 0zm-13.5 0a2.25 2.25 0 11-4.5 0 2.25 2.25 0 014.5 0z" />`),
  people:    SVG(`<path stroke-linecap="round" stroke-linejoin="round" d="M15 19.128a9.38 9.38 0 002.625.372 9.337 9.337 0 004.121-.952 4.125 4.125 0 00-7.533-2.493M15 19.128v-.003c0-1.113-.285-2.16-.786-3.07M15 19.128v.106A12.318 12.318 0 018.624 21c-2.331 0-4.512-.645-6.374-1.766l-.001-.109a6.375 6.375 0 0111.964-3.07M12 6.375a3.375 3.375 0 11-6.75 0 3.375 3.375 0 016.75 0zm8.25 2.25a2.625 2.625 0 11-5.25 0 2.625 2.625 0 015.25 0z" />`),
  following: SVG(`<path stroke-linecap="round" stroke-linejoin="round" d="M21 8.25c0-2.485-2.099-4.5-4.688-4.5-1.935 0-3.597 1.126-4.312 2.733-.715-1.607-2.377-2.733-4.313-2.733C5.1 3.75 3 5.765 3 8.25c0 7.22 9 12 9 12s9-4.78 9-12z" />`),
  profile:   SVG(`<path stroke-linecap="round" stroke-linejoin="round" d="M17.982 18.725A7.488 7.488 0 0012 15.75a7.488 7.488 0 00-5.982 2.975m11.963 0a9 9 0 10-11.963 0m11.963 0A8.966 8.966 0 0112 21a8.966 8.966 0 01-5.982-2.275M15 9.75a3 3 0 11-6 0 3 3 0 016 0z" />`),
  posts:     SVG(`<path stroke-linecap="round" stroke-linejoin="round" d="M8.625 9.75a.375.375 0 11-.75 0 .375.375 0 01.75 0zm0 0H8.25m4.125 0a.375.375 0 11-.75 0 .375.375 0 01.75 0zm0 0H12m4.125 0a.375.375 0 11-.75 0 .375.375 0 01.75 0zm0 0h-.375m-13.5 3.01c0 1.6 1.123 2.994 2.707 3.227 1.087.16 2.185.283 3.293.369V21l4.184-4.183a1.14 1.14 0 01.778-.332 48.294 48.294 0 005.83-.498c1.585-.233 2.708-1.626 2.708-3.228V6.741c0-1.602-1.123-2.995-2.707-3.228A48.394 48.394 0 0012 3c-2.392 0-4.744.175-7.043.513C3.373 3.746 2.25 5.14 2.25 6.741v6.018z" />`),
  requests:  SVG(`<path stroke-linecap="round" stroke-linejoin="round" d="M18 7.5v3m0 0v3m0-3h3m-3 0h-3m-2.25-4.125a3.375 3.375 0 11-6.75 0 3.375 3.375 0 016.75 0zM3 19.235v-.11a6.375 6.375 0 0112.75 0v.109A12.318 12.318 0 019.374 21c-2.331 0-4.512-.645-6.374-1.766z" />`),
  logout:    SVG(`<path stroke-linecap="round" stroke-linejoin="round" d="M15.75 9V5.25A2.25 2.25 0 0013.5 3h-6a2.25 2.25 0 00-2.25 2.25v13.5A2.25 2.25 0 007.5 21h6a2.25 2.25 0 002.25-2.25V15m3 0l3-3m0 0l-3-3m3 3H9" />`),
};

const navLinks = [
  { to: '/chat',      label: 'Messages',  icon: icons.messages },
  { to: '/posts',     label: 'Posts',     icon: icons.posts },
  { to: '/requests',  label: 'Requests',  icon: icons.requests, badge: true },
  { to: '/groups',    label: 'Groups',    icon: icons.groups },
  { to: '/users',     label: 'People',    icon: icons.people },
  { to: '/following', label: 'Following', icon: icons.following },
];

function isActive(path) {
  return route.path.startsWith(path);
}

async function handleLogout() {
  await authStore.logout();
  router.push('/login');
}
</script>
