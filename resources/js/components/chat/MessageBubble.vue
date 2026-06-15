<template>
  <!-- Own messages: pushed right, no avatar -->
  <div v-if="isOwn" class="flex justify-end mb-1 group">
    <div class="flex flex-col items-end max-w-xs lg:max-w-md xl:max-w-lg">
      <div class="relative px-3.5 py-2 rounded-2xl rounded-br-sm shadow-sm text-sm leading-relaxed whitespace-pre-wrap break-words"
        :class="message.is_deleted ? 'opacity-60 italic' : ''"
        :style="{ backgroundColor: bubble.own.bg, color: bubble.own.text }">
        <span v-if="hasBody" v-html="renderedBody"></span>
        <MessageAttachments v-if="!message.is_deleted" :attachments="attachments" :has-body="hasBody" />
        <SharedPostCard v-if="isSharedPost" :post="message.shared_post" :class="hasBody ? 'mt-1.5' : ''" @open="$emit('open-post', $event)" />
        <!-- delete button -->
        <button v-if="!message.is_deleted"
          @click="$emit('delete', message.id)"
          class="absolute -top-2 -right-2 hidden group-hover:flex w-5 h-5 bg-red-500 text-white rounded-full items-center justify-center text-xs shadow">
          ×
        </button>
      </div>
      <!-- time + read ticks -->
      <div class="flex items-center gap-1 mt-0.5 px-1">
        <span class="text-[11px]" :style="{ color: bubble.meta || '#9ca3af' }">{{ formatTime(message.created_at) }}</span>
        <span class="text-[11px]" :style="{ color: isRead ? '#6366f1' : (bubble.meta || '#9ca3af') }">✓✓</span>
      </div>
    </div>
  </div>

  <!-- Received messages: avatar + bubble on left -->
  <div v-else class="flex items-end gap-2 mb-1">
    <!-- sender avatar (clickable → profile) -->
    <div class="shrink-0 w-8">
      <template v-if="showAvatar">
        <RouterLink v-if="senderId" :to="`/users/${senderId}`" class="block">
          <UserAvatar :user="message.sender" size="sm" />
        </RouterLink>
        <UserAvatar v-else :user="message.sender" size="sm" />
      </template>
    </div>

    <div class="flex flex-col items-start max-w-xs lg:max-w-md xl:max-w-lg">
      <!-- sender name (groups only) — clickable → profile -->
      <template v-if="isGroup">
        <RouterLink v-if="senderId" :to="`/users/${senderId}`"
          class="text-xs text-gray-500 hover:text-indigo-600 hover:underline font-medium mb-0.5 ml-1 cursor-pointer">
          {{ senderName }}
        </RouterLink>
        <span v-else class="text-xs text-gray-400 italic font-medium mb-0.5 ml-1">
          {{ senderName }}
        </span>
      </template>

      <div class="relative px-3.5 py-2 rounded-2xl rounded-bl-sm shadow-sm text-sm leading-relaxed whitespace-pre-wrap break-words"
        :class="message.is_deleted ? 'opacity-60 italic' : ''"
        :style="{ backgroundColor: bubble.received.bg, color: bubble.received.text }">
        <span v-if="hasBody" v-html="renderedBody"></span>
        <MessageAttachments v-if="!message.is_deleted" :attachments="attachments" :has-body="hasBody" />
        <SharedPostCard v-if="isSharedPost" :post="message.shared_post" :class="hasBody ? 'mt-1.5' : ''" @open="$emit('open-post', $event)" />
      </div>

      <!-- time -->
      <div class="flex items-center gap-1 mt-0.5 px-1">
        <span class="text-[11px]" :style="{ color: bubble.meta || '#9ca3af' }">{{ formatTime(message.created_at) }}</span>
      </div>
    </div>
  </div>
</template>

