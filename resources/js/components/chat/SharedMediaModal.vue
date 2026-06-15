<template>
  <Teleport to="body">
    <Transition
      enter-active-class="transition duration-150 ease-out" enter-from-class="opacity-0"
      leave-active-class="transition duration-100 ease-in" leave-to-class="opacity-0">
      <div v-if="open" class="fixed inset-0 z-50 bg-black/50 flex items-center justify-center p-4"
        @click.self="$emit('close')">
        <div class="bg-white rounded-2xl shadow-2xl w-full max-w-2xl max-h-[85vh] flex flex-col overflow-hidden">

          <!-- Header -->
          <div class="flex items-center justify-between px-5 py-4 border-b border-gray-100 shrink-0">
            <h2 class="font-semibold text-gray-900">Shared content</h2>
            <button @click="$emit('close')" class="text-gray-400 hover:text-gray-600" title="Close">
              <svg class="w-5 h-5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                <path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12"/>
              </svg>
            </button>
          </div>

          <!-- Tabs -->
          <div class="flex px-5 gap-1 border-b border-gray-100 shrink-0">
            <button v-for="t in tabs" :key="t.key" @click="setTab(t.key)"
              :class="['px-3 py-2.5 text-sm font-medium border-b-2 -mb-px transition-colors',
                activeTab === t.key
                  ? 'border-indigo-500 text-indigo-600'
                  : 'border-transparent text-gray-500 hover:text-gray-700']">
              {{ t.label }}
            </button>
          </div>

          <!-- Search -->
          <div class="px-5 py-3 shrink-0">
            <div class="flex items-center gap-2 bg-gray-100 rounded-lg px-3 py-2">
              <svg class="w-4 h-4 text-gray-400 shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                <path stroke-linecap="round" stroke-linejoin="round" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z"/>
              </svg>
              <input v-model="search" type="text" :placeholder="searchPlaceholder"
                class="flex-1 bg-transparent text-sm text-gray-800 placeholder-gray-400 focus:outline-none" />
            </div>
          </div>

          <!-- Body (scroll) -->
          <div ref="scrollEl" class="flex-1 overflow-y-auto px-5 pb-5" @scroll.passive="onScroll">

            <!-- Loading (initial) -->
            <div v-if="loading && items.length === 0" class="flex justify-center py-12">
              <div class="w-7 h-7 border-2 border-indigo-500 border-t-transparent rounded-full animate-spin"></div>
            </div>

            <!-- Error -->
            <div v-else-if="error" class="text-center py-12">
              <p class="text-sm text-red-500 mb-3">{{ error }}</p>
              <button @click="reload" class="text-sm text-indigo-600 font-medium hover:underline">Try again</button>
            </div>

            <!-- Empty -->
            <div v-else-if="filteredItems.length === 0" class="text-center py-12 text-sm text-gray-400">
              {{ emptyText }}
            </div>

            <!-- IMAGES grid -->
            <div v-else-if="activeTab === 'images'" class="grid grid-cols-3 sm:grid-cols-4 gap-2">
              <button v-for="img in filteredItems" :key="img.id" type="button"
                @click="lightbox = img"
                class="relative aspect-square rounded-lg overflow-hidden bg-gray-100 group focus:outline-none focus:ring-2 focus:ring-indigo-400">
                <img :src="img.url" :alt="img.original_name" loading="lazy"
                  class="w-full h-full object-cover group-hover:scale-105 transition-transform" />
                <span class="absolute inset-x-0 bottom-0 bg-gradient-to-t from-black/60 to-transparent px-1.5 py-1 text-[10px] text-white truncate text-left">
                  {{ img.sender?.name }} · {{ formatDate(img.shared_at) }}
                </span>
              </button>
            </div>

            <!-- DOCUMENTS list -->
            <div v-else-if="activeTab === 'documents'" class="space-y-2">
              <div v-for="doc in filteredItems" :key="doc.id"
                class="flex items-center gap-3 rounded-lg border border-gray-100 hover:bg-gray-50 px-3 py-2.5 transition-colors">
                <div class="w-10 h-10 rounded bg-red-100 flex items-center justify-center shrink-0">
                  <svg class="w-5 h-5 text-red-500" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.5">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M19.5 14.25v-2.625a3.375 3.375 0 00-3.375-3.375h-1.5A1.125 1.125 0 0113.5 7.125v-1.5a3.375 3.375 0 00-3.375-3.375H8.25m2.25 0H5.625c-.621 0-1.125.504-1.125 1.125v17.25c0 .621.504 1.125 1.125 1.125h12.75c.621 0 1.125-.504 1.125-1.125V11.25a9 9 0 00-9-9z"/>
                  </svg>
                </div>
                <div class="min-w-0 flex-1">
                  <p class="text-sm font-medium text-gray-800 truncate">{{ doc.original_name }}</p>
                  <p class="text-[11px] text-gray-400">
                    {{ formatSize(doc.size) }} · {{ doc.sender?.name }} · {{ formatDate(doc.shared_at) }}
                  </p>
                </div>
                <div class="flex items-center gap-1 shrink-0">
                  <a :href="doc.url" target="_blank" rel="noopener noreferrer"
                    class="w-8 h-8 flex items-center justify-center rounded-lg text-gray-400 hover:text-indigo-500 hover:bg-indigo-50" title="Open in new tab">
                    <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.8">
                      <path stroke-linecap="round" stroke-linejoin="round" d="M13.5 6H5.25A2.25 2.25 0 003 8.25v10.5A2.25 2.25 0 005.25 21h10.5A2.25 2.25 0 0018 18.75V10.5m-10.5 6L21 3m0 0h-5.25M21 3v5.25"/>
                    </svg>
                  </a>
                  <a :href="doc.url" :download="doc.original_name"
                    class="w-8 h-8 flex items-center justify-center rounded-lg text-gray-400 hover:text-indigo-500 hover:bg-indigo-50" title="Download">
                    <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.8">
                      <path stroke-linecap="round" stroke-linejoin="round" d="M3 16.5v2.25A2.25 2.25 0 005.25 21h13.5A2.25 2.25 0 0021 18.75V16.5M16.5 12L12 16.5m0 0L7.5 12m4.5 4.5V3"/>
                    </svg>
                  </a>
                </div>
              </div>
            </div>

            <!-- LINKS list -->
            <div v-else-if="activeTab === 'links'" class="space-y-2">
              <div v-for="(link, i) in filteredItems" :key="link.message_id + ':' + link.url"
                class="flex items-center gap-3 rounded-lg border border-gray-100 hover:bg-gray-50 px-3 py-2.5 transition-colors">
                <div class="w-10 h-10 rounded bg-indigo-100 flex items-center justify-center shrink-0">
                  <svg class="w-5 h-5 text-indigo-500" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.5">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M13.19 8.688a4.5 4.5 0 011.242 7.244l-4.5 4.5a4.5 4.5 0 01-6.364-6.364l1.757-1.757m13.35-.622l1.757-1.757a4.5 4.5 0 00-6.364-6.364l-4.5 4.5a4.5 4.5 0 001.242 7.244"/>
                  </svg>
                </div>
                <div class="min-w-0 flex-1">
                  <a :href="link.url" target="_blank" rel="noopener noreferrer"
                    class="text-sm font-medium text-indigo-600 hover:underline truncate block">{{ link.url }}</a>
                  <p class="text-[11px] text-gray-400">{{ link.sender?.name }} · {{ formatDate(link.shared_at) }}</p>
                </div>
                <div class="flex items-center gap-1 shrink-0">
                  <button @click="copyLink(link.url, i)"
                    class="w-8 h-8 flex items-center justify-center rounded-lg text-gray-400 hover:text-indigo-500 hover:bg-indigo-50" :title="copiedIdx === i ? 'Copied!' : 'Copy link'">
                    <svg v-if="copiedIdx === i" class="w-4 h-4 text-green-500" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                      <path stroke-linecap="round" stroke-linejoin="round" d="M4.5 12.75l6 6 9-13.5"/>
                    </svg>
                    <svg v-else class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.8">
                      <path stroke-linecap="round" stroke-linejoin="round" d="M15.75 17.25v3.375c0 .621-.504 1.125-1.125 1.125h-9.75a1.125 1.125 0 01-1.125-1.125V7.875c0-.621.504-1.125 1.125-1.125H6.75a9.06 9.06 0 011.5.124m7.5 10.376h3.375c.621 0 1.125-.504 1.125-1.125V11.25c0-4.46-3.243-8.161-7.5-8.876a9.06 9.06 0 00-1.5-.124H9.375c-.621 0-1.125.504-1.125 1.125v3.5m7.5 10.375H9.375a1.125 1.125 0 01-1.125-1.125v-9.25m12 6.625v-1.875a3.375 3.375 0 00-3.375-3.375h-1.5a1.125 1.125 0 01-1.125-1.125v-1.5a3.375 3.375 0 00-3.375-3.375H9.75"/>
                    </svg>
                  </button>
                  <a :href="link.url" target="_blank" rel="noopener noreferrer"
                    class="w-8 h-8 flex items-center justify-center rounded-lg text-gray-400 hover:text-indigo-500 hover:bg-indigo-50" title="Open in new tab">
                    <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.8">
                      <path stroke-linecap="round" stroke-linejoin="round" d="M13.5 6H5.25A2.25 2.25 0 003 8.25v10.5A2.25 2.25 0 005.25 21h10.5A2.25 2.25 0 0018 18.75V10.5m-10.5 6L21 3m0 0h-5.25M21 3v5.25"/>
                    </svg>
                  </a>
                </div>
              </div>
            </div>

            <!-- Loading more (pagination/infinite) -->
            <div v-if="loading && items.length > 0" class="flex justify-center py-4">
              <div class="w-5 h-5 border-2 border-indigo-400 border-t-transparent rounded-full animate-spin"></div>
            </div>
            <div v-else-if="hasMore && !error && filteredItems.length > 0" class="text-center py-3">
              <button @click="loadMore" class="text-sm text-indigo-600 font-medium hover:underline">Load more</button>
            </div>
          </div>
        </div>

        <!-- Image lightbox -->
        <div v-if="lightbox" class="fixed inset-0 z-[60] bg-black/80 flex items-center justify-center p-4" @click="lightbox = null">
          <img :src="lightbox.url" :alt="lightbox.original_name" class="max-w-full max-h-[90vh] rounded-lg object-contain" @click.stop />
          <button @click="lightbox = null" class="absolute top-4 right-4 w-10 h-10 rounded-full bg-white/15 hover:bg-white/25 text-white flex items-center justify-center">
            <svg class="w-5 h-5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
              <path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12"/>
            </svg>
          </button>
        </div>
      </div>
    </Transition>
  </Teleport>
