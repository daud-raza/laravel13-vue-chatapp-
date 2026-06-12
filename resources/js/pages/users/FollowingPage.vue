<template>
  <div class="h-full overflow-y-auto p-6">
    <div class="max-w-xl mx-auto">
      <RouterLink :to="`/users/${userId}`" class="text-sm text-blue-600 hover:text-blue-700 mb-4 inline-block">← Back</RouterLink>
      <h1 class="text-2xl font-bold text-gray-900 mb-6">Following</h1>

      <div v-if="loading" class="flex justify-center py-8">
        <div class="animate-spin w-8 h-8 rounded-full border-4 border-blue-500 border-t-transparent"></div>
      </div>
      <div v-else-if="following.length === 0" class="text-center py-8 text-gray-400">Not following anyone yet.</div>
      <div v-else class="space-y-3">
        <UserListItem v-for="f in following" :key="f.id" :user="f" />
      </div>
    </div>
  </div>
</template>

<script setup>
import { ref, onMounted } from 'vue';
import { RouterLink } from 'vue-router';
import { useUsersStore } from '@/stores/users.js';
import UserListItem from '@/components/user/UserListItem.vue';

const props = defineProps({ userId: { type: Number, required: true } });
const usersStore = useUsersStore();
const following  = ref([]);
const loading    = ref(true);

onMounted(async () => {
  const data = await usersStore.fetchFollowing(props.userId);
  following.value = data.data;
  loading.value = false;
});
</script>
