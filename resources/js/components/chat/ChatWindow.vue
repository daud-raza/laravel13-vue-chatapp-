<template>
  <div class="flex flex-col h-full bg-white">

    <!-- ── Header ─────────────────────────────────────────────────────── -->
    <div class="flex items-center gap-3 px-5 py-3 bg-white border-b border-gray-100 shrink-0">
      <!-- Avatar / group icon -->
      <button v-if="isGroup" @click="showGroupInfo = true" class="shrink-0">
        <GroupAvatar :group="activeConversation" size="md" />
      </button>
      <RouterLink v-else-if="otherUser" :to="`/users/${otherUser.id}`" class="shrink-0">
        <div class="relative">
          <UserAvatar :user="otherUser" size="md" />
          <span v-if="otherUser.is_online"
            class="absolute bottom-0 right-0 w-3 h-3 bg-green-400 rounded-full ring-2 ring-white"></span>
        </div>
      </RouterLink>

      <!-- Name / status -->
      <div class="flex-1 min-w-0">
        <template v-if="isGroup">
          <button @click="showGroupInfo = true" class="text-left">
            <p class="font-semibold text-gray-900 text-sm leading-tight">{{ activeConversation?.name }}</p>
            <p class="text-xs text-gray-400">{{ activeConversation?.members_count }} members</p>
          </button>
        </template>
        <template v-else-if="otherUser">
          <p class="font-semibold text-gray-900 text-sm leading-tight">{{ otherUser.name }}</p>
          <p class="text-xs" :class="otherUser.is_online ? 'text-green-500' : 'text-gray-400'">
            {{ otherUser.is_online ? 'Online' : `Last seen ${formatDate(otherUser.last_seen_at)}` }}
          </p>
        </template>
      </div>

      <!-- Action buttons -->
      <div class="flex items-center gap-1">
        <!-- Search (placeholder) -->
        <HeaderBtn title="Search">
          <svg class="w-5 h-5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.5">
            <path stroke-linecap="round" stroke-linejoin="round" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z"/>
          </svg>
        </HeaderBtn>
        <!-- Voice call (placeholder) -->
        <HeaderBtn title="Voice call">
          <svg class="w-5 h-5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.5">
            <path stroke-linecap="round" stroke-linejoin="round" d="M2.25 6.75c0 8.284 6.716 15 15 15h2.25a2.25 2.25 0 002.25-2.25v-1.372c0-.516-.351-.966-.852-1.091l-4.423-1.106c-.44-.11-.902.055-1.173.417l-.97 1.293c-.282.376-.769.542-1.21.38a12.035 12.035 0 01-7.143-7.143c-.162-.441.004-.928.38-1.21l1.293-.97c.363-.271.527-.734.417-1.173L6.963 3.102a1.125 1.125 0 00-1.091-.852H4.5A2.25 2.25 0 002.25 4.5v2.25z"/>
          </svg>
        </HeaderBtn>
        <!-- Video call (placeholder) -->
        <HeaderBtn title="Video call">
          <svg class="w-5 h-5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.5">
            <path stroke-linecap="round" stroke-linejoin="round" d="M15.75 10.5l4.72-4.72a.75.75 0 011.28.53v11.38a.75.75 0 01-1.28.53l-4.72-4.72M4.5 18.75h9a2.25 2.25 0 002.25-2.25v-9a2.25 2.25 0 00-2.25-2.25h-9A2.25 2.25 0 002.25 7.5v9a2.25 2.25 0 002.25 2.25z"/>
          </svg>
        </HeaderBtn>
        <!-- View profile / group info -->
        <HeaderBtn title="Info" @click="isGroup ? (showGroupInfo = true) : null">
          <svg class="w-5 h-5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.5">
            <path stroke-linecap="round" stroke-linejoin="round" d="M17.982 18.725A7.488 7.488 0 0012 15.75a7.488 7.488 0 00-5.982 2.975m11.963 0a9 9 0 10-11.963 0m11.963 0A8.966 8.966 0 0112 21a8.966 8.966 0 01-5.982-2.275M15 9.75a3 3 0 11-6 0 3 3 0 016 0z"/>
          </svg>
        </HeaderBtn>
        <!-- Wallpaper -->
        <HeaderBtn title="Wallpaper" @click="showWallpaper = true">
          <svg class="w-5 h-5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.5">
            <path stroke-linecap="round" stroke-linejoin="round" d="M2.25 15.75l5.159-5.159a2.25 2.25 0 013.182 0l5.159 5.159m-1.5-1.5l1.409-1.409a2.25 2.25 0 013.182 0l2.909 2.909m-18 3.75h16.5a1.5 1.5 0 001.5-1.5V6a1.5 1.5 0 00-1.5-1.5H3.75A1.5 1.5 0 002.25 6v12a1.5 1.5 0 001.5 1.5zm10.5-11.25h.008v.008h-.008V8.25zm.375 0a.375.375 0 11-.75 0 .375.375 0 01.75 0z"/>
          </svg>
        </HeaderBtn>
        <!-- More -->
        <HeaderBtn title="More">
          <svg class="w-5 h-5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.5">
            <path stroke-linecap="round" stroke-linejoin="round" d="M6.75 12a.75.75 0 11-1.5 0 .75.75 0 011.5 0zM12.75 12a.75.75 0 11-1.5 0 .75.75 0 011.5 0zM18.75 12a.75.75 0 11-1.5 0 .75.75 0 011.5 0z"/>
          </svg>
        </HeaderBtn>
      </div>
    </div>

    <!-- ── Messages area ───────────────────────────────────────────────── -->
    <div ref="messagesContainer"
      class="flex-1 overflow-y-auto px-5 py-4 space-y-1 bg-cover bg-center"
      :style="backgroundStyle"
      @scroll.passive="handleScroll">

      <!-- Load more -->
      <div class="text-center mb-2">
        <button v-if="messagesStore.hasMoreMessages(conversationId)"
          @click="loadMore" :disabled="loadingMore"
          class="text-xs text-indigo-500 hover:text-indigo-600 font-medium">
          <span v-if="loadingMore">Loading…</span>
          <span v-else>Load older messages</span>
        </button>
      </div>

      <template v-for="msg in messages" :key="msg.id">
        <MessageBubble
          :message="msg"
          :is-own="msg.sender_id === authStore.user?.id"
          :bubble="wallpaper.bubble"
          :is-group="isGroup"
          @delete="handleDeleteMessage"
        />
      </template>

      <TypingIndicator :conversation-id="conversationId" />
    </div>

    <!-- ── Message Input ───────────────────────────────────────────────── -->
    <MessageInput :conversation-id="conversationId" @sent="scrollToBottom" />

    <!-- Wallpaper picker -->
    <WallpaperPicker :open="showWallpaper" :conversation-id="conversationId" @close="showWallpaper = false" />

    <!-- Group info -->
    <GroupInfoModal v-if="isGroup" :open="showGroupInfo" :group-id="conversationId" @close="showGroupInfo = false" />
  </div>
