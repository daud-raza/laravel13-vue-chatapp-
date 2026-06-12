<template>
  <div class="h-full flex flex-col overflow-hidden">
    <!-- Header -->
    <div class="bg-white border-b border-gray-200 px-6 py-4">
      <h1 class="text-xl font-bold text-gray-900 mb-3">People</h1>
      <div class="relative">
        <svg class="absolute left-3 top-1/2 -translate-y-1/2 w-4 h-4 text-gray-400" fill="none" viewBox="0 0 24 24" stroke="currentColor">
          <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z" />
        </svg>
        <input
          v-model="searchQuery"
          type="text"
          placeholder="Search users..."
          class="w-full pl-10 pr-4 py-2 border border-gray-200 rounded-lg text-sm focus:outline-none focus:ring-2 focus:ring-blue-500"
        />
      </div>
    </div>

    <!-- User List -->
    <div class="flex-1 overflow-y-auto p-6">
      <div v-if="usersStore.loading" class="flex justify-center py-12">
        <div class="animate-spin w-8 h-8 rounded-full border-4 border-blue-500 border-t-transparent"></div>
      </div>

      <div v-else-if="usersStore.users.length === 0" class="text-center py-12 text-gray-400">
        <p class="text-lg">No users found</p>
        <p v-if="searchQuery" class="text-sm mt-1">Try a different search term</p>
      </div>

      <div v-else class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 gap-4">
        <UserCard
          v-for="user in usersStore.users"
          :key="user.id"
          :user="user"
          @follow="handleFollow"
          @unfollow="handleUnfollow"
          @message="handleMessage"
        />
      </div>

      <!-- Pagination -->
      <div v-if="usersStore.pagination" class="flex justify-center gap-2 mt-6">
        <BaseButton
          v-if="usersStore.pagination.current_page > 1"
          variant="outline" size="sm"
          @click="loadPage(usersStore.pagination.current_page - 1)"
        >Previous</BaseButton>
        <BaseButton
          v-if="usersStore.pagination.current_page < usersStore.pagination.last_page"
          variant="outline" size="sm"
          @click="loadPage(usersStore.pagination.current_page + 1)"
        >Next</BaseButton>
      </div>
    </div>
  </div>
</template>

<script setup>
import { ref, watch, onMounted } from 'vue';
import { useRouter } from 'vue-router';
import { useUsersStore } from '@/stores/users.js';
import { useConversationsStore } from '@/stores/conversations.js';
import UserCard   from '@/components/user/UserCard.vue';
import BaseButton from '@/components/ui/BaseButton.vue';

const router = useRouter();
const usersStore = useUsersStore();
const conversationsStore = useConversationsStore();

const searchQuery = ref('');
let searchTimeout = null;

onMounted(() => usersStore.fetchUsers());

watch(searchQuery, (q) => {
  clearTimeout(searchTimeout);
  searchTimeout = setTimeout(() => usersStore.fetchUsers({ search: q }), 300);
});

async function handleFollow(userId) {
  await usersStore.followUser(userId);
}

async function handleUnfollow(userId) {
  await usersStore.unfollowUser(userId);
}

async function handleMessage(userId) {
  const conv = await conversationsStore.createOrOpen(userId);
  router.push(`/chat/${conv.id}`);
}

function loadPage(page) {
  usersStore.fetchUsers({ search: searchQuery.value, page });
}
</script>
