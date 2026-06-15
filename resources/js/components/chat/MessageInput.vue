<template>
  <div class="px-4 py-3 bg-white border-t border-gray-100 shrink-0">

    <!-- ── Selected-file preview tray ──────────────────────────────────────── -->
    <div v-if="selectedFiles.length" class="flex flex-wrap gap-2 mb-2">
      <div v-for="(item, i) in selectedFiles" :key="item.id"
        class="relative group">

        <!-- Image thumbnail -->
        <img v-if="item.isImage" :src="item.previewUrl" alt=""
          class="w-16 h-16 rounded-lg object-cover border border-gray-200" />

        <!-- File (PDF) chip -->
        <div v-else
          class="w-40 h-16 rounded-lg border border-gray-200 bg-gray-50 flex items-center gap-2 px-2">
          <div class="w-9 h-9 rounded bg-red-100 flex items-center justify-center shrink-0">
            <svg class="w-5 h-5 text-red-500" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.5">
              <path stroke-linecap="round" stroke-linejoin="round" d="M19.5 14.25v-2.625a3.375 3.375 0 00-3.375-3.375h-1.5A1.125 1.125 0 0113.5 7.125v-1.5a3.375 3.375 0 00-3.375-3.375H8.25m2.25 0H5.625c-.621 0-1.125.504-1.125 1.125v17.25c0 .621.504 1.125 1.125 1.125h12.75c.621 0 1.125-.504 1.125-1.125V11.25a9 9 0 00-9-9z"/>
            </svg>
          </div>
          <div class="min-w-0">
            <p class="text-xs font-medium text-gray-700 truncate">{{ item.file.name }}</p>
            <p class="text-[11px] text-gray-400">{{ formatSize(item.file.size) }}</p>
          </div>
        </div>

        <!-- Remove button -->
        <button type="button" @click="removeFile(i)"
          class="absolute -top-1.5 -right-1.5 w-5 h-5 bg-gray-700 text-white rounded-full flex items-center justify-center text-xs shadow hover:bg-red-500 transition-colors"
          title="Remove">×</button>
      </div>
    </div>

    <!-- ── Upload progress / error ─────────────────────────────────────────── -->
    <div v-if="sending && uploadProgress !== null" class="mb-2">
      <div class="h-1.5 bg-gray-200 rounded-full overflow-hidden">
        <div class="h-full bg-indigo-500 transition-all duration-150" :style="{ width: uploadProgress + '%' }"></div>
      </div>
      <p class="text-[11px] text-gray-400 mt-1">Uploading… {{ uploadProgress }}%</p>
    </div>
    <p v-if="error" class="text-xs text-red-500 mb-2">{{ error }}</p>

    <form @submit.prevent="handleSend" class="flex items-end gap-2">

      <!-- Text area container -->
      <div class="flex-1 flex items-end bg-gray-100 rounded-2xl px-4 py-2.5 gap-2">

        <!-- Emoji toggle button -->
        <button
          type="button"
          ref="emojiButtonRef"
          @click.stop="togglePicker"
          :class="[
            'shrink-0 transition-colors mb-0.5',
            pickerOpen ? 'text-indigo-500' : 'text-gray-400 hover:text-indigo-500',
          ]"
          title="Emoji">
          <svg class="w-5 h-5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.5">
            <path stroke-linecap="round" stroke-linejoin="round" d="M15.182 15.182a4.5 4.5 0 01-6.364 0M21 12a9 9 0 11-18 0 9 9 0 0118 0zM9.75 9.75c0 .414-.168.75-.375.75S9 10.164 9 9.75 9.168 9 9.375 9s.375.336.375.75zm-.375 0h.008v.015h-.008V9.75zm5.625 0c0 .414-.168.75-.375.75s-.375-.336-.375-.75.168-.75.375-.75.375.336.375.75zm-.375 0h.008v.015h-.008V9.75z"/>
          </svg>
        </button>

        <textarea
          ref="inputRef"
          v-model="body"
          placeholder="Enter Message..."
          rows="1"
          class="flex-1 resize-none bg-transparent text-sm text-gray-800 placeholder-gray-400 focus:outline-none max-h-32 overflow-y-auto leading-relaxed"
          @keydown.enter.exact.prevent="handleSend"
          @keydown.shift.enter="addNewline"
          @input="handleTyping"
        />

        <!-- Attachment (any file: images + PDF) -->
        <button type="button" @click="fileInputRef?.click()"
          class="shrink-0 text-gray-400 hover:text-indigo-500 transition-colors mb-0.5" title="Attach file">
          <svg class="w-5 h-5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.5">
            <path stroke-linecap="round" stroke-linejoin="round" d="M18.375 12.739l-7.693 7.693a4.5 4.5 0 01-6.364-6.364l10.94-10.94A3 3 0 1119.5 7.372L8.552 18.32m.009-.01l-.01.01m5.699-9.941l-7.81 7.81a1.5 1.5 0 002.112 2.13"/>
          </svg>
        </button>

        <!-- Image-only shortcut -->
        <button type="button" @click="imageInputRef?.click()"
          class="shrink-0 text-gray-400 hover:text-indigo-500 transition-colors mb-0.5" title="Send image">
          <svg class="w-5 h-5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.5">
            <path stroke-linecap="round" stroke-linejoin="round" d="M2.25 15.75l5.159-5.159a2.25 2.25 0 013.182 0l5.159 5.159m-1.5-1.5l1.409-1.409a2.25 2.25 0 013.182 0l2.909 2.909m-18 3.75h16.5a1.5 1.5 0 001.5-1.5V6a1.5 1.5 0 00-1.5-1.5H3.75A1.5 1.5 0 002.25 6v12a1.5 1.5 0 001.5 1.5zm10.5-11.25h.008v.008h-.008V8.25zm.375 0a.375.375 0 11-.75 0 .375.375 0 01.75 0z"/>
          </svg>
        </button>

        <!-- Hidden file inputs -->
        <input ref="fileInputRef" type="file" multiple class="hidden"
          accept="image/jpeg,image/png,image/webp,image/gif,application/pdf"
          @change="onFilesSelected" />
        <input ref="imageInputRef" type="file" multiple class="hidden"
          accept="image/jpeg,image/png,image/webp,image/gif"
          @change="onFilesSelected" />
      </div>

      <!-- Send button -->
      <button type="submit"
        :disabled="!canSend"
        :class="[
          'shrink-0 w-11 h-11 rounded-full flex items-center justify-center transition-all shadow-sm',
          canSend
            ? 'bg-indigo-500 hover:bg-indigo-600 text-white'
            : 'bg-gray-200 text-gray-400 cursor-not-allowed',
        ]">
        <svg v-if="!sending" class="w-5 h-5 rotate-90" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
          <path stroke-linecap="round" stroke-linejoin="round" d="M12 19l9 2-9-18-9 18 9-2zm0 0v-8"/>
        </svg>
        <div v-else class="w-4 h-4 border-2 border-white border-t-transparent rounded-full animate-spin"></div>
      </button>
    </form>

    <!-- Emoji picker (Teleported to body, positioned above the emoji button) -->
    <EmojiPicker
      :open="pickerOpen"
      :anchor-el="emojiButtonRef"
      @select="insertEmoji"
      @close="pickerOpen = false"
    />
  </div>
