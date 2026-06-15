<template>
  <aside class="w-80 bg-white flex flex-col shrink-0 overflow-hidden border-r border-gray-100">
    <!-- Header -->
    <div class="px-5 pt-5 pb-3 shrink-0">
      <h1 class="text-xl font-bold text-gray-900 mb-4">Chats</h1>

      <!-- Search -->
      <div class="relative">
        <svg class="absolute left-3 top-1/2 -translate-y-1/2 w-4 h-4 text-gray-400" fill="none" viewBox="0 0 24 24" stroke="currentColor">
          <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z"/>
        </svg>
        <input v-model="searchQuery" type="text" placeholder="Search messages or users"
          class="w-full pl-9 pr-4 py-2.5 bg-gray-100 rounded-xl text-sm text-gray-700 placeholder-gray-400 focus:outline-none focus:ring-2 focus:ring-indigo-400 border-none" />
      </div>
    </div>

    <!-- Recent contacts row -->
    <div v-if="!searchQuery && recentDirect.length" class="px-5 pb-3 shrink-0">
      <div class="flex gap-4 overflow-x-auto no-scrollbar py-1">
        <button v-for="conv in recentDirect" :key="conv.id"
          @click="$emit('select', conv.id)"
          class="flex flex-col items-center gap-1 shrink-0">
          <div class="relative">
            <UserAvatar :user="conv.other_participant" size="md" />
            <span v-if="conv.other_participant?.is_online"
              class="absolute bottom-0 right-0 w-3 h-3 bg-green-400 rounded-full ring-2 ring-white"></span>
          </div>
          <span class="text-xs text-gray-500 truncate w-14 text-center">
            {{ conv.other_participant?.name?.split(' ')[0] || '?' }}
          </span>
        </button>
      </div>
    </div>

    <!-- Section label -->
    <div class="px-5 py-1 shrink-0">
      <span class="text-xs font-semibold text-gray-400 uppercase tracking-wider">Recent</span>
    </div>

    <!-- Loading -->
    <div v-if="loading && conversations.length === 0" class="flex-1 flex items-center justify-center">
      <div class="animate-spin w-6 h-6 rounded-full border-4 border-indigo-500 border-t-transparent"></div>
    </div>

    <!-- Empty -->
    <div v-else-if="conversations.length === 0" class="flex-1 flex items-center justify-center text-center p-6">
      <div>
        <p class="text-gray-400 text-sm">No conversations yet.</p>
        <RouterLink to="/users" class="text-indigo-500 text-sm hover:text-indigo-600 mt-1 inline-block">Find people to chat →</RouterLink>
      </div>
    </div>

    <!-- No search match -->
    <div v-else-if="filteredConversations.length === 0" class="flex-1 flex items-center justify-center p-6">
      <p class="text-gray-400 text-sm">No chats match "{{ searchQuery }}"</p>
    </div>

    <!-- List -->
    <ul v-else class="flex-1 overflow-y-auto">
      <li v-for="conv in filteredConversations" :key="conv.id"
        @click="$emit('select', conv.id)"
        :class="[
          'flex items-center gap-3 px-4 py-3 cursor-pointer transition-colors relative',
          activeConversationId === conv.id
            ? 'bg-indigo-50 border-r-[3px] border-indigo-500'
            : 'hover:bg-gray-50',
        ]">

        <!-- Avatar -->
        <div class="relative shrink-0">
          <GroupAvatar v-if="conv.is_group" :group="conv" size="md" />
          <UserAvatar v-else :user="conv.other_participant" size="md" />
          <!-- Online dot -->
          <span v-if="!conv.is_group && conv.other_participant?.is_online"
            class="absolute bottom-0 right-0 w-3 h-3 bg-green-400 rounded-full ring-2 ring-white"></span>
        </div>

        <!-- Text -->
        <div class="flex-1 min-w-0">
          <div class="flex items-center justify-between gap-2">
            <span class="font-semibold text-gray-900 text-sm truncate">
              {{ conv.is_group ? conv.name : (conv.other_participant?.name || '?') }}
            </span>
            <span class="text-[11px] text-gray-400 shrink-0">{{ formatTime(conv.last_message_at) }}</span>
          </div>
          <div class="flex items-center justify-between gap-2 mt-0.5">
            <p class="text-xs truncate flex-1" :class="conv.unread_count > 0 ? 'text-indigo-600 font-medium' : 'text-gray-400'">
              <template v-if="isTypingInConv(conv.id)">
                <span class="text-indigo-500 italic">typing …</span>
              </template>
              <template v-else-if="conv.latest_message">{{ messagePreview(conv.latest_message) }}</template>
              <template v-else-if="conv.is_group">{{ conv.members_count }} members</template>
              <template v-else>No messages yet</template>
            </p>
            <span v-if="conv.unread_count > 0"
              class="bg-indigo-500 text-white text-[10px] font-bold rounded-full min-w-[18px] h-[18px] flex items-center justify-center px-1 shrink-0">
              {{ conv.unread_count > 99 ? '99+' : conv.unread_count }}
            </span>
          </div>
        </div>
      </li>
    </ul>
  </aside>
