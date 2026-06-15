<template>
  <Teleport to="body">
    <Transition
      enter-active-class="transition duration-150 ease-out" enter-from-class="opacity-0"
      leave-active-class="transition duration-100 ease-in" leave-to-class="opacity-0">
      <div v-if="open" class="fixed inset-0 z-[80] bg-black/60 flex items-end sm:items-center justify-center sm:p-4" @click.self="$emit('close')">
        <div class="bg-white w-full sm:max-w-md sm:rounded-2xl rounded-t-2xl shadow-2xl max-h-[80vh] flex flex-col overflow-hidden">

          <!-- Header -->
          <div class="flex items-center justify-between px-5 py-4 border-b border-gray-100 shrink-0">
            <h2 class="font-semibold text-gray-900 flex items-center gap-2">
              <svg class="w-5 h-5 text-gray-500" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.5">
                <path stroke-linecap="round" stroke-linejoin="round" d="M2.036 12.322a1.012 1.012 0 010-.639C3.423 7.51 7.36 4.5 12 4.5c4.638 0 8.573 3.007 9.963 7.178.07.207.07.431 0 .639C20.577 16.49 16.64 19.5 12 19.5c-4.638 0-8.573-3.007-9.963-7.178z"/>
                <path stroke-linecap="round" stroke-linejoin="round" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z"/>
              </svg>
              {{ count }} {{ count === 1 ? 'view' : 'views' }}
            </h2>
            <button @click="$emit('close')" class="text-gray-400 hover:text-gray-600">
              <svg class="w-5 h-5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                <path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12"/>
              </svg>
            </button>
          </div>

          <!-- Search -->
          <div class="px-5 py-3 shrink-0">
            <div class="flex items-center gap-2 bg-gray-100 rounded-lg px-3 py-2">
              <svg class="w-4 h-4 text-gray-400 shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                <path stroke-linecap="round" stroke-linejoin="round" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z"/>
              </svg>
              <input v-model="search" type="text" placeholder="Search viewers…"
                class="flex-1 bg-transparent text-sm text-gray-800 placeholder-gray-400 focus:outline-none" />
            </div>
          </div>

          <!-- List -->
          <div ref="scrollEl" class="flex-1 overflow-y-auto px-5 pb-5" @scroll.passive="onScroll">
            <div v-if="loading && viewers.length === 0" class="flex justify-center py-10">
              <div class="w-6 h-6 border-2 border-indigo-500 border-t-transparent rounded-full animate-spin"></div>
            </div>
            <div v-else-if="error" class="text-center py-10">
              <p class="text-sm text-red-500 mb-2">{{ error }}</p>
              <button @click="reload" class="text-sm text-indigo-600 font-medium hover:underline">Try again</button>
            </div>
            <div v-else-if="viewers.length === 0" class="text-center text-sm text-gray-400 py-10">
              {{ search.trim() ? 'No viewers match your search.' : 'No views yet.' }}
            </div>

            <div v-else class="space-y-3">
              <div v-for="v in viewers" :key="v.id" class="flex items-center gap-3">
                <UserAvatar :user="v.viewer" size="sm" class="shrink-0" />
                <div class="min-w-0 flex-1">
                  <p class="text-sm font-medium text-gray-800 truncate">{{ v.viewer?.name || 'Deleted user' }}</p>
                  <p class="text-[11px] text-gray-400">{{ formatTime(v.viewed_at) }}</p>
                </div>
              </div>

              <div v-if="loading" class="flex justify-center py-3">
                <div class="w-5 h-5 border-2 border-indigo-400 border-t-transparent rounded-full animate-spin"></div>
              </div>
              <div v-else-if="hasMore" class="text-center py-2">
                <button @click="loadMore" class="text-sm text-indigo-600 font-medium hover:underline">Load more</button>
              </div>
            </div>
          </div>
        </div>
      </div>
    </Transition>
  </Teleport>
</template>

<script setup>
import { ref, watch } from 'vue';
import { statusesApi } from '@/api/statuses.js';
import UserAvatar from '@/components/ui/UserAvatar.vue';

const props = defineProps({
  open:     { type: Boolean, required: true },
  statusId: { type: Number, default: null },
});
defineEmits(['close']);

const viewers = ref([]);
const count   = ref(0);
const page    = ref(1);
const hasMore = ref(false);
const loading = ref(false);
const error   = ref('');
const search  = ref('');
const scrollEl = ref(null);

let searchTimer = null;

async function load(reset = false) {
  if (loading.value || !props.statusId) return;
  loading.value = true;
  error.value = '';
  const nextPage = reset ? 1 : page.value;
  try {
    const { data } = await statusesApi.viewers(props.statusId, {
      page: nextPage, per_page: 20, search: search.value.trim() || undefined,
    });
    viewers.value = reset ? data.data : [...viewers.value, ...data.data];
    count.value = data.count;
    page.value = data.meta.current_page + 1;
    hasMore.value = data.meta.has_more;
  } catch (e) {
    error.value = e.response?.status === 403
      ? 'You are not allowed to view this.'
      : (e.response?.data?.message || (e.message === 'Network Error' ? 'Network error.' : 'Failed to load viewers.'));
  } finally {
    loading.value = false;
  }
}

function loadMore() { if (!loading.value && hasMore.value) load(false); }
function reload() { page.value = 1; load(true); }

function onScroll(e) {
  const el = e.target;
  if (el.scrollTop + el.clientHeight >= el.scrollHeight - 120) loadMore();
}

// Debounced search.
watch(search, () => {
  clearTimeout(searchTimer);
  searchTimer = setTimeout(() => { page.value = 1; load(true); }, 300);
});

watch(() => props.open, (isOpen) => {
  if (isOpen) {
    viewers.value = [];
    count.value = 0;
    page.value = 1;
    hasMore.value = false;
    search.value = '';
    load(true);
  }
});

function formatTime(iso) {
  if (!iso) return '';
  const d = new Date(iso), now = new Date(), diff = now - d;
  if (diff < 60000) return 'just now';
  if (diff < 3600000) return `${Math.floor(diff / 60000)}m ago`;
  if (diff < 86400000) return `${Math.floor(diff / 3600000)}h ago`;
  return d.toLocaleDateString(undefined, { month: 'short', day: 'numeric' }) + ' ' +
    d.toLocaleTimeString(undefined, { hour: '2-digit', minute: '2-digit' });
}
</script>
