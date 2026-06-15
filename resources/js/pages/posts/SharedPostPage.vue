<template>
  <div class="h-full overflow-y-auto bg-[#f0f2f5]">
    <div class="max-w-xl mx-auto px-4 py-8">
      <RouterLink to="/posts" class="inline-flex items-center gap-1 text-sm text-indigo-600 hover:underline mb-4">
        <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
          <path stroke-linecap="round" stroke-linejoin="round" d="M15.75 19.5L8.25 12l7.5-7.5"/>
        </svg>
        Back to feed
      </RouterLink>

      <!-- Loading -->
      <div v-if="loading" class="flex justify-center py-16">
        <div class="w-7 h-7 border-2 border-indigo-500 border-t-transparent rounded-full animate-spin"></div>
      </div>

      <!-- Error (invalid / expired / unauthorized) -->
      <div v-else-if="error" class="bg-white rounded-2xl shadow-sm border border-gray-100 p-8 text-center">
        <svg class="w-10 h-10 text-gray-300 mx-auto mb-3" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.5">
          <path stroke-linecap="round" stroke-linejoin="round" d="M13.19 8.688a4.5 4.5 0 011.242 7.244l-4.5 4.5a4.5 4.5 0 01-6.364-6.364l1.757-1.757m13.35-.622l1.757-1.757a4.5 4.5 0 00-6.364-6.364l-4.5 4.5a4.5 4.5 0 001.242 7.244"/>
        </svg>
        <p class="text-gray-600 font-medium">{{ error }}</p>
      </div>

      <!-- Post -->
      <div v-else-if="post">
        <PostCard :post="post" @comments="showComments = true" @delete="onDeleted" />
      </div>
    </div>

    <CommentsModal :open="showComments" :post-id="post?.id ?? null" :can-comment="true"
      @close="showComments = false" @added="onCommentAdded" />
  </div>
</template>

<script setup>
import { ref, onMounted } from 'vue';
import { useRouter, RouterLink } from 'vue-router';
import { postsApi } from '@/api/posts.js';
import PostCard from '@/components/post/PostCard.vue';
import CommentsModal from '@/components/post/CommentsModal.vue';

const props = defineProps({ token: { type: String, required: true } });

const router  = useRouter();
const post    = ref(null);
const loading = ref(true);
const error   = ref('');
const showComments = ref(false);

onMounted(async () => {
  try {
    const { data } = await postsApi.sharedByToken(props.token);
    post.value = data.post;
  } catch (e) {
    const s = e.response?.status;
    error.value = s === 403 ? 'You don\'t have access to this post.'
      : s === 404 ? 'This share link is invalid.'
      : s === 410 ? 'This share link has expired.'
      : (e.message === 'Network Error' ? 'Network error — check your connection.' : 'Could not load this post.');
  } finally {
    loading.value = false;
  }
});

function onCommentAdded() {
  if (post.value) post.value.comments_count = (post.value.comments_count || 0) + 1;
}
function onDeleted() { router.push('/posts'); }
</script>
