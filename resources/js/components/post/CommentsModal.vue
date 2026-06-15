<template>
  <Teleport to="body">
    <Transition
      enter-active-class="transition duration-150 ease-out" enter-from-class="opacity-0"
      leave-active-class="transition duration-100 ease-in" leave-to-class="opacity-0">
      <div v-if="open" class="fixed inset-0 z-50 bg-black/50 flex items-center justify-center p-4" @click.self="$emit('close')">
        <div class="bg-white rounded-2xl shadow-2xl w-full max-w-lg max-h-[85vh] flex flex-col overflow-hidden">

          <!-- Header -->
          <div class="flex items-center justify-between px-5 py-4 border-b border-gray-100 shrink-0">
            <h2 class="font-semibold text-gray-900">Comments</h2>
            <button @click="$emit('close')" class="text-gray-400 hover:text-gray-600">
              <svg class="w-5 h-5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                <path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12"/>
              </svg>
            </button>
          </div>

          <!-- List -->
          <div class="flex-1 overflow-y-auto px-5 py-4 space-y-4">
            <div v-if="loading && comments.length === 0" class="flex justify-center py-8">
              <div class="w-6 h-6 border-2 border-indigo-500 border-t-transparent rounded-full animate-spin"></div>
            </div>
            <div v-else-if="error" class="text-center py-8">
              <p class="text-sm text-red-500 mb-2">{{ error }}</p>
              <button @click="load(true)" class="text-sm text-indigo-600 font-medium hover:underline">Try again</button>
            </div>
            <div v-else-if="comments.length === 0" class="text-center text-sm text-gray-400 py-8">
              No comments yet. Be the first to comment.
            </div>

            <div v-for="c in comments" :key="c.id" class="flex gap-2.5">
              <UserAvatar :user="c.user" size="sm" class="shrink-0" />
              <div class="min-w-0 flex-1">
                <div class="bg-gray-100 rounded-2xl rounded-tl-sm px-3 py-2">
                  <p class="text-xs font-semibold text-gray-800">{{ c.user?.name }}</p>
                  <p class="text-sm text-gray-700 whitespace-pre-wrap break-words">{{ c.comment }}</p>
                </div>
                <p class="text-[11px] text-gray-400 mt-0.5 ml-1">{{ formatDate(c.created_at) }}</p>
              </div>
            </div>

            <div v-if="hasMore && !loading" class="text-center">
              <button @click="load(false)" class="text-sm text-indigo-600 font-medium hover:underline">Load more</button>
            </div>
            <div v-if="loading && comments.length > 0" class="flex justify-center py-2">
              <div class="w-5 h-5 border-2 border-indigo-400 border-t-transparent rounded-full animate-spin"></div>
            </div>
          </div>

          <!-- Composer (only if allowed to comment) -->
          <form v-if="canComment" @submit.prevent="submit" class="flex items-end gap-2 px-4 py-3 border-t border-gray-100 shrink-0">
            <textarea v-model="draft" rows="1" placeholder="Write a comment…"
              class="flex-1 resize-none bg-gray-100 rounded-2xl px-4 py-2.5 text-sm text-gray-800 placeholder-gray-400 focus:outline-none max-h-28"
              @keydown.enter.exact.prevent="submit"></textarea>
            <button type="submit" :disabled="!draft.trim() || submitting"
              :class="['shrink-0 w-10 h-10 rounded-full flex items-center justify-center transition-all',
                draft.trim() && !submitting ? 'bg-indigo-500 hover:bg-indigo-600 text-white' : 'bg-gray-200 text-gray-400 cursor-not-allowed']">
              <svg v-if="!submitting" class="w-4 h-4 rotate-90" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                <path stroke-linecap="round" stroke-linejoin="round" d="M12 19l9 2-9-18-9 18 9-2zm0 0v-8"/>
              </svg>
              <div v-else class="w-4 h-4 border-2 border-white border-t-transparent rounded-full animate-spin"></div>
            </button>
          </form>
          <p v-if="submitError" class="px-5 pb-3 text-xs text-red-500">{{ submitError }}</p>
        </div>
      </div>
    </Transition>
  </Teleport>
</template>

<script setup>
import { ref, watch } from 'vue';
import { postsApi } from '@/api/posts.js';
import UserAvatar from '@/components/ui/UserAvatar.vue';

const props = defineProps({
  open:       { type: Boolean, required: true },
  postId:     { type: Number, default: null },
  canComment: { type: Boolean, default: true },
});
const emit = defineEmits(['close', 'added']);

const comments    = ref([]);
const page        = ref(1);
const hasMore      = ref(false);
const loading     = ref(false);
const error       = ref('');
const draft       = ref('');
const submitting  = ref(false);
const submitError = ref('');

async function load(reset = false) {
  if (loading.value || !props.postId) return;
  loading.value = true;
  error.value = '';
  const nextPage = reset ? 1 : page.value;
  try {
    const { data } = await postsApi.comments(props.postId, { page: nextPage, per_page: 15 });
    comments.value = reset ? data.data : [...comments.value, ...data.data];
    page.value = data.meta.current_page + 1;
    hasMore.value = data.meta.has_more;
  } catch (e) {
    error.value = e.response?.data?.message
      || (e.message === 'Network Error' ? 'Network error.' : 'Failed to load comments.');
  } finally {
    loading.value = false;
  }
}

async function submit() {
  const text = draft.value.trim();
  if (!text || submitting.value) return;
  submitting.value = true;
  submitError.value = '';
  try {
    const { data } = await postsApi.addComment(props.postId, text);
    // Real-time local update: prepend the new comment immediately.
    comments.value.unshift(data.comment);
    draft.value = '';
    emit('added', props.postId);
  } catch (e) {
    submitError.value = e.response?.status === 403
      ? 'You must follow this user to comment.'
      : (e.response?.data?.message || 'Failed to add comment.');
  } finally {
    submitting.value = false;
  }
}

// Lazy-load comments each time the modal opens.
watch(() => props.open, (isOpen) => {
  if (isOpen) {
    comments.value = [];
    page.value = 1;
    hasMore.value = false;
    draft.value = '';
    submitError.value = '';
    load(true);
  }
});

function formatDate(iso) {
  if (!iso) return '';
  const d = new Date(iso);
  return d.toLocaleDateString(undefined, { month: 'short', day: 'numeric' }) + ' ' +
    d.toLocaleTimeString(undefined, { hour: '2-digit', minute: '2-digit' });
}
</script>