</template>

<script setup>
import { ref, computed, nextTick, onBeforeUnmount } from 'vue';
import { useMessagesStore } from '@/stores/messages.js';
import { messagesApi }      from '@/api/conversations.js';
import EmojiPicker          from '@/components/chat/EmojiPicker.vue';

const props = defineProps({ conversationId: { type: Number, required: true } });
const emit  = defineEmits(['sent']);

const messagesStore  = useMessagesStore();
const body           = ref('');
const sending        = ref(false);
const inputRef       = ref(null);
const emojiButtonRef = ref(null);
const pickerOpen     = ref(false);

// ── File attachments ──────────────────────────────────────────────────────────
const fileInputRef   = ref(null);
const imageInputRef  = ref(null);
const selectedFiles  = ref([]);       // [{ id, file, isImage, previewUrl }]
const uploadProgress = ref(null);     // 0–100 while uploading, null otherwise
const error          = ref('');

const MAX_SIZE  = 5 * 1024 * 1024;    // 5 MB
const MAX_FILES = 10;
const ALLOWED   = ['image/jpeg', 'image/png', 'image/webp', 'image/gif', 'application/pdf'];

let fileSeq = 0;

const canSend = computed(() =>
  !sending.value && (body.value.trim().length > 0 || selectedFiles.value.length > 0)
);