</template>

<script setup>
import { ref, computed, watch } from 'vue';
import { sharedMediaApi } from '@/api/conversations.js';

const props = defineProps({
  open:           { type: Boolean, required: true },
  conversationId: { type: Number, required: true },
});
defineEmits(['close']);

const tabs = [
  { key: 'images',    label: 'Images' },
  { key: 'documents', label: 'Documents' },
  { key: 'links',     label: 'Links' },
];

const activeTab = ref('images');
const search    = ref('');
const scrollEl  = ref(null);
const lightbox  = ref(null);
const copiedIdx = ref(-1);

// Per-tab state so switching tabs preserves what was loaded.
const state = ref({
  images:    { items: [], page: 1, hasMore: false, loaded: false },
  documents: { items: [], page: 1, hasMore: false, loaded: false },
  links:     { items: [], page: 1, hasMore: false, loaded: false },
});
const loading = ref(false);
const error   = ref('');

const items = computed(() => state.value[activeTab.value].items);
const hasMore = computed(() => state.value[activeTab.value].hasMore);

const filteredItems = computed(() => {
  const q = search.value.trim().toLowerCase();
  if (!q) return items.value;
  if (activeTab.value === 'links') {
    return items.value.filter(l => l.url.toLowerCase().includes(q) || (l.sender?.name || '').toLowerCase().includes(q));
  }
  return items.value.filter(a =>
    (a.original_name || '').toLowerCase().includes(q) || (a.sender?.name || '').toLowerCase().includes(q));
});

