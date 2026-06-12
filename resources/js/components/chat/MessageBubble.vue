<template>
  <!-- Own messages: pushed right, no avatar -->
  <div v-if="isOwn" class="flex justify-end mb-1 group">
    <div class="flex flex-col items-end max-w-xs lg:max-w-md xl:max-w-lg">
      <div class="relative px-3.5 py-2 rounded-2xl rounded-br-sm shadow-sm text-sm leading-relaxed"
        :class="message.is_deleted ? 'opacity-60 italic' : ''"
        :style="{ backgroundColor: bubble.own.bg, color: bubble.own.text }">
        {{ message.body }}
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
    <!-- sender avatar -->
    <div class="shrink-0 w-8">
      <UserAvatar v-if="showAvatar" :user="message.sender" size="sm" />
    </div>

    <div class="flex flex-col items-start max-w-xs lg:max-w-md xl:max-w-lg">
      <!-- sender name (groups only) -->
      <span v-if="isGroup && message.sender?.name" class="text-xs text-gray-500 font-medium mb-0.5 ml-1">
        {{ message.sender.name }}
      </span>

      <div class="relative px-3.5 py-2 rounded-2xl rounded-bl-sm shadow-sm text-sm leading-relaxed"
        :class="message.is_deleted ? 'opacity-60 italic' : ''"
        :style="{ backgroundColor: bubble.received.bg, color: bubble.received.text }">
        {{ message.body }}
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
import { useAuthStore } from '@/stores/auth.js';
import UserAvatar from '@/components/ui/UserAvatar.vue';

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
});

defineEmits(['delete']);

const authStore = useAuthStore();

const isRead = computed(() => {
  if (!props.message.read_by) return false;
  return props.message.read_by.some(id => id !== authStore.user?.id);
});

function formatTime(dateStr) {
  if (!dateStr) return '';
  return new Date(dateStr).toLocaleTimeString(undefined, { hour: '2-digit', minute: '2-digit' });
}
</script>
