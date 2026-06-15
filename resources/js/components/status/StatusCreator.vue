<template>
  <Teleport to="body">
    <Transition
      enter-active-class="transition duration-150 ease-out" enter-from-class="opacity-0"
      leave-active-class="transition duration-100 ease-in" leave-to-class="opacity-0">
      <div v-if="open" class="fixed inset-0 z-[65] bg-black/50 flex items-center justify-center p-4" @click.self="close">
        <div class="bg-white rounded-2xl shadow-2xl w-full max-w-md overflow-hidden">

          <div class="flex items-center justify-between px-5 py-4 border-b border-gray-100">
            <h2 class="font-semibold text-gray-900">Add to your status</h2>
            <button @click="close" class="text-gray-400 hover:text-gray-600">
              <svg class="w-5 h-5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                <path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12"/>
              </svg>
            </button>
          </div>

          <!-- Type tabs -->
          <div class="flex gap-1 px-5 pt-3">
            <button @click="type = 'text'" :class="tabClass('text')">Text</button>
            <button @click="type = 'image'" :class="tabClass('image')">Image</button>
          </div>

          <div class="p-5">
            <!-- TEXT -->
            <div v-if="type === 'text'">
              <div class="rounded-xl flex items-center justify-center min-h-[140px] p-4 mb-3" :style="{ background }">
                <textarea v-model="content" rows="3" placeholder="Type a status…"
                  class="w-full bg-transparent text-white text-center text-lg font-semibold placeholder-white/70 focus:outline-none resize-none"></textarea>
              </div>
              <div class="flex gap-2">
                <button v-for="bg in backgrounds" :key="bg" @click="background = bg"
                  class="w-7 h-7 rounded-full border-2" :class="background === bg ? 'border-gray-800' : 'border-transparent'"
                  :style="{ background: bg }"></button>
              </div>
            </div>

            <!-- IMAGE -->
            <div v-else>
              <div v-if="previewUrl" class="relative rounded-xl overflow-hidden mb-3">
                <img :src="previewUrl" alt="" class="w-full max-h-72 object-contain bg-gray-100" />
                <button @click="clearImage" class="absolute top-2 right-2 w-7 h-7 bg-black/50 text-white rounded-full flex items-center justify-center">×</button>
              </div>
              <button v-else @click="fileInput?.click()"
                class="w-full min-h-[140px] rounded-xl border-2 border-dashed border-gray-200 flex flex-col items-center justify-center text-gray-400 hover:border-indigo-300 hover:text-indigo-400 transition-colors">
                <svg class="w-8 h-8 mb-1" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.5">
                  <path stroke-linecap="round" stroke-linejoin="round" d="M2.25 15.75l5.159-5.159a2.25 2.25 0 013.182 0l5.159 5.159m-1.5-1.5l1.409-1.409a2.25 2.25 0 013.182 0l2.909 2.909m-18 3.75h16.5a1.5 1.5 0 001.5-1.5V6a1.5 1.5 0 00-1.5-1.5H3.75A1.5 1.5 0 002.25 6v12a1.5 1.5 0 001.5 1.5z"/>
                </svg>
                <span class="text-sm">Choose an image</span>
              </button>
              <input ref="fileInput" type="file" class="hidden" accept="image/jpeg,image/png,image/webp,image/gif" @change="onFile" />
              <input v-model="content" type="text" placeholder="Add a caption (optional)"
                class="w-full mt-3 text-sm border border-gray-200 rounded-lg px-3 py-2 focus:outline-none focus:ring-1 focus:ring-indigo-400" />
            </div>

            <!-- Progress / error -->
            <div v-if="submitting && progress !== null" class="mt-3">
              <div class="h-1.5 bg-gray-200 rounded-full overflow-hidden">
                <div class="h-full bg-indigo-500 transition-all" :style="{ width: progress + '%' }"></div>
              </div>
            </div>
            <p v-if="error" class="text-xs text-red-500 mt-2">{{ error }}</p>
          </div>

          <div class="flex justify-end px-5 py-3 border-t border-gray-100">
            <button @click="submit" :disabled="!canPost"
              :class="['px-5 py-2 rounded-full text-sm font-medium transition-all',
                canPost ? 'bg-indigo-500 hover:bg-indigo-600 text-white' : 'bg-gray-200 text-gray-400 cursor-not-allowed']">
              {{ submitting ? 'Posting…' : 'Share status' }}
            </button>
          </div>
        </div>
      </div>
    </Transition>
  </Teleport>
</template>

<script setup>
import { ref, computed, watch, onBeforeUnmount } from 'vue';
import { useStatusesStore } from '@/stores/statuses.js';

const props = defineProps({ open: { type: Boolean, required: true } });
const emit = defineEmits(['close', 'created']);

const statusesStore = useStatusesStore();

const backgrounds = ['#6366f1', '#0ea5e9', '#10b981', '#f97316', '#ec4899', '#111827'];

const type       = ref('text');
const content    = ref('');
const background  = ref(backgrounds[0]);
const fileInput  = ref(null);
const file       = ref(null);
const previewUrl = ref(null);
const submitting = ref(false);
const progress   = ref(null);
const error      = ref('');

const MAX_SIZE = 5 * 1024 * 1024;
const ALLOWED  = ['image/jpeg', 'image/png', 'image/webp', 'image/gif'];

const canPost = computed(() => {
  if (submitting.value) return false;
  return type.value === 'image' ? !!file.value : content.value.trim().length > 0;
});

function tabClass(t) {
  return ['px-3 py-1.5 rounded-lg text-sm font-medium',
    type.value === t ? 'bg-indigo-50 text-indigo-600' : 'text-gray-500 hover:text-gray-700'];
}

function onFile(e) {
  error.value = '';
  const f = e.target.files?.[0];
  e.target.value = '';
  if (!f) return;
  if (!ALLOWED.includes(f.type)) { error.value = 'Only JPG, PNG, WEBP, or GIF images.'; return; }
  if (f.size > MAX_SIZE) { error.value = 'Image must be 5 MB or smaller.'; return; }
  clearImage();
  file.value = f;
  previewUrl.value = URL.createObjectURL(f);
}

function clearImage() {
  if (previewUrl.value) URL.revokeObjectURL(previewUrl.value);
  previewUrl.value = null;
  file.value = null;
}

async function submit() {
  if (!canPost.value) return;
  submitting.value = true;
  error.value = '';
  progress.value = 0;
  try {
    await statusesStore.createStatus({
      type: type.value,
      content: content.value.trim(),
      media: type.value === 'image' ? file.value : null,
      background: type.value === 'text' ? background.value : null,
    }, (pct) => { progress.value = pct; });
    emit('created');
    reset();
    emit('close');
  } catch (e) {
    error.value = e.response?.data?.message
      || (e.message === 'Network Error' ? 'Network error — please try again.' : 'Failed to post status.');
  } finally {
    submitting.value = false;
    progress.value = null;
  }
}

function reset() {
  type.value = 'text';
  content.value = '';
  background.value = backgrounds[0];
  clearImage();
  error.value = '';
}

function close() {
  if (submitting.value) return;
  emit('close');
}

watch(() => props.open, (o) => { if (o) reset(); });
onBeforeUnmount(clearImage);
</script>
