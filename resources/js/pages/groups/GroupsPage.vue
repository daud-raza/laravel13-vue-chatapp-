<template>
  <div class="h-full flex flex-col overflow-hidden">
    <!-- Header -->
    <div class="bg-white border-b border-gray-200 px-6 py-4">
      <div class="flex items-center justify-between mb-3">
        <h1 class="text-xl font-bold text-gray-900">Groups</h1>
        <BaseButton variant="primary" size="sm" @click="showCreate = true">New Group</BaseButton>
      </div>
      <div class="relative">
        <svg class="absolute left-3 top-1/2 -translate-y-1/2 w-4 h-4 text-gray-400" fill="none" viewBox="0 0 24 24" stroke="currentColor">
          <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z" />
        </svg>
        <input v-model="searchQuery" type="text" placeholder="Search groups..."
          class="w-full pl-10 pr-4 py-2 border border-gray-200 rounded-lg text-sm focus:outline-none focus:ring-2 focus:ring-blue-500" />
      </div>
    </div>

    <!-- Body -->
    <div ref="scrollEl" class="flex-1 overflow-y-auto p-6" @scroll.passive="onScroll">
      <!-- Loading skeletons -->
      <div v-if="store.loading && groups.length === 0" class="space-y-3">
        <div v-for="n in 5" :key="n" class="flex items-center gap-3 p-3 bg-white rounded-xl animate-pulse">
          <div class="w-12 h-12 rounded-full bg-gray-200"></div>
          <div class="flex-1 space-y-2">
            <div class="h-3 bg-gray-200 rounded w-1/3"></div>
            <div class="h-2 bg-gray-100 rounded w-1/2"></div>
          </div>
        </div>
      </div>

      <!-- Error -->
      <div v-else-if="error" class="text-center py-12">
        <p class="text-red-600 mb-3">{{ error }}</p>
        <BaseButton variant="outline" size="sm" @click="load">Try again</BaseButton>
      </div>

      <!-- Empty -->
      <div v-else-if="groups.length === 0" class="text-center py-16 text-gray-400">
        <div class="text-5xl mb-3">👥</div>
        <p class="text-lg">{{ searchQuery ? 'No groups match your search' : 'No groups yet' }}</p>
        <button v-if="!searchQuery" @click="showCreate = true" class="text-sm text-blue-600 hover:text-blue-700 mt-2">Create your first group</button>
      </div>

      <!-- List -->
      <ul v-else class="space-y-2">
        <li v-for="g in groups" :key="g.id"
          class="flex items-center gap-3 p-3 bg-white rounded-xl shadow-sm hover:shadow-md transition-shadow cursor-pointer"
          @click="openChat(g)">
          <GroupAvatar :group="g" size="lg" />
          <div class="flex-1 min-w-0">
            <div class="flex items-center justify-between">
              <p class="font-semibold text-gray-900 truncate">{{ g.name }}</p>
              <span class="text-xs text-gray-400 shrink-0">{{ formatTime(g.last_message_at) }}</span>
            </div>
            <p class="text-xs text-gray-500 truncate">
              <span v-if="g.latest_message">{{ g.latest_message.body }}</span>
              <span v-else>{{ g.members_count }} members</span>
            </p>
          </div>
          <button @click.stop="openInfo(g)" title="Group info"
            class="p-1.5 text-gray-400 hover:text-blue-600 rounded-md shrink-0">
            <svg class="w-5 h-5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.5"><path stroke-linecap="round" stroke-linejoin="round" d="M11.25 11.25l.041-.02a.75.75 0 011.063.852l-.708 2.836a.75.75 0 001.063.853l.041-.021M21 12a9 9 0 11-18 0 9 9 0 0118 0zm-9-3.75h.008v.008H12V8.25z" /></svg>
          </button>
        </li>
      </ul>

      <div v-if="groups.length && store.loading" class="flex justify-center py-6">
        <div class="animate-spin w-6 h-6 rounded-full border-4 border-blue-400 border-t-transparent"></div>
      </div>
    </div>

    <CreateGroupModal :open="showCreate" @close="showCreate = false" @created="onCreated" />
    <GroupInfoModal :open="showInfo" :group-id="infoId" @close="showInfo = false" @deleted="onDeleted" />
  </div>
</template>

<script setup>
import { ref, watch, onMounted } from 'vue';
import { useRouter } from 'vue-router';
import { useGroupsStore } from '@/stores/groups.js';
import BaseButton      from '@/components/ui/BaseButton.vue';
import GroupAvatar     from '@/components/group/GroupAvatar.vue';
import CreateGroupModal from '@/components/group/CreateGroupModal.vue';
import GroupInfoModal   from '@/components/group/GroupInfoModal.vue';
import { storeToRefs } from 'pinia';

const router = useRouter();
const store  = useGroupsStore();
const { groups } = storeToRefs(store);

const searchQuery = ref('');
const error       = ref('');
const showCreate  = ref(false);
const showInfo    = ref(false);
const infoId      = ref(null);
const scrollEl    = ref(null);
let timer = null;

async function load() {
  error.value = '';
  try {
    await store.fetchGroups({ search: searchQuery.value });
  } catch {
    error.value = 'Could not load groups. Please try again.';
  }
}

onMounted(load);

watch(searchQuery, () => {
  clearTimeout(timer);
  timer = setTimeout(load, 300);
});

function onScroll() {
  const el = scrollEl.value;
  if (!el || store.loading) return;
  if (el.scrollTop + el.clientHeight >= el.scrollHeight - 200) {
    store.loadMore(searchQuery.value);
  }
}

function openChat(g) {
  router.push(`/chat/${g.id}`);
}

function openInfo(g) {
  infoId.value = g.id;
  showInfo.value = true;
}

function onCreated(group) {
  showCreate.value = false;
  router.push(`/chat/${group.id}`);
}

function onDeleted() {
  showInfo.value = false;
}

function formatTime(dateStr) {
  if (!dateStr) return '';
  const d = new Date(dateStr), now = new Date(), diff = now - d;
  if (diff < 60000)    return 'now';
  if (diff < 3600000)  return `${Math.floor(diff / 60000)}m`;
  if (diff < 86400000) return `${Math.floor(diff / 3600000)}h`;
  return d.toLocaleDateString(undefined, { month: 'short', day: 'numeric' });
}
</script>
