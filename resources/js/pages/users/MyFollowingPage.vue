<template>
  <div class="h-full flex flex-col overflow-hidden">
    <!-- Header -->
    <div class="bg-white border-b border-gray-200 px-6 py-4">
      <h1 class="text-xl font-bold text-gray-900 mb-3">Following</h1>
      <div class="relative">
        <svg class="absolute left-3 top-1/2 -translate-y-1/2 w-4 h-4 text-gray-400" fill="none" viewBox="0 0 24 24" stroke="currentColor">
          <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z" />
        </svg>
        <input
          v-model="searchQuery"
          type="text"
          placeholder="Search people you follow..."
          class="w-full pl-10 pr-4 py-2 border border-gray-200 rounded-lg text-sm focus:outline-none focus:ring-2 focus:ring-blue-500"
        />
      </div>
    </div>

    <!-- Body -->
    <div ref="scrollEl" class="flex-1 overflow-y-auto p-6" @scroll.passive="handleScroll">
      <!-- Loading (initial) -->
      <div v-if="usersStore.myFollowingLoading && following.length === 0" class="flex justify-center py-12">
        <div class="animate-spin w-8 h-8 rounded-full border-4 border-blue-500 border-t-transparent"></div>
      </div>

      <!-- Error -->
      <div v-else-if="error" class="text-center py-12">
        <p class="text-red-600 mb-3">{{ error }}</p>
        <BaseButton variant="outline" size="sm" @click="load()">Try again</BaseButton>
      </div>

      <!-- Empty -->
      <div v-else-if="following.length === 0" class="text-center py-12 text-gray-400">
        <p class="text-lg">{{ searchQuery ? 'No matches found' : 'You are not following anyone yet.' }}</p>
        <RouterLink v-if="!searchQuery" to="/users" class="text-sm text-blue-600 hover:text-blue-700 mt-2 inline-block">
          Find people to follow
        </RouterLink>
      </div>

      <!-- List -->
      <div v-else class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 gap-4">
        <div
          v-for="user in following"
          :key="user.id"
          class="bg-white rounded-xl shadow-sm p-5 hover:shadow-md transition-shadow flex items-start gap-3"
        >
          <RouterLink :to="`/users/${user.id}`">
            <UserAvatar :user="user" size="lg" :show-status="true" />
          </RouterLink>

          <div class="flex-1 min-w-0">
            <RouterLink :to="`/users/${user.id}`" class="hover:text-blue-600 transition-colors">
              <p class="font-semibold text-gray-900 truncate">{{ user.name }}</p>
              <p class="text-sm text-gray-400 truncate">@{{ user.username }}</p>
            </RouterLink>
            <p class="text-xs mt-1">
              <span v-if="user.is_online" class="text-green-500 font-medium">● Online</span>
              <span v-else class="text-gray-400">{{ lastSeen(user.last_seen_at) }}</span>
            </p>

            <BaseButton
              variant="secondary"
              size="sm"
              class="mt-3"
              :loading="pendingId === user.id"
              @click="confirmUnfollow(user)"
            >Unfollow</BaseButton>
          </div>
        </div>
      </div>

      <!-- Infinite-scroll loader -->
      <div v-if="following.length > 0 && usersStore.myFollowingLoading" class="flex justify-center py-6">
        <div class="animate-spin w-6 h-6 rounded-full border-4 border-blue-400 border-t-transparent"></div>
      </div>
    </div>

    <!-- Confirm dialog -->
    <BaseConfirmDialog
      :open="!!target"
      title="Unfollow this user?"
      :message="target ? `You will stop following ${target.name}.` : ''"
      confirm-text="Unfollow"
      :loading="pendingId !== null"
      @confirm="doUnfollow"
      @cancel="target = null"
    />
  </div>
</template>

<script setup>
import { ref, watch, onMounted } from 'vue';
import { RouterLink } from 'vue-router';
import { useUsersStore } from '@/stores/users.js';
import { storeToRefs } from 'pinia';
import UserAvatar        from '@/components/ui/UserAvatar.vue';
import BaseButton        from '@/components/ui/BaseButton.vue';
import BaseConfirmDialog from '@/components/ui/BaseConfirmDialog.vue';

const usersStore = useUsersStore();
const { myFollowing: following } = storeToRefs(usersStore);

const searchQuery = ref('');
const error       = ref('');
const target      = ref(null);   // user pending confirmation
const pendingId   = ref(null);   // id of the in-flight unfollow request
const scrollEl    = ref(null);
let searchTimeout = null;

async function load() {
  error.value = '';
  try {
    await usersStore.fetchMyFollowing({ search: searchQuery.value });
  } catch {
    error.value = 'Could not load your following list. Please try again.';
  }
}

onMounted(load);

watch(searchQuery, () => {
  clearTimeout(searchTimeout);
  searchTimeout = setTimeout(load, 300);
});

function confirmUnfollow(user) {
  target.value = user;
}

async function doUnfollow() {
  if (!target.value) return;
  const user = target.value;
  pendingId.value = user.id;
  try {
    await usersStore.unfollowUser(user.id);
    target.value = null;
  } catch {
    error.value = `Could not unfollow ${user.name}. Please try again.`;
  } finally {
    pendingId.value = null;
  }
}

function handleScroll() {
  const el = scrollEl.value;
  if (!el || usersStore.myFollowingLoading) return;
  if (el.scrollTop + el.clientHeight >= el.scrollHeight - 200) {
    usersStore.loadMoreMyFollowing(searchQuery.value);
  }
}

function lastSeen(dateStr) {
  if (!dateStr) return 'Offline';
  const d = new Date(dateStr);
  return 'Last seen ' + d.toLocaleDateString(undefined, { month: 'short', day: 'numeric' });
}
</script>