<script setup>
import { computed } from 'vue';
import { RouterLink } from 'vue-router';
import { useAuthStore } from '@/stores/auth.js';
import UserAvatar from '@/components/ui/UserAvatar.vue';
import MessageAttachments from '@/components/chat/MessageAttachments.vue';
import SharedPostCard from '@/components/chat/SharedPostCard.vue';

const props = defineProps({
  message:  { type: Object, required: true },
  isOwn:    { type: Boolean, default: false },
  isGroup:  { type: Boolean, default: false },
  showAvatar: { type: Boolean, default: true },
  bubble: {
    type: Object,
    default: () => ({
      own:      { bg: '#6366f1', text: '#ffffff' },
      received: { bg: '#f3f4f6', text: '#111827' },
      meta:     '#9ca3af',
    }),
  },
  // Search term to highlight inside the message body ('' = no highlight).
  highlight: { type: String, default: '' },
});

defineEmits(['delete', 'open-post']);

const authStore = useAuthStore();

const attachments  = computed(() => props.message.attachments || []);
const hasBody      = computed(() => !!(props.message.body && props.message.body.length));
const isSharedPost = computed(() => props.message.type === 'post' || props.message.shared_post_id != null || !!props.message.shared_post);

// Sender id is null when the account was deleted → name shown non-clickable.
const senderId   = computed(() => props.message.sender?.id ?? null);
const senderName = computed(() => props.message.sender?.name || 'Deleted User');

const isRead = computed(() => {
  if (!props.message.read_by) return false;
  return props.message.read_by.some(id => id !== authStore.user?.id);
});

// Escape HTML first — message bodies are user content and end up in v-html, so
// everything must be escaped before we inject our own <a>/<mark> markup.
function escapeHtml(str) {
  return String(str)
    .replace(/&/g, '&amp;')
    .replace(/</g, '&lt;')
    .replace(/>/g, '&gt;')
    .replace(/"/g, '&quot;')
    .replace(/'/g, '&#39;');
}

function escapeRegExp(str) {
  return str.replace(/[.*+?^${}()|[\]\\]/g, '\\$&');
}

// Matches http(s):// and bare www. URLs. Trailing punctuation that is usually
// sentence punctuation rather than part of the URL is trimmed off afterwards.
const URL_RE = /\b(https?:\/\/[^\s<]+|www\.[^\s<]+)/gi;

// Turn detected URLs into safe links opening in a new tab. Operates on
// already-HTML-escaped text. Multiple URLs in one message are all linked.
function linkify(escapedText) {
  return escapedText.replace(URL_RE, (match) => {
    // Pull trailing punctuation out of the link (e.g. "see https://x.com.")
    const trailing = match.match(/[.,!?;:)\]'"]+$/);
    let url = match;
    let tail = '';
    if (trailing) {
      tail = trailing[0];
      url  = match.slice(0, -tail.length);
    }
    const href = url.startsWith('www.') ? `http://${url}` : url;
    return `<a href="${href}" target="_blank" rel="noopener noreferrer" class="underline break-all hover:opacity-80">${url}</a>${tail}`;
  });
}

// Single render path used for every bubble: escape → linkify → (optional)
// highlight. Highlighting is applied to text segments only, never inside the
// generated <a> tags, so links stay intact while search terms are marked.
const renderedBody = computed(() => {
  const escaped = escapeHtml(props.message.body || '');
  let html = linkify(escaped);

  const term = props.highlight.trim();
  if (term) {
    const re = new RegExp(`(${escapeRegExp(escapeHtml(term))})`, 'gi');
    // Split on anchor tags so we only highlight the surrounding text.
    html = html
      .split(/(<a\b[^>]*>.*?<\/a>)/gi)
      .map(part => part.startsWith('<a')
        ? part
        : part.replace(re, '<mark class="bg-yellow-200 text-inherit rounded px-0.5">$1</mark>'))
      .join('');
  }
  return html;
});

function formatTime(dateStr) {
  if (!dateStr) return '';
  return new Date(dateStr).toLocaleTimeString(undefined, { hour: '2-digit', minute: '2-digit' });
}
</script>