const searchPlaceholder = computed(() =>
  activeTab.value === 'links' ? 'Search links…' : 'Search by name or sender…');

const emptyText = computed(() => ({
  images:    'No images shared in this chat yet.',
  documents: 'No documents shared in this chat yet.',
  links:     'No links shared in this chat yet.',
}[activeTab.value]));

const apiFor = {
  images:    sharedMediaApi.images,
  documents: sharedMediaApi.documents,
  links:     sharedMediaApi.links,
};

async function fetchPage(tab, page) {
  loading.value = true;
  error.value = '';
  try {
    const { data } = await apiFor[tab](props.conversationId, { page, per_page: tab === 'links' ? 30 : 24 });
    const s = state.value[tab];
    s.items = page === 1 ? data.data : [...s.items, ...data.data];
    s.page = data.meta.current_page;
    s.hasMore = data.meta.has_more;
    s.loaded = true;
  } catch (e) {
    error.value = e.response?.data?.message
      || (e.message === 'Network Error' ? 'Network error — check your connection.' : 'Failed to load shared content.');
  } finally {
    loading.value = false;
  }
}

function setTab(key) {
  activeTab.value = key;
  copiedIdx.value = -1;
  // Lazy-load each tab on first view.
  if (!state.value[key].loaded) fetchPage(key, 1);
}

