<template>
  <Teleport to="body">
    <Transition
      enter-active-class="transition duration-150 ease-out" enter-from-class="opacity-0"
      leave-active-class="transition duration-100 ease-in" leave-to-class="opacity-0">
      <div v-if="open" class="fixed inset-0 z-50 bg-black/50 flex items-center justify-center p-4" @click.self="close">
        <div class="bg-white rounded-2xl shadow-2xl w-full max-w-lg max-h-[85vh] flex flex-col overflow-hidden">

          <div class="flex items-center justify-between px-5 py-4 border-b border-gray-100 shrink-0">
            <h2 class="font-semibold text-gray-900">Create post</h2>
            <button @click="close" class="text-gray-400 hover:text-gray-600">
              <svg class="w-5 h-5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                <path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12"/>
              </svg>
            </button>
          </div>

          <div class="flex-1 overflow-y-auto px-5 py-4">
            <textarea v-model="content" rows="4" placeholder="What's on your mind?"
              class="w-full resize-none text-sm text-gray-800 placeholder-gray-400 focus:outline-none"></textarea>

            <!-- Selected file previews -->
            <div v-if="selectedFiles.length" class="flex flex-wrap gap-2 mt-3">
              <div v-for="(item, i) in selectedFiles" :key="item.id" class="relative">
                <img v-if="item.isImage" :src="item.previewUrl" class="w-20 h-20 rounded-lg object-cover border border-gray-200" />
                <div v-else class="w-40 h-20 rounded-lg border border-gray-200 bg-gray-50 flex items-center gap-2 px-2">
                  <div class="w-8 h-8 rounded bg-red-100 flex items-center justify-center shrink-0">
                    <svg class="w-4 h-4 text-red-500" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.5">
                      <path stroke-linecap="round" stroke-linejoin="round" d="M19.5 14.25v-2.625a3.375 3.375 0 00-3.375-3.375h-1.5A1.125 1.125 0 0113.5 7.125v-1.5a3.375 3.375 0 00-3.375-3.375H8.25m2.25 0H5.625c-.621 0-1.125.504-1.125 1.125v17.25c0 .621.504 1.125 1.125 1.125h12.75c.621 0 1.125-.504 1.125-1.125V11.25a9 9 0 00-9-9z"/>
                    </svg>
                  </div>
                  <div class="min-w-0">
                    <p class="text-xs font-medium text-gray-700 truncate">{{ item.file.name }}</p>
                    <p class="text-[11px] text-gray-400">{{ formatSize(item.file.size) }}</p>
                  </div>
                </div>
                <button type="button" @click="removeFile(i)"
                  class="absolute -top-1.5 -right-1.5 w-5 h-5 bg-gray-700 text-white rounded-full flex items-center justify-center text-xs shadow hover:bg-red-500">×</button>
              </div>
            </div>

            <!-- Progress / error -->
            <div v-if="submitting && progress !== null" class="mt-3">
              <div class="h-1.5 bg-gray-200 rounded-full overflow-hidden">
                <div class="h-full bg-indigo-500 transition-all" :style="{ width: progress + '%' }"></div>
              </div>
              <p class="text-[11px] text-gray-400 mt-1">Uploading… {{ progress }}%</p>
            </div>
            <p v-if="error" class="text-xs text-red-500 mt-2">{{ error }}</p>
          </div>

          <!-- Toolbar -->
          <div class="flex items-center justify-between px-5 py-3 border-t border-gray-100 shrink-0">
            <div class="flex items-center gap-1">
              <button type="button" @click="imageInput?.click()" class="w-9 h-9 flex items-center justify-center rounded-lg text-gray-400 hover:text-indigo-500 hover:bg-indigo-50" title="Add images">
                <svg class="w-5 h-5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.5">
                  <path stroke-linecap="round" stroke-linejoin="round" d="M2.25 15.75l5.159-5.159a2.25 2.25 0 013.182 0l5.159 5.159m-1.5-1.5l1.409-1.409a2.25 2.25 0 013.182 0l2.909 2.909m-18 3.75h16.5a1.5 1.5 0 001.5-1.5V6a1.5 1.5 0 00-1.5-1.5H3.75A1.5 1.5 0 002.25 6v12a1.5 1.5 0 001.5 1.5zm10.5-11.25h.008v.008h-.008V8.25zm.375 0a.375.375 0 11-.75 0 .375.375 0 01.75 0z"/>
                </svg>
              </button>
              <button type="button" @click="fileInput?.click()" class="w-9 h-9 flex items-center justify-center rounded-lg text-gray-400 hover:text-indigo-500 hover:bg-indigo-50" title="Attach PDF">
                <svg class="w-5 h-5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.5">
                  <path stroke-linecap="round" stroke-linejoin="round" d="M18.375 12.739l-7.693 7.693a4.5 4.5 0 01-6.364-6.364l10.94-10.94A3 3 0 1119.5 7.372L8.552 18.32m.009-.01l-.01.01m5.699-9.941l-7.81 7.81a1.5 1.5 0 002.112 2.13"/>
                </svg>
              </button>
              <input ref="imageInput" type="file" multiple class="hidden" accept="image/jpeg,image/png,image/webp,image/gif" @change="onFiles" />
              <input ref="fileInput" type="file" multiple class="hidden" accept="image/jpeg,image/png,image/webp,image/gif,application/pdf" @change="onFiles" />
            </div>
            <button @click="submit" :disabled="!canPost"
              :class="['px-5 py-2 rounded-full text-sm font-medium transition-all',
                canPost ? 'bg-indigo-500 hover:bg-indigo-600 text-white' : 'bg-gray-200 text-gray-400 cursor-not-allowed']">
              {{ submitting ? 'Posting…' : 'Post' }}
            </button>
          </div>
        </div>
      </div>
    </Transition>
  </Teleport>
