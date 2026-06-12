<template>
  <div class="flex h-full overflow-hidden">
    <!-- Conversation Sidebar -->
    <ConversationSidebar
      :active-conversation-id="conversationId"
      @select="handleSelectConversation"
    />

    <!-- Chat Window or Empty State -->
    <div class="flex-1 flex flex-col overflow-hidden">
      <ChatWindow
        v-if="conversationId"
        :conversation-id="conversationId"
      />
      <div v-else class="flex-1 flex items-center justify-center bg-gray-50">
        <div class="text-center">
          <div class="text-6xl mb-4">💬</div>
          <h2 class="text-xl font-semibold text-gray-700 mb-2">Your Messages</h2>
          <p class="text-gray-400 text-sm">Select a conversation or start a new one</p>
        </div>
      </div>
    </div>
  </div>
</template>

<script setup>
import { useRouter } from 'vue-router';
import ConversationSidebar from '@/components/chat/ConversationSidebar.vue';
import ChatWindow          from '@/components/chat/ChatWindow.vue';

const props = defineProps({
  conversationId: { type: Number, default: null },
});

const router = useRouter();

function handleSelectConversation(id) {
  router.push(`/chat/${id}`);
}
</script>