function loadMore() {
  if (loading.value || !hasMore.value) return;
  fetchPage(activeTab.value, state.value[activeTab.value].page + 1);
}

function reload() {
  state.value[activeTab.value].loaded = false;
  fetchPage(activeTab.value, 1);
}

// Infinite scroll for the images tab.
function onScroll(e) {
  if (activeTab.value !== 'images') return;
  const el = e.target;
  if (el.scrollTop + el.clientHeight >= el.scrollHeight - 120) loadMore();
}

async function copyLink(url, idx) {
  try {
    await navigator.clipboard.writeText(url);
    copiedIdx.value = idx;
    setTimeout(() => { if (copiedIdx.value === idx) copiedIdx.value = -1; }, 1500);
  } catch { /* clipboard blocked — ignore */ }
}

// Reset & lazy-load when the modal opens or the conversation changes.
watch(() => props.open, (isOpen) => {
  if (isOpen) {
    state.value = {
      images:    { items: [], page: 1, hasMore: false, loaded: false },
      documents: { items: [], page: 1, hasMore: false, loaded: false },
      links:     { items: [], page: 1, hasMore: false, loaded: false },
    };
    search.value = '';
    activeTab.value = 'images';
    fetchPage('images', 1);
  }
});

function formatSize(bytes) {
  if (!bytes && bytes !== 0) return '';
  if (bytes < 1024) return `${bytes} B`;
  if (bytes < 1024 * 1024) return `${(bytes / 1024).toFixed(0)} KB`;
  return `${(bytes / 1024 / 1024).toFixed(1)} MB`;
}
function formatDate(iso) {
  if (!iso) return '';
  const d = new Date(iso);
  return d.toLocaleDateString(undefined, { month: 'short', day: 'numeric' }) + ' ' +
    d.toLocaleTimeString(undefined, { hour: '2-digit', minute: '2-digit' });
}
</script>
