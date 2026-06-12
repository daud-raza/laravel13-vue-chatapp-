<template>
  <div class="h-full overflow-y-auto p-6">
    <div v-if="loading" class="flex justify-center py-16">
      <div class="animate-spin w-8 h-8 rounded-full border-4 border-blue-500 border-t-transparent"></div>
    </div>

    <div v-else-if="user" class="max-w-2xl mx-auto">
      <!-- Profile Header -->
      <div class="bg-white rounded-xl shadow-sm p-6 mb-6">
        <div class="flex items-start gap-6">
          <UserAvatar :user="user" size="xl" :show-status="true" />
          <div class="flex-1">
            <h1 class="text-2xl font-bold text-gray-900">{{ user.name }}</h1>
            <p class="text-gray-500">@{{ user.username }}</p>
            <p v-if="user.bio" class="mt-2 text-gray-600 text-sm">{{ user.bio }}</p>

            <!-- Online status -->
            <p class="mt-1 text-xs text-gray-400">
              <span v-if="user.is_online" class="text-green-500 font-medium">● Online</span>
              <span v-else>Last seen {{ formatDate(user.last_seen_at) }}</span>
            </p>

            <!-- Stats -->
            <div class="flex gap-6 mt-4">
              <RouterLink :to="`/users/${user.id}/followers`" class="text-center hover:text-blue-600 transition-colors">
                <span class="block font-bold text-lg text-gray-900">{{ user.followers_count || 0 }}</span>
                <span class="text-xs text-gray-400">Followers</span>
              </RouterLink>
              <RouterLink :to="`/users/${user.id}/following`" class="text-center hover:text-blue-600 transition-colors">
                <span class="block font-bold text-lg text-gray-900">{{ user.following_count || 0 }}</span>
                <span class="text-xs text-gray-400">Following</span>
              </RouterLink>
            </div>
          </div>
        </div>

        <!-- Action Buttons -->
        <div v-if="!isOwnProfile" class="flex gap-3 mt-5">
          <BaseButton
            v-if="!user.is_following"
            variant="primary"
            :loading="actionLoading === 'follow'"
            @click="handleFollow"
          >Follow</BaseButton>
          <BaseButton
            v-else
            variant="secondary"
            :loading="actionLoading === 'unfollow'"
            @click="handleUnfollow"
          >Unfollow</BaseButton>

          <BaseButton
            variant="outline"
            @click="handleMessage"
          >Message</BaseButton>

          <BaseButton
            v-if="!user.is_blocked"
            variant="danger"
            :loading="actionLoading === 'block'"
            @click="handleBlock"
          >Block</BaseButton>
          <BaseButton
            v-else
            variant="secondary"
            :loading="actionLoading === 'unblock'"
            @click="handleUnblock"
          >Unblock</BaseButton>
        </div>

        <div v-else class="mt-5">
          <RouterLink to="/profile">
            <BaseButton variant="outline">Edit Profile</BaseButton>
          </RouterLink>
        </div>
      </div>
    </div>
  </div>
</template>

<script setup>
import { ref, computed, onMounted } from 'vue';
import { useRouter, RouterLink } from 'vue-router';
import { useAuthStore } from '@/stores/auth.js';
import { useUsersStore } from '@/stores/users.js';
import { useConversationsStore } from '@/stores/conversations.js';
import UserAvatar from '@/components/ui/UserAvatar.vue';
import BaseButton from '@/components/ui/BaseButton.vue';

const props = defineProps({ userId: { type: Number, required: true } });

const router = useRouter();
const authStore  = useAuthStore();
const usersStore = useUsersStore();
const conversationsStore = useConversationsStore();

const user        = ref(null);
const loading     = ref(true);
const actionLoading = ref('');

const isOwnProfile = computed(() => authStore.user?.id === props.userId);

onMounted(async () => {
  try {
    user.value = await usersStore.fetchUser(props.userId);
  } finally {
    loading.value = false;
  }
});

function formatDate(dateStr) {
  if (!dateStr) return 'unknown';
  return new Date(dateStr).toLocaleDateString(undefined, { month: 'short', day: 'numeric' });
}

async function handleFollow() {
  actionLoading.value = 'follow';
  await usersStore.followUser(props.userId);
  user.value = usersStore.currentUser;
  actionLoading.value = '';
}

async function handleUnfollow() {
  actionLoading.value = 'unfollow';
  await usersStore.unfollowUser(props.userId);
  user.value = usersStore.currentUser;
  actionLoading.value = '';
}

async function handleBlock() {
  actionLoading.value = 'block';
  await usersStore.blockUser(props.userId);
  user.value = { ...user.value, is_blocked: true };
  actionLoading.value = '';
}

async function handleUnblock() {
  actionLoading.value = 'unblock';
  await usersStore.unblockUser(props.userId);
  user.value = { ...user.value, is_blocked: false };
  actionLoading.value = '';
}

async function handleMessage() {
  const conv = await conversationsStore.createOrOpen(props.userId);
  router.push(`/chat/${conv.id}`);
}
</script>