function onFilesSelected(event) {
  error.value = '';
  const picked = Array.from(event.target.files || []);
  event.target.value = ''; // allow re-selecting the same file later

  for (const file of picked) {
    if (selectedFiles.value.length >= MAX_FILES) {
      error.value = `You can attach up to ${MAX_FILES} files per message.`;
      break;
    }
    if (!ALLOWED.includes(file.type)) {
      error.value = 'Only images (JPG, PNG, WEBP, GIF) and PDF files are allowed.';
      continue;
    }
    if (file.size > MAX_SIZE) {
      error.value = `“${file.name}” is larger than 5 MB.`;
      continue;
    }
    const isImage = file.type.startsWith('image/');
    selectedFiles.value.push({
      id: ++fileSeq,
      file,
      isImage,
      previewUrl: isImage ? URL.createObjectURL(file) : null,
    });
  }
}

function removeFile(index) {
  const [removed] = selectedFiles.value.splice(index, 1);
  if (removed?.previewUrl) URL.revokeObjectURL(removed.previewUrl);
  error.value = '';
}

function clearFiles() {
  selectedFiles.value.forEach(f => f.previewUrl && URL.revokeObjectURL(f.previewUrl));
  selectedFiles.value = [];
}

function formatSize(bytes) {
  if (bytes < 1024) return `${bytes} B`;
  if (bytes < 1024 * 1024) return `${(bytes / 1024).toFixed(0)} KB`;
  return `${(bytes / 1024 / 1024).toFixed(1)} MB`;
}

onBeforeUnmount(clearFiles);

// ── Emoji ────────────────────────────────────────────────────────────────────

function togglePicker() {
  pickerOpen.value = !pickerOpen.value;
}

function insertEmoji(emoji) {
  const textarea = inputRef.value;
  if (!textarea) {
    body.value += emoji;
    return;
  }

  const start  = textarea.selectionStart ?? body.value.length;
  const end    = textarea.selectionEnd   ?? body.value.length;
  const before = body.value.slice(0, start);
  const after  = body.value.slice(end);
  body.value   = before + emoji + after;

  nextTick(() => {
    const newPos = start + emoji.length;
    textarea.setSelectionRange(newPos, newPos);
    textarea.focus();
  });
}

// ── Send ─────────────────────────────────────────────────────────────────────

async function handleSend() {
  if (!canSend.value) return;
  const text  = body.value.trim();
  const files = selectedFiles.value.map(f => f.file);

  pickerOpen.value = false;
  sending.value    = true;
  error.value      = '';
  stopTyping();

  try {
    if (files.length > 0) {
      uploadProgress.value = 0;
      await messagesStore.sendMessageWithFiles(
        props.conversationId,
        { body: text, files },
        (pct) => { uploadProgress.value = pct; }
      );
    } else {
      await messagesStore.sendMessage(props.conversationId, text);
    }
    // Success — reset composer.
    body.value = '';
    clearFiles();
    emit('sent');
    inputRef.value?.focus();
  } catch (err) {
    error.value = err.response?.data?.message
      || (err.message === 'Network Error' ? 'Network error — check your connection and try again.' : 'Failed to send. Please try again.');
  } finally {
    sending.value = false;
    uploadProgress.value = null;
  }
}

function addNewline() { body.value += '\n'; }

// ── Typing indicator ─────────────────────────────────────────────────────────

let typingTimeout = null;
let isTyping = false;

function handleTyping() {
  if (!isTyping) {
    isTyping = true;
    messagesApi.typing(props.conversationId, true).catch(() => {});
  }
  clearTimeout(typingTimeout);
  typingTimeout = setTimeout(stopTyping, 2000);
}

function stopTyping() {
  if (isTyping) {
    isTyping = false;
    messagesApi.typing(props.conversationId, false).catch(() => {});
  }
  clearTimeout(typingTimeout);
}
</script>
