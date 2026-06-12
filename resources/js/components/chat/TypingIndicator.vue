<template>
  <div v-if="typingNames.length > 0" class="flex items-end gap-2 mb-1">
    <div class="shrink-0 w-8"></div>
    <div class="bg-gray-100 rounded-2xl rounded-bl-sm px-4 py-2.5 shadow-sm flex items-center gap-1.5">
      <span class="w-1.5 h-1.5 bg-indigo-400 rounded-full animate-bounce" style="animation-delay:0ms"></span>
      <span class="w-1.5 h-1.5 bg-indigo-400 rounded-full animate-bounce" style="animation-delay:150ms"></span>
      <span class="w-1.5 h-1.5 bg-indigo-400 rounded-full animate-bounce" style="animation-delay:300ms"></span>
    </div>
  </div>
</template>

<script setup>
import { computed } from 'vue';
import { useMessagesStore } from '@/stores/messages.js';

const props = defineProps({ conversationId: { type: Number, required: true } });
const messagesStore = useMessagesStore();
const typingNames   = computed(() => messagesStore.getTypingUsers(props.conversationId));
</script>