</template>

<script setup>
import { ref, computed, watch, onUnmounted, nextTick } from 'vue';
import { RouterLink } from 'vue-router';
import { useAuthStore }          from '@/stores/auth.js';
import { useMessagesStore }      from '@/stores/messages.js';
import { useConversationsStore } from '@/stores/conversations.js';
import { useWallpaperStore }     from '@/stores/wallpaper.js';
import { messagesApi }           from '@/api/conversations.js';
import UserAvatar      from '@/components/ui/UserAvatar.vue';
import MessageBubble   from '@/components/chat/MessageBubble.vue';
import MessageInput    from '@/components/chat/MessageInput.vue';
import TypingIndicator from '@/components/chat/TypingIndicator.vue';
import WallpaperPicker from '@/components/chat/WallpaperPicker.vue';
import GroupAvatar     from '@/components/group/GroupAvatar.vue';
import GroupInfoModal  from '@/components/group/GroupInfoModal.vue';
import { useEchoChannel } from '@/composables/useEchoChannel.js';

// Inline header button component
const HeaderBtn = {
  props: ['title'],
  emits: ['click'],
  template: `<button :title="title" @click="$emit('click')"
    class="w-9 h-9 flex items-center justify-center rounded-lg text-gray-400 hover:text-indigo-500 hover:bg-indigo-50 transition-colors">
    <slot/>
  </button>`,
};