</template>

<script setup>
import { onMounted, computed, ref } from 'vue';
import { RouterLink } from 'vue-router';
import { useConversationsStore } from '@/stores/conversations.js';
import { useMessagesStore } from '@/stores/messages.js';
import UserAvatar  from '@/components/ui/UserAvatar.vue';
import GroupAvatar from '@/components/group/GroupAvatar.vue';

defineProps({
  activeConversationId: { type: Number, default: null },
});
defineEmits(['select']);

const conversationsStore = useConversationsStore();
const messagesStore      = useMessagesStore();
const conversations      = computed(() => conversationsStore.conversations);
const loading            = computed(() => conversationsStore.loading);

const searchQuery = ref('');

// Top-5 direct conversations for the recent contacts strip
const recentDirect = computed(() =>
  conversations.value
    .filter(c => !c.is_group && c.other_participant)
    .slice(0, 6)
);

const filteredConversations = computed(() => {
  const q = searchQuery.value.trim().toLowerCase();
  if (!q) return conversations.value;
  return conversations.value.filter((conv) => {
    if (conv.is_group) return conv.name?.toLowerCase().includes(q);
    const p = conv.other_participant;
    return p?.name?.toLowerCase().includes(q) || p?.username?.toLowerCase().includes(q);
  });
});

function isTypingInConv(convId) {
  return messagesStore.getTypingUsers(convId).length > 0;
}

onMounted(() => conversationsStore.fetchConversations());

// Sidebar preview text — falls back to an attachment label when a message has
// no body (pure image/file message).
function messagePreview(msg) {
  if (msg.type === 'post' || msg.shared_post_id) return '🔗 Shared a post';
  if (msg.body) return msg.body;
  const count = msg.attachments?.length || 0;
  if (count === 0) return '';
  if (msg.type === 'image') return count > 1 ? `📷 ${count} photos` : '📷 Photo';
  return count > 1 ? `📎 ${count} files` : '📎 Attachment';
}

function formatTime(dateStr) {
  if (!dateStr) return '';
  const d = new Date(dateStr), now = new Date(), diff = now - d;
  if (diff < 60000)    return 'now';
  if (diff < 3600000)  return `${Math.floor(diff / 60000)}m`;
  if (diff < 86400000) {
    return d.toLocaleTimeString(undefined, { hour: '2-digit', minute: '2-digit' });
  }
  return d.toLocaleDateString(undefined, { month: 'short', day: 'numeric' });
}
</script>

<style scoped>
.no-scrollbar::-webkit-scrollbar { display: none; }
.no-scrollbar { -ms-overflow-style: none; scrollbar-width: none; }
</style>
