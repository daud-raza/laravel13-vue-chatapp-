<template>
  <div class="flex flex-col h-full bg-white">

    <!-- ── Header ─────────────────────────────────────────────────────── -->
    <div class="flex items-center gap-3 px-5 py-3 bg-white border-b border-gray-100 shrink-0">
      <!-- Avatar / group icon -->
      <button v-if="isGroup" @click="showGroupInfo = true" class="shrink-0">
        <GroupAvatar :group="activeConversation" size="md" />
      </button>
      <button v-else-if="otherUser" type="button" @click="onAvatarClick" class="shrink-0">
        <div class="relative rounded-full"
          :class="otherHasStatus ? 'p-[2px] bg-gradient-to-tr from-indigo-500 to-pink-500' : ''">
          <span :class="otherHasStatus ? 'block bg-white rounded-full p-[1.5px]' : ''">
            <UserAvatar :user="otherUser" size="md" />
          </span>
          <span v-if="otherUser.is_online"
            class="absolute bottom-0 right-0 w-3 h-3 bg-green-400 rounded-full ring-2 ring-white"></span>
        </div>
      </button>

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
        <!-- Search this chat -->
        <HeaderBtn title="Search this chat" @click="toggleSearch">
          <svg class="w-5 h-5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.5">
            <path stroke-linecap="round" stroke-linejoin="round" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z"/>
          </svg>
        </HeaderBtn>
        <!-- Shared media, documents & links -->
        <HeaderBtn title="Shared content" @click="showSharedMedia = true">
          <svg class="w-5 h-5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.5">
            <path stroke-linecap="round" stroke-linejoin="round" d="M2.25 15.75l5.159-5.159a2.25 2.25 0 013.182 0l5.159 5.159m-1.5-1.5l1.409-1.409a2.25 2.25 0 013.182 0l2.909 2.909M3.75 4.5h16.5a1.5 1.5 0 011.5 1.5v12a1.5 1.5 0 01-1.5 1.5H3.75a1.5 1.5 0 01-1.5-1.5V6a1.5 1.5 0 011.5-1.5zm6 5.25a1.5 1.5 0 11-3 0 1.5 1.5 0 013 0z"/>
          </svg>
        </HeaderBtn>
        <!-- Wallpaper -->
        <HeaderBtn title="Wallpaper" @click="showWallpaper = true">
          <svg class="w-5 h-5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.5">
            <path stroke-linecap="round" stroke-linejoin="round" d="M2.25 15.75l5.159-5.159a2.25 2.25 0 013.182 0l5.159 5.159m-1.5-1.5l1.409-1.409a2.25 2.25 0 013.182 0l2.909 2.909m-18 3.75h16.5a1.5 1.5 0 001.5-1.5V6a1.5 1.5 0 00-1.5-1.5H3.75A1.5 1.5 0 002.25 6v12a1.5 1.5 0 001.5 1.5zm10.5-11.25h.008v.008h-.008V8.25zm.375 0a.375.375 0 11-.75 0 .375.375 0 01.75 0z"/>
          </svg>
        </HeaderBtn>
      </div>
    </div>

    <!-- ── In-chat search bar (toggled by the search icon) ─────────────────── -->
    <div v-if="searchOpen" class="flex items-center gap-2 px-5 py-2 bg-indigo-50 border-b border-indigo-100 shrink-0">
      <svg class="w-4 h-4 text-indigo-400 shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
        <path stroke-linecap="round" stroke-linejoin="round" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z"/>
      </svg>
      <input
        ref="searchInputRef"
        v-model="searchQuery"
        type="text"
        placeholder="Search messages in this chat…"
        class="flex-1 bg-transparent text-sm text-gray-800 placeholder-indigo-300 focus:outline-none"
        @keydown.esc="closeSearch"
      />
      <span v-if="searchQuery.trim()" class="text-xs text-indigo-400 shrink-0">
        {{ filteredMessages.length }} match{{ filteredMessages.length === 1 ? '' : 'es' }}
      </span>
      <button @click="closeSearch" class="shrink-0 text-indigo-400 hover:text-indigo-600" title="Close search">
        <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
          <path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12"/>
        </svg>
      </button>
    </div>

    <!-- ── Messages area ───────────────────────────────────────────────── -->
    <div ref="messagesContainer"
      class="flex-1 overflow-y-auto px-5 py-4 space-y-1 bg-cover bg-center"
      :style="backgroundStyle"
      @scroll.passive="handleScroll">

      <!-- Load more (hidden while searching) -->
      <div v-if="!isSearching" class="text-center mb-2">
        <button v-if="messagesStore.hasMoreMessages(conversationId)"
          @click="loadMore" :disabled="loadingMore"
          class="text-xs text-indigo-500 hover:text-indigo-600 font-medium">
          <span v-if="loadingMore">Loading…</span>
          <span v-else>Load older messages</span>
        </button>
      </div>

      <!-- No search results -->
      <div v-if="isSearching && filteredMessages.length === 0"
        class="text-center text-sm text-gray-500 py-8">
        No messages match “{{ searchQuery.trim() }}” in this chat.
      </div>

      <template v-for="msg in filteredMessages" :key="msg.id">
        <MessageBubble
          :message="msg"
          :is-own="msg.sender_id === authStore.user?.id"
          :bubble="wallpaper.bubble"
          :is-group="isGroup"
          :highlight="isSearching ? searchQuery.trim() : ''"
          @delete="handleDeleteMessage"
          @open-post="openSharedPost"
        />
      </template>

      <TypingIndicator v-if="!isSearching" :conversation-id="conversationId" />
    </div>

    <!-- ── Message Input ───────────────────────────────────────────────── -->
    <MessageInput :conversation-id="conversationId" @sent="scrollToBottom" />

    <!-- Wallpaper picker -->
    <WallpaperPicker :open="showWallpaper" :conversation-id="conversationId" @close="showWallpaper = false" />

    <!-- Shared media / documents / links -->
    <SharedMediaModal :open="showSharedMedia" :conversation-id="conversationId" @close="showSharedMedia = false" />

    <!-- Status viewer (opened from the header avatar) -->
    <StatusViewer :open="statusViewer.viewerOpen.value" :groups="statusViewer.groups.value"
      :start-group="0" @close="onStatusViewerClose" />

    <!-- Shared-post detail (opened from a shared-post chat card) -->
    <PostDetailModal :open="showSharedPost" :post-id="sharedPostId" :initial-post="sharedPostData"
      @close="showSharedPost = false" />

    <!-- Group info -->
    <GroupInfoModal v-if="isGroup" :open="showGroupInfo" :group-id="conversationId" @close="showGroupInfo = false" />
  </div>