const props = defineProps({ conversationId: { type: Number, required: true } });

const authStore          = useAuthStore();
const messagesStore      = useMessagesStore();
const conversationsStore = useConversationsStore();
const wallpaperStore     = useWallpaperStore();

const messagesContainer = ref(null);
const loadingMore       = ref(false);
const showWallpaper     = ref(false);
const showGroupInfo     = ref(false);

const messages           = computed(() => messagesStore.getMessages(props.conversationId));
const activeConversation = computed(() => conversationsStore.activeConversation);
const isGroup            = computed(() => activeConversation.value?.is_group === true);
const otherUser          = computed(() => activeConversation.value?.other_participant);
const wallpaper          = computed(() => wallpaperStore.get(props.conversationId));

const backgroundStyle = computed(() => {
  const wp = wallpaper.value;
  return wp.type === 'upload' && wp.image_url
    ? { backgroundImage: `url('${wp.image_url}')` }
    : { background: wp.css };
});

watch(() => props.conversationId, async (id) => {
  if (id) {
    wallpaperStore.fetch(id).catch(() => {});
    await conversationsStore.fetchConversation(id);
    await messagesStore.fetchMessages(id);
    await markRead();
    await nextTick(scrollToBottom);
  }
}, { immediate: true });

async function markRead() {
  await messagesApi.markRead(props.conversationId).catch(() => {});
  conversationsStore.clearUnread(props.conversationId);
}

function scrollToBottom() {
  nextTick(() => {
    if (messagesContainer.value) {
      messagesContainer.value.scrollTop = messagesContainer.value.scrollHeight;
    }
  });
}

async function loadMore() {
  if (loadingMore.value) return;
  loadingMore.value = true;
  const container = messagesContainer.value;
  const prevHeight = container?.scrollHeight || 0;
  await messagesStore.loadMore(props.conversationId);
  await nextTick();
  if (container) container.scrollTop = container.scrollHeight - prevHeight;
  loadingMore.value = false;
}

async function handleDeleteMessage(msgId) {
  await messagesApi.delete(msgId);
  messagesStore.deleteMessage(props.conversationId, msgId);
}

function formatDate(dateStr) {
  if (!dateStr) return '';
  return new Date(dateStr).toLocaleDateString(undefined, { month: 'short', day: 'numeric' });
}

function handleScroll() {
  if (messagesContainer.value?.scrollTop === 0) loadMore();
}

// ── Real-time ──────────────────────────────────────────────────────────────
const { subscribe, unsubscribe } = useEchoChannel(
  () => `conversation.${props.conversationId}`,
  {
    'message.sent': (payload) => {
      const convId = payload.conversation_id ?? props.conversationId;
      messagesStore.appendMessage(convId, payload);
      conversationsStore.updateLastMessage(convId, payload);
      if (payload.sender_id !== authStore.user?.id) {
        document.hasFocus() ? markRead() : conversationsStore.incrementUnread(convId);
      }
      nextTick(scrollToBottom);
    },
    'message.deleted': (payload) => {
      messagesStore.deleteMessage(props.conversationId, payload.id);
    },
    'messages.read': (payload) => {
      messagesStore.markMessagesRead(props.conversationId, payload.user_id);
    },
    'user.typing': (payload) => {
      messagesStore.setTyping(props.conversationId, payload.name, payload.is_typing);
    },
    'group.updated': () => {
      if (isGroup.value) {
        conversationsStore.fetchConversation(props.conversationId).catch(() => {});
      }
    },
  }
);

watch(() => props.conversationId, (newId, oldId) => {
  if (oldId) unsubscribe();
  if (newId) subscribe();
}, { immediate: true });

onUnmounted(unsubscribe);
</script>
