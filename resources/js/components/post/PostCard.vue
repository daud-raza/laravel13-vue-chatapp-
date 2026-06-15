<template>
  <article class="bg-white rounded-2xl shadow-sm border border-gray-100 p-4">
    <!-- Header -->
    <header class="flex items-center gap-3 mb-3">
      <RouterLink :to="`/users/${post.user?.id}`" class="shrink-0">
        <UserAvatar :user="post.user" size="md" />
      </RouterLink>
      <div class="min-w-0 flex-1">
        <RouterLink :to="`/users/${post.user?.id}`" class="font-semibold text-gray-900 text-sm hover:underline">
          {{ post.user?.name }}
        </RouterLink>
        <p class="text-xs text-gray-400">{{ formatDate(post.created_at) }}</p>
      </div>
      <!-- Owner menu -->
      <div v-if="post.can_modify" class="relative shrink-0">
        <button @click="menuOpen = !menuOpen" class="w-8 h-8 flex items-center justify-center rounded-lg text-gray-400 hover:bg-gray-100">
          <svg class="w-5 h-5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.5">
            <path stroke-linecap="round" stroke-linejoin="round" d="M6.75 12a.75.75 0 11-1.5 0 .75.75 0 011.5 0zM12.75 12a.75.75 0 11-1.5 0 .75.75 0 011.5 0zM18.75 12a.75.75 0 11-1.5 0 .75.75 0 011.5 0z"/>
          </svg>
        </button>
        <div v-if="menuOpen" class="absolute right-0 top-9 z-10 bg-white rounded-lg shadow-lg border border-gray-100 py-1 w-32">
          <button @click="onDelete" class="w-full text-left px-3 py-1.5 text-sm text-red-600 hover:bg-red-50">Delete post</button>
        </div>
      </div>
    </header>

    <!-- Content -->
    <p v-if="post.content" class="text-sm text-gray-800 whitespace-pre-wrap break-words mb-3">{{ post.content }}</p>

    <!-- Attachments -->
    <PostAttachments v-if="post.attachments?.length" :attachments="post.attachments" class="mb-3" />

    <!-- Footer -->
    <footer class="flex items-center gap-4 pt-2 border-t border-gray-50">
      <button @click="$emit('comments', post)"
        class="flex items-center gap-1.5 text-sm text-gray-500 hover:text-indigo-500 transition-colors">
        <svg class="w-5 h-5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.5">
          <path stroke-linecap="round" stroke-linejoin="round" d="M7.5 8.25h9m-9 3H12m-9.75 1.51c0 1.6 1.123 2.994 2.707 3.227 1.129.166 2.27.293 3.423.379.35.026.67.21.865.501L12 21l2.755-4.133a1.14 1.14 0 01.865-.501 48.172 48.172 0 003.423-.379c1.584-.233 2.707-1.626 2.707-3.228V6.741c0-1.602-1.123-2.995-2.707-3.228A48.394 48.394 0 0012 3c-2.392 0-4.744.175-7.043.513C3.373 3.746 2.25 5.14 2.25 6.741v6.018z"/>
        </svg>
        <span>{{ post.comments_count || 0 }} {{ (post.comments_count || 0) === 1 ? 'comment' : 'comments' }}</span>
      </button>
    </footer>
  </article>
</template>

<script setup>
import { ref } from 'vue';
import { RouterLink } from 'vue-router';
import UserAvatar from '@/components/ui/UserAvatar.vue';
import PostAttachments from '@/components/post/PostAttachments.vue';

const props = defineProps({ post: { type: Object, required: true } });
const emit = defineEmits(['comments', 'delete']);

const menuOpen = ref(false);

function onDelete() {
  menuOpen.value = false;
  emit('delete', props.post);
}

function formatDate(iso) {
  if (!iso) return '';
  const d = new Date(iso), now = new Date(), diff = now - d;
  if (diff < 60000) return 'just now';
  if (diff < 3600000) return `${Math.floor(diff / 60000)}m ago`;
  if (diff < 86400000) return `${Math.floor(diff / 3600000)}h ago`;
  return d.toLocaleDateString(undefined, { month: 'short', day: 'numeric', year: d.getFullYear() === now.getFullYear() ? undefined : 'numeric' });
}
</script>
