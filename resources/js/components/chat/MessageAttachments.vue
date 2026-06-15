<template>
  <div v-if="attachments.length" class="flex flex-col gap-1.5" :class="hasBody ? 'mt-1.5' : ''">

    <!-- Image grid -->
    <div v-if="images.length" class="grid gap-1"
      :class="images.length === 1 ? 'grid-cols-1' : 'grid-cols-2'">
      <button v-for="img in images" :key="img.id" type="button"
        @click="openLightbox(img)"
        class="block overflow-hidden rounded-lg bg-black/5 focus:outline-none focus:ring-2 focus:ring-indigo-400">
        <img
          :src="img.url"
          :alt="img.original_name"
          loading="lazy"
          class="w-full h-40 object-cover hover:opacity-95 transition-opacity"
        />
      </button>
    </div>

    <!-- File (PDF) cards -->
    <a v-for="file in files" :key="file.id"
      :href="file.url" target="_blank" rel="noopener noreferrer"
      class="flex items-center gap-2.5 rounded-lg border border-black/10 bg-black/5 px-2.5 py-2 hover:bg-black/10 transition-colors max-w-xs">
      <div class="w-9 h-9 rounded bg-red-100 flex items-center justify-center shrink-0">
        <svg class="w-5 h-5 text-red-500" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.5">
          <path stroke-linecap="round" stroke-linejoin="round" d="M19.5 14.25v-2.625a3.375 3.375 0 00-3.375-3.375h-1.5A1.125 1.125 0 0113.5 7.125v-1.5a3.375 3.375 0 00-3.375-3.375H8.25m2.25 0H5.625c-.621 0-1.125.504-1.125 1.125v17.25c0 .621.504 1.125 1.125 1.125h12.75c.621 0 1.125-.504 1.125-1.125V11.25a9 9 0 00-9-9z"/>
        </svg>
      </div>
      <div class="min-w-0 flex-1">
        <p class="text-xs font-medium truncate" :style="{ color: 'inherit' }">{{ file.original_name }}</p>
        <p class="text-[11px] opacity-70">{{ formatSize(file.size) }} · {{ formatTime(file.created_at) }}</p>
      </div>
      <!-- Download (download attribute forces save) -->
      <a :href="file.url" :download="file.original_name"
        @click.stop
        class="shrink-0 opacity-70 hover:opacity-100" title="Download">
        <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.8">
          <path stroke-linecap="round" stroke-linejoin="round" d="M3 16.5v2.25A2.25 2.25 0 005.25 21h13.5A2.25 2.25 0 0021 18.75V16.5M16.5 12L12 16.5m0 0L7.5 12m4.5 4.5V3"/>
        </svg>
      </a>
    </a>

    <!-- Image lightbox modal -->
    <Teleport to="body">
      <Transition
        enter-active-class="transition duration-150 ease-out" enter-from-class="opacity-0"
        leave-active-class="transition duration-100 ease-in" leave-to-class="opacity-0">
        <div v-if="lightbox"
          class="fixed inset-0 z-[60] bg-black/80 flex items-center justify-center p-4"
          @click="closeLightbox">
          <img :src="lightbox.url" :alt="lightbox.original_name"
            class="max-w-full max-h-[90vh] rounded-lg shadow-2xl object-contain" @click.stop />
          <!-- Controls -->
          <div class="absolute top-4 right-4 flex items-center gap-2" @click.stop>
            <a :href="lightbox.url" :download="lightbox.original_name"
              class="w-10 h-10 rounded-full bg-white/15 hover:bg-white/25 text-white flex items-center justify-center" title="Download">
              <svg class="w-5 h-5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.8">
                <path stroke-linecap="round" stroke-linejoin="round" d="M3 16.5v2.25A2.25 2.25 0 005.25 21h13.5A2.25 2.25 0 0021 18.75V16.5M16.5 12L12 16.5m0 0L7.5 12m4.5 4.5V3"/>
              </svg>
            </a>
            <button @click="closeLightbox"
              class="w-10 h-10 rounded-full bg-white/15 hover:bg-white/25 text-white flex items-center justify-center" title="Close">
              <svg class="w-5 h-5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                <path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12"/>
              </svg>
            </button>
          </div>
        </div>
      </Transition>
    </Teleport>
  </div>
</template>

<script setup>
import { ref, computed, onUnmounted } from 'vue';

const props = defineProps({
  attachments: { type: Array, default: () => [] },
  hasBody:     { type: Boolean, default: false },
});

const images = computed(() => props.attachments.filter(a => a.kind === 'image'));
const files  = computed(() => props.attachments.filter(a => a.kind !== 'image'));

const lightbox = ref(null);

function openLightbox(img) {
  lightbox.value = img;
  document.addEventListener('keydown', onKey);
}
function closeLightbox() {
  lightbox.value = null;
  document.removeEventListener('keydown', onKey);
}
function onKey(e) {
  if (e.key === 'Escape') closeLightbox();
}
onUnmounted(() => document.removeEventListener('keydown', onKey));

function formatSize(bytes) {
  if (!bytes && bytes !== 0) return '';
  if (bytes < 1024) return `${bytes} B`;
  if (bytes < 1024 * 1024) return `${(bytes / 1024).toFixed(0)} KB`;
  return `${(bytes / 1024 / 1024).toFixed(1)} MB`;
}
function formatTime(dateStr) {
  if (!dateStr) return '';
  return new Date(dateStr).toLocaleTimeString(undefined, { hour: '2-digit', minute: '2-digit' });
}
</script>
