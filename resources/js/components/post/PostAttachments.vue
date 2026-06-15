<template>
  <div v-if="attachments.length" class="flex flex-col gap-2">

    <!-- Image gallery -->
    <div v-if="images.length" class="grid gap-1.5 rounded-xl overflow-hidden"
      :class="images.length === 1 ? 'grid-cols-1' : 'grid-cols-2'">
      <button v-for="img in images" :key="img.id" type="button"
        @click="lightbox = img"
        class="block overflow-hidden bg-gray-100 focus:outline-none focus:ring-2 focus:ring-indigo-400"
        :class="images.length === 1 ? 'rounded-xl' : 'rounded-lg'">
        <img :src="img.url" :alt="img.file_name" loading="lazy"
          class="w-full object-cover hover:opacity-95 transition-opacity"
          :class="images.length === 1 ? 'max-h-96' : 'h-44'" />
      </button>
    </div>

    <!-- PDF cards -->
    <a v-for="file in files" :key="file.id"
      :href="file.url" target="_blank" rel="noopener noreferrer"
      class="flex items-center gap-3 rounded-xl border border-gray-200 bg-gray-50 px-3 py-2.5 hover:bg-gray-100 transition-colors">
      <div class="w-10 h-10 rounded bg-red-100 flex items-center justify-center shrink-0">
        <svg class="w-5 h-5 text-red-500" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.5">
          <path stroke-linecap="round" stroke-linejoin="round" d="M19.5 14.25v-2.625a3.375 3.375 0 00-3.375-3.375h-1.5A1.125 1.125 0 0113.5 7.125v-1.5a3.375 3.375 0 00-3.375-3.375H8.25m2.25 0H5.625c-.621 0-1.125.504-1.125 1.125v17.25c0 .621.504 1.125 1.125 1.125h12.75c.621 0 1.125-.504 1.125-1.125V11.25a9 9 0 00-9-9z"/>
        </svg>
      </div>
      <div class="min-w-0 flex-1">
        <p class="text-sm font-medium text-gray-800 truncate">{{ file.file_name }}</p>
        <p class="text-[11px] text-gray-400">{{ formatSize(file.file_size) }}</p>
      </div>
      <a :href="file.url" :download="file.file_name" @click.stop
        class="shrink-0 text-gray-400 hover:text-indigo-500" title="Download">
        <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.8">
          <path stroke-linecap="round" stroke-linejoin="round" d="M3 16.5v2.25A2.25 2.25 0 005.25 21h13.5A2.25 2.25 0 0021 18.75V16.5M16.5 12L12 16.5m0 0L7.5 12m4.5 4.5V3"/>
        </svg>
      </a>
    </a>

    <!-- Lightbox -->
    <Teleport to="body">
      <div v-if="lightbox" class="fixed inset-0 z-[60] bg-black/80 flex items-center justify-center p-4" @click="lightbox = null">
        <img :src="lightbox.url" :alt="lightbox.file_name" class="max-w-full max-h-[90vh] rounded-lg object-contain" @click.stop />
        <button @click="lightbox = null" class="absolute top-4 right-4 w-10 h-10 rounded-full bg-white/15 hover:bg-white/25 text-white flex items-center justify-center">
          <svg class="w-5 h-5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
            <path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12"/>
          </svg>
        </button>
      </div>
    </Teleport>
  </div>
</template>

<script setup>
import { ref, computed } from 'vue';

const props = defineProps({ attachments: { type: Array, default: () => [] } });

const images = computed(() => props.attachments.filter(a => a.kind === 'image'));
const files  = computed(() => props.attachments.filter(a => a.kind !== 'image'));
const lightbox = ref(null);

function formatSize(bytes) {
  if (!bytes && bytes !== 0) return '';
  if (bytes < 1024) return `${bytes} B`;
  if (bytes < 1024 * 1024) return `${(bytes / 1024).toFixed(0)} KB`;
  return `${(bytes / 1024 / 1024).toFixed(1)} MB`;
}
</script>
