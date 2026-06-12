<template>
  <div class="bg-white rounded-xl shadow-sm p-5 hover:shadow-md transition-shadow">
    <div class="flex items-start gap-3">
      <RouterLink :to="`/users/${user.id}`">
        <UserAvatar :user="user" size="lg" :show-status="true" />
      </RouterLink>

      <div class="flex-1 min-w-0">
        <RouterLink :to="`/users/${user.id}`" class="hover:text-blue-600 transition-colors">
          <p class="font-semibold text-gray-900 truncate">{{ user.name }}</p>
          <p class="text-sm text-gray-400 truncate">@{{ user.username }}</p>
        </RouterLink>
        <p v-if="user.bio" class="text-xs text-gray-500 mt-1 line-clamp-2">{{ user.bio }}</p>
      </div>
    </div>

    <div class="flex gap-2 mt-4">
      <BaseButton
        v-if="!user.is_following"
        size="sm"
        variant="primary"
        class="flex-1"
        @click="$emit('follow', user.id)"
      >Follow</BaseButton>
      <BaseButton
        v-else
        size="sm"
        variant="secondary"
        class="flex-1"
        @click="$emit('unfollow', user.id)"
      >Following</BaseButton>

      <BaseButton
        size="sm"
        variant="outline"
        @click="$emit('message', user.id)"
      >
        <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor">
          <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8 10h.01M12 10h.01M16 10h.01M9 16H5a2 2 0 01-2-2V6a2 2 0 012-2h14a2 2 0 012 2v8a2 2 0 01-2 2h-5l-3 3v-3z" />
        </svg>
      </BaseButton>
    </div>
  </div>
</template>

<script setup>
import { RouterLink } from 'vue-router';
import UserAvatar from '@/components/ui/UserAvatar.vue';
import BaseButton from '@/components/ui/BaseButton.vue';

defineProps({ user: { type: Object, required: true } });
defineEmits(['follow', 'unfollow', 'message']);
</script>
