<template>
  <div class="bg-white rounded-2xl shadow-sm border border-gray-100 p-3 mb-4">
    <div class="flex gap-4 overflow-x-auto no-scrollbar">

      <!-- Add status tile -->
      <button @click="showCreator = true" class="flex flex-col items-center gap-1 shrink-0 w-16">
        <div class="relative">
          <UserAvatar :user="authStore.user" size="lg" />
          <span class="absolute -bottom-0.5 -right-0.5 w-5 h-5 bg-indigo-500 rounded-full ring-2 ring-white flex items-center justify-center">
            <svg class="w-3 h-3 text-white" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.5">
              <path stroke-linecap="round" stroke-linejoin="round" d="M12 4.5v15m7.5-7.5h-15"/>
            </svg>
          </span>
        </div>
        <span class="text-[11px] text-gray-500 truncate w-full text-center">Your status</span>
      </button>

      <!-- Loading -->
      <div v-if="store.loading && store.groups.length === 0" class="flex items-center px-2">
        <div class="w-5 h-5 border-2 border-indigo-400 border-t-transparent rounded-full animate-spin"></div>
      </div>

      <!-- Status rings -->
      <button v-for="(group, i) in store.groups" :key="group.user.id"
        @click="openViewer(i)"
        class="flex flex-col items-center gap-1 shrink-0 w-16">
        <div class="rounded-full p-[2px]"
          :class="group.has_unseen ? 'bg-gradient-to-tr from-indigo-500 to-pink-500' : 'bg-gray-200'">
          <div class="bg-white rounded-full p-[2px]">
            <UserAvatar :user="group.user" size="lg" />
          </div>
        </div>
        <span class="text-[11px] text-gray-600 truncate w-full text-center">
          {{ group.is_own ? 'You' : group.user.name?.split(' ')[0] }}
        </span>
      </button>
    </div>

    <!-- Creator -->
    <StatusCreator :open="showCreator" @close="showCreator = false" />

    <!-- Viewer -->
    <StatusViewer :open="showViewer" :groups="store.groups" :start-group="viewerStart" @close="showViewer = false" />
  </div>
</template>

<script setup>
import { ref, onMounted } from 'vue';
import { useAuthStore } from '@/stores/auth.js';
import { useStatusesStore } from '@/stores/statuses.js';
import UserAvatar from '@/components/ui/UserAvatar.vue';
import StatusCreator from '@/components/status/StatusCreator.vue';
import StatusViewer from '@/components/status/StatusViewer.vue';

const authStore = useAuthStore();
const store     = useStatusesStore();

const showCreator = ref(false);
const showViewer  = ref(false);
const viewerStart = ref(0);

onMounted(() => { store.fetchFeed().catch(() => {}); });

function openViewer(index) {
  if (!store.groups[index]?.statuses.length) return;
  viewerStart.value = index;
  showViewer.value = true;
}
</script>

<style scoped>
.no-scrollbar::-webkit-scrollbar { display: none; }
.no-scrollbar { -ms-overflow-style: none; scrollbar-width: none; }
</style>