</template>

<script setup>
import { ref, computed, watch, onUnmounted, nextTick, h } from 'vue';
import { RouterLink, useRouter } from 'vue-router';
import { useAuthStore }          from '@/stores/auth.js';
import { useMessagesStore }      from '@/stores/messages.js';
import { useConversationsStore } from '@/stores/conversations.js';
import { useWallpaperStore }     from '@/stores/wallpaper.js';
import { messagesApi }           from '@/api/conversations.js';
import UserAvatar      from '@/components/ui/UserAvatar.vue';
import MessageBubble   from '@/components/chat/MessageBubble.vue';
import PostDetailModal from '@/components/post/PostDetailModal.vue';
import MessageInput    from '@/components/chat/MessageInput.vue';
import TypingIndicator from '@/components/chat/TypingIndicator.vue';
import WallpaperPicker from '@/components/chat/WallpaperPicker.vue';
import SharedMediaModal from '@/components/chat/SharedMediaModal.vue';
import StatusViewer    from '@/components/status/StatusViewer.vue';
import GroupAvatar     from '@/components/group/GroupAvatar.vue';
import GroupInfoModal  from '@/components/group/GroupInfoModal.vue';
import { useEchoChannel } from '@/composables/useEchoChannel.js';
import { useUserStatusViewer } from '@/composables/useUserStatusViewer.js';
import { statusesApi } from '@/api/statuses.js';

// Inline header button component. Uses a render function (h) rather than a
// string `template`, because the app uses the runtime-only Vue build (no
// template compiler at runtime) — a string-template inline component renders
// nothing.
const HeaderBtn = {
  props: ['title'],
  emits: ['click'],
  setup(props, { slots, emit }) {
    return () => h('button', {
      title: props.title,
      onClick: () => emit('click'),
      class: 'w-9 h-9 flex items-center justify-center rounded-lg text-gray-400 hover:text-indigo-500 hover:bg-indigo-50 transition-colors',
    }, slots.default?.());
  },
};

