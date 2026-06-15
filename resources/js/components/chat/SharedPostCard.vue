<template>
  <div class="rounded-xl overflow-hidden border border-black/10 bg-white/95 w-60 max-w-full text-gray-800">
    <!-- Deleted post fallback -->
    <div v-if="!post" class="px-3 py-4 text-center text-xs text-gray-400">
      This post is no longer available.
    </div>

    <template v-else>
      <!-- Author -->
      <div class="flex items-center gap-2 px-3 pt-3">
        <UserAvatar :user="post.user" size="xs" />
        <span class="text-xs font-semibold truncate">{{ post.user?.name }}</span>
      </div>

      <!-- First image preview (if any) -->
      <img v-if="firstImage" :src="firstImage.url" alt="" loading="lazy"
        class="w-full h-32 object-cover mt-2" />

      <!-- Content -->
      <p v-if="post.content" class="px-3 py-2 text-xs leading-snug line-clamp-3 whitespace-pre-wrap break-words">
        {{ post.content }}
      </p>
      <!-- PDF indicator -->
      <p v-if="!firstImage && firstFile" class="px-3 py-2 text-xs text-gray-500 flex items-center gap-1.5">
        <svg class="w-4 h-4 text-red-500" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.5">
          <path stroke-linecap="round" stroke-linejoin="round" d="M19.5 14.25v-2.625a3.375 3.375 0 00-3.375-3.375h-1.5A1.125 1.125 0 0113.5 7.125v-1.5a3.375 3.375 0 00-3.375-3.375H8.25m6.75 12H8.25m8.25-12H5.625c-.621 0-1.125.504-1.125 1.125v17.25c0 .621.504 1.125 1.125 1.125h12.75c.621 0 1.125-.504 1.125-1.125V11.25a9 9 0 00-9-9z"/>
        </svg>
        {{ firstFile.file_name }}
      </p>

      <!-- View post -->
      <button @click="$emit('open', post.id)"
        class="w-full text-center text-xs font-medium text-indigo-600 hover:bg-indigo-50 border-t border-black/10 py-2 transition-colors">
        View post
      </button>
    </template>
  </div>
</template>

<script setup>
import { computed } from 'vue';
import UserAvatar from '@/components/ui/UserAvatar.vue';

const props = defineProps({ post: { type: Object, default: null } });
defineEmits(['open']);

const firstImage = computed(() => props.post?.attachments?.find(a => a.kind === 'image') || null);
const firstFile  = computed(() => props.post?.attachments?.find(a => a.kind !== 'image') || null);
</script>
