<template>
  <Teleport to="body">
    <Transition name="fade">
      <div
        v-if="open"
        class="fixed inset-0 z-50 flex items-center justify-center p-4 bg-black/40"
        @click.self="$emit('close')"
      >
        <div class="w-full max-w-lg bg-white rounded-2xl shadow-xl flex flex-col max-h-[85vh]">
          <!-- Header -->
          <div class="flex items-center justify-between px-6 py-4 border-b border-gray-200">
            <h2 class="text-lg font-semibold text-gray-900">Chat wallpaper</h2>
            <button class="p-1.5 text-gray-400 hover:text-gray-600 rounded-md" @click="$emit('close')" title="Close">
              <svg class="w-5 h-5" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12" /></svg>
            </button>
          </div>

          <!-- Body -->
          <div class="flex-1 overflow-y-auto p-6">
            <p class="text-sm text-gray-500 mb-4">Choose a background for this chat. Message colors adjust automatically.</p>

            <div class="grid grid-cols-3 sm:grid-cols-4 gap-3">
              <!-- Predefined swatches -->
              <button
                v-for="wp in store.catalog"
                :key="wp.key"
                @click="choose(wp.key)"
                :disabled="busy"
                class="relative aspect-[3/4] rounded-xl border-2 overflow-hidden transition-all focus:outline-none"
                :class="current.key === wp.key ? 'border-blue-600 ring-2 ring-blue-200' : 'border-gray-200 hover:border-gray-300'"
                :style="{ background: wp.css }"
                :title="wp.label"
              >
                <span class="absolute bottom-1 left-0 right-0 text-[10px] font-medium text-center text-white drop-shadow">
                  {{ wp.label }}
                </span>
                <span v-if="current.key === wp.key" class="absolute top-1 right-1 w-5 h-5 bg-blue-600 text-white rounded-full flex items-center justify-center text-xs">✓</span>
              </button>

              <!-- Upload tile -->
              <button
                @click="fileInput?.click()"
                :disabled="busy"
                class="aspect-[3/4] rounded-xl border-2 border-dashed border-gray-300 hover:border-blue-400 flex flex-col items-center justify-center text-gray-400 hover:text-blue-500 transition-colors"
                :class="current.type === 'upload' ? 'border-blue-600 ring-2 ring-blue-200' : ''"
              >
                <svg class="w-6 h-6 mb-1" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5" d="M12 16.5V9.75m0 0l-3 3m3-3l3 3M6.75 19.5a4.5 4.5 0 01-1.41-8.775 5.25 5.25 0 0110.233-2.33 3 3 0 013.758 3.848A3.752 3.752 0 0118 19.5H6.75z" /></svg>
                <span class="text-[10px] font-medium">Upload</span>
              </button>
            </div>

            <input ref="fileInput" type="file" accept="image/jpeg,image/png,image/webp" class="hidden" @change="onFile" />

            <p v-if="error" class="mt-4 text-sm text-red-600">{{ error }}</p>
          </div>
        </div>
      </div>
    </Transition>
  </Teleport>
</template>

<script setup>
import { ref, computed } from 'vue';
import { useWallpaperStore } from '@/stores/wallpaper.js';

const props = defineProps({
  open:           { type: Boolean, default: false },
  conversationId: { type: Number,  required: true },
});
defineEmits(['close']);

const store = useWallpaperStore();

const fileInput = ref(null);
const busy      = ref(false);
const error     = ref('');

const current = computed(() => store.get(props.conversationId));

async function choose(key) {
  if (busy.value) return;
  busy.value = true;
  error.value = '';
  try {
    await store.setPredefined(props.conversationId, key);
  } catch {
    error.value = 'Could not apply wallpaper. Please try again.';
  } finally {
    busy.value = false;
  }
}

async function onFile(e) {
  const file = e.target.files?.[0];
  e.target.value = ''; // allow re-selecting the same file
  if (!file) return;

  if (file.size > 5 * 1024 * 1024) {
    error.value = 'Image must be 5MB or smaller.';
    return;
  }

  busy.value = true;
  error.value = '';
  try {
    await store.upload(props.conversationId, file);
  } catch (err) {
    error.value = err.response?.data?.message || 'Upload failed. Please try again.';
  } finally {
    busy.value = false;
  }
}
</script>

<style scoped>
.fade-enter-active,
.fade-leave-active { transition: opacity 0.15s ease; }
.fade-enter-from,
.fade-leave-to { opacity: 0; }
</style>