const props = defineProps({ conversationId: { type: Number, required: true } });

const router             = useRouter();
const authStore          = useAuthStore();
const messagesStore      = useMessagesStore();
const conversationsStore = useConversationsStore();
const wallpaperStore     = useWallpaperStore();
const statusViewer       = useUserStatusViewer();

const messagesContainer = ref(null);
const loadingMore       = ref(false);
const showWallpaper     = ref(false);
const showGroupInfo     = ref(false);
const showSharedMedia   = ref(false);
const otherHasStatus    = ref(false);   // gradient ring on the header avatar
const showSharedPost    = ref(false);
const sharedPostId      = ref(null);
const sharedPostData    = ref(null);

// ── In-chat message search (this conversation only, client-side) ─────────────
const searchOpen     = ref(false);
const searchQuery    = ref('');
const searchInputRef = ref(null);

const messages           = computed(() => messagesStore.getMessages(props.conversationId));
const activeConversation = computed(() => conversationsStore.activeConversation);
const isGroup            = computed(() => activeConversation.value?.is_group === true);
const otherUser          = computed(() => activeConversation.value?.other_participant);
const wallpaper          = computed(() => wallpaperStore.get(props.conversationId));

const isSearching = computed(() => searchOpen.value && searchQuery.value.trim().length > 0);

// Filter only the messages of THIS conversation by body text — never touches
// other conversations or the global chat list.
const filteredMessages = computed(() => {
  if (!isSearching.value) return messages.value;
  const q = searchQuery.value.trim().toLowerCase();
  return messages.value.filter(m => !m.is_deleted && (m.body || '').toLowerCase().includes(q));
});

function toggleSearch() {
  searchOpen.value = !searchOpen.value;
  if (searchOpen.value) {
    nextTick(() => searchInputRef.value?.focus());
  } else {
    searchQuery.value = '';
  }
}

function closeSearch() {
  searchOpen.value = false;
  searchQuery.value = '';
}

const backgroundStyle = computed(() => {
  const wp = wallpaper.value;
  return wp.type === 'upload' && wp.image_url
    ? { backgroundImage: `url('${wp.image_url}')` }
    : { background: wp.css };
});

watch(() => props.conversationId, async (id) => {
  // Reset any active search when switching conversations.
  closeSearch();
  otherHasStatus.value = false;
  statusViewer.close();
  if (id) {
    wallpaperStore.fetch(id).catch(() => {});
    await conversationsStore.fetchConversation(id);
    await messagesStore.fetchMessages(id);
    await markRead();
    await nextTick(scrollToBottom);
    checkOtherStatus();
  }
}, { immediate: true });

// Whether the chat partner has UNSEEN active statuses (rings the avatar). A
// fully-seen status keeps the avatar but drops the gradient ring.
async function checkOtherStatus() {
  const id = otherUser.value?.id;
  if (!id) return;
  try {
    const { data } = await statusesApi.userStatuses(id);
    const statuses = data.data || [];
    otherHasStatus.value = statuses.some(s => !s.seen);
  } catch {
    otherHasStatus.value = false;
  }
}

// Avatar click → open the partner's status viewer, or fall back to their profile.
async function onAvatarClick() {
  const id = otherUser.value?.id;
  if (!id) return;
  const opened = await statusViewer.openForUser(id);
  if (!opened) router.push(`/users/${id}`);
}

// When the viewer closes, derive the ring from the (locally-updated) group the
// viewer just showed — avoids a re-fetch race against the view-marking POSTs.
function onStatusViewerClose() {
  const group = statusViewer.groups.value[0];
  if (group) {
    otherHasStatus.value = group.statuses.some(s => !s.seen);
  }
  statusViewer.close();
}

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

// Open a shared post in a detail modal — reuse the message's embedded post data
// when present (no extra fetch), else fetch by id.
function openSharedPost(postId) {
  const msg = messages.value.find(m => m.shared_post?.id === postId);
  sharedPostData.value = msg?.shared_post ?? null;
  sharedPostId.value = postId;
  showSharedPost.value = true;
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
