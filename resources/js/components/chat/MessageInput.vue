<template>
  <div class="px-4 py-3 bg-white border-t border-gray-100 shrink-0">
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

        <!-- Attachment placeholder -->
        <button type="button" class="shrink-0 text-gray-400 hover:text-indigo-500 transition-colors mb-0.5">
          <svg class="w-5 h-5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.5">
            <path stroke-linecap="round" stroke-linejoin="round" d="M18.375 12.739l-7.693 7.693a4.5 4.5 0 01-6.364-6.364l10.94-10.94A3 3 0 1119.5 7.372L8.552 18.32m.009-.01l-.01.01m5.699-9.941l-7.81 7.81a1.5 1.5 0 002.112 2.13"/>
          </svg>
        </button>

        <!-- Image placeholder -->
        <button type="button" class="shrink-0 text-gray-400 hover:text-indigo-500 transition-colors mb-0.5">
          <svg class="w-5 h-5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.5">
            <path stroke-linecap="round" stroke-linejoin="round" d="M2.25 15.75l5.159-5.159a2.25 2.25 0 013.182 0l5.159 5.159m-1.5-1.5l1.409-1.409a2.25 2.25 0 013.182 0l2.909 2.909m-18 3.75h16.5a1.5 1.5 0 001.5-1.5V6a1.5 1.5 0 00-1.5-1.5H3.75A1.5 1.5 0 002.25 6v12a1.5 1.5 0 001.5 1.5zm10.5-11.25h.008v.008h-.008V8.25zm.375 0a.375.375 0 11-.75 0 .375.375 0 01.75 0z"/>
          </svg>
        </button>
      </div>

      <!-- Send button -->
      <button type="submit"
        :disabled="!body.trim() || sending"
        :class="[
          'shrink-0 w-11 h-11 rounded-full flex items-center justify-center transition-all shadow-sm',
          body.trim() && !sending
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
import { ref, nextTick } from 'vue';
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

let typingTimeout = null;
let isTyping = false;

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

  // Restore cursor position after the inserted emoji
  nextTick(() => {
    const newPos = start + emoji.length;
    textarea.setSelectionRange(newPos, newPos);
    textarea.focus();
  });
}

// ── Send ─────────────────────────────────────────────────────────────────────

async function handleSend() {
  const text = body.value.trim();
  if (!text || sending.value) return;
  pickerOpen.value = false;
  sending.value    = true;
  body.value       = '';
  stopTyping();
  try {
    await messagesStore.sendMessage(props.conversationId, text);
    emit('sent');
    inputRef.value?.focus();
  } finally {
    sending.value = false;
  }
}

function addNewline() { body.value += '\n'; }

// ── Typing indicator ─────────────────────────────────────────────────────────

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