</template>

<script setup>
import { ref, computed, onBeforeUnmount } from 'vue';
import { usePostsStore } from '@/stores/posts.js';

const props = defineProps({ open: { type: Boolean, required: true } });
const emit = defineEmits(['close', 'created']);

const postsStore = usePostsStore();
const content    = ref('');
const imageInput = ref(null);
const fileInput  = ref(null);
const selectedFiles = ref([]);
const submitting = ref(false);
const progress   = ref(null);
const error      = ref('');

const MAX_SIZE = 5 * 1024 * 1024;
const MAX_FILES = 10;
const ALLOWED = ['image/jpeg', 'image/png', 'image/webp', 'image/gif', 'application/pdf'];

let seq = 0;

const canPost = computed(() =>
  !submitting.value && (content.value.trim().length > 0 || selectedFiles.value.length > 0));

function onFiles(e) {
  error.value = '';
  const picked = Array.from(e.target.files || []);
  e.target.value = '';
  for (const file of picked) {
    if (selectedFiles.value.length >= MAX_FILES) { error.value = `Up to ${MAX_FILES} files per post.`; break; }
    if (!ALLOWED.includes(file.type)) { error.value = 'Only images and PDF files are allowed.'; continue; }
    if (file.size > MAX_SIZE) { error.value = `“${file.name}” is larger than 5 MB.`; continue; }
    const isImage = file.type.startsWith('image/');
    selectedFiles.value.push({ id: ++seq, file, isImage, previewUrl: isImage ? URL.createObjectURL(file) : null });
  }
}

function removeFile(i) {
  const [r] = selectedFiles.value.splice(i, 1);
  if (r?.previewUrl) URL.revokeObjectURL(r.previewUrl);
}

function clearFiles() {
  selectedFiles.value.forEach(f => f.previewUrl && URL.revokeObjectURL(f.previewUrl));
  selectedFiles.value = [];
}

async function submit() {
  if (!canPost.value) return;
  submitting.value = true;
  error.value = '';
  progress.value = 0;
  try {
    const post = await postsStore.createPost(
      { content: content.value.trim(), files: selectedFiles.value.map(f => f.file) },
      (pct) => { progress.value = pct; }
    );
    content.value = '';
    clearFiles();
    emit('created', post);
    emit('close');
  } catch (e) {
    error.value = e.response?.data?.message
      || (e.message === 'Network Error' ? 'Network error — please try again.' : 'Failed to create post.');
  } finally {
    submitting.value = false;
    progress.value = null;
  }
}

function close() {
  if (submitting.value) return;
  emit('close');
}

function formatSize(bytes) {
  if (bytes < 1024) return `${bytes} B`;
  if (bytes < 1024 * 1024) return `${(bytes / 1024).toFixed(0)} KB`;
  return `${(bytes / 1024 / 1024).toFixed(1)} MB`;
}

onBeforeUnmount(clearFiles);
</script>
