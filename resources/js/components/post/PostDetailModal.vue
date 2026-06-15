<template>
  <Teleport to="body">
    <Transition
      enter-active-class="transition duration-150 ease-out" enter-from-class="opacity-0"
      leave-active-class="transition duration-100 ease-in" leave-to-class="opacity-0">
      <div v-if="open" class="fixed inset-0 z-[75] bg-black/50 flex items-center justify-center p-4 overflow-y-auto" @click.self="$emit('close')">
        <div class="bg-white rounded-2xl shadow-2xl w-full max-w-lg my-8">
          <div class="flex items-center justify-between px-5 py-3 border-b border-gray-100">
            <h2 class="font-semibold text-gray-900">Post</h2>
            <button @click="$emit('close')" class="text-gray-400 hover:text-gray-600">
              <svg class="w-5 h-5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                <path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12"/>
              </svg>
            </button>
          </div>

          <div class="p-4">
            <div v-if="loading" class="flex justify-center py-10">
              <div class="w-6 h-6 border-2 border-indigo-500 border-t-transparent rounded-full animate-spin"></div>
            </div>
            <p v-else-if="error" class="text-center text-sm text-red-500 py-10">{{ error }}</p>
            <PostCard v-else-if="post" :post="post" @comments="showComments = true" @delete="$emit('close')" />
          </div>
        </div>

        <!-- Comments -->
        <CommentsModal :open="showComments" :post-id="post?.id ?? null" :can-comment="true"
          @close="showComments = false" @added="onCommentAdded" />
      </div>
    </Transition>
  </Teleport>
</template>

<script setup>
import { ref, watch } from 'vue';
import { postsApi } from '@/api/posts.js';
import PostCard from '@/components/post/PostCard.vue';
import CommentsModal from '@/components/post/CommentsModal.vue';

const props = defineProps({
  open:        { type: Boolean, required: true },
  postId:      { type: Number, default: null },
  // Optional pre-loaded post (e.g. embedded shared_post) to avoid a fetch.
  initialPost: { type: Object, default: null },
});
defineEmits(['close']);

const post    = ref(null);
const loading = ref(false);
const error   = ref('');
const showComments = ref(false);

async function load() {
  // Prefer the pre-loaded post; fall back to fetching by id.
  if (props.initialPost) { post.value = props.initialPost; return; }
  if (!props.postId) return;
  loading.value = true;
  error.value = '';
  try {
    const { data } = await postsApi.show(props.postId);
    post.value = data.post;
  } catch (e) {
    error.value = e.response?.status === 403
      ? 'You are not allowed to view this post.'
      : (e.response?.data?.message || 'Failed to load post.');
  } finally {
    loading.value = false;
  }
}

function onCommentAdded() {
  if (post.value) post.value.comments_count = (post.value.comments_count || 0) + 1;
}

watch(() => props.open, (isOpen) => {
  if (isOpen) {
    post.value = null;
    showComments.value = false;
    load();
  }
});
</script>
