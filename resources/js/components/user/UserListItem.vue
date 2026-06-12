<template>
  <RouterLink :to="`/users/${user.id}`" class="flex items-center gap-3 p-3 bg-white rounded-lg hover:bg-gray-50 transition-colors">
    <UserAvatar :user="user" size="md" :show-status="true" />
    <div class="flex-1 min-w-0">
      <p class="font-medium text-gray-900 truncate">{{ user.name }}</p>
      <p class="text-sm text-gray-400 truncate">@{{ user.username }}</p>
    </div>
    <span v-if="user.is_online" class="text-xs text-green-500 font-medium shrink-0">Online</span>
  </RouterLink>
</template>

<script setup>
import { RouterLink } from 'vue-router';
import UserAvatar from '@/components/ui/UserAvatar.vue';

defineProps({ user: { type: Object, required: true } });
</script>
