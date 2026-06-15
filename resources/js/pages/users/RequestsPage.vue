<template>
  <div class="h-full overflow-y-auto bg-[#f0f2f5]">
    <div class="max-w-xl mx-auto px-4 py-6">
      <h1 class="text-xl font-bold text-gray-900 mb-4">Follow requests</h1>

      <!-- Loading -->
      <div v-if="store.loading && store.incoming.length === 0" class="flex justify-center py-12">
        <div class="w-7 h-7 border-2 border-indigo-500 border-t-transparent rounded-full animate-spin"></div>
      </div>

      <!-- Error -->
      <div v-else-if="store.error && store.incoming.length === 0" class="text-center py-12">
        <p class="text-sm text-red-500 mb-3">{{ store.error }}</p>
        <button @click="reload" class="text-sm text-indigo-600 font-medium hover:underline">Try again</button>
      </div>

      <!-- Empty -->
      <div v-else-if="store.incoming.length === 0" class="text-center py-16">
        <svg class="w-10 h-10 text-gray-300 mx-auto mb-3" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.5">
          <path stroke-linecap="round" stroke-linejoin="round" d="M18 18.72a9.094 9.094 0 003.741-.479 3 3 0 00-4.682-2.72m.94 3.198l.001.031c0 .225-.012.447-.037.666A11.944 11.944 0 0112 21c-2.17 0-4.207-.576-5.963-1.584A6.062 6.062 0 016 18.719m12 0a5.971 5.971 0 00-.941-3.197m0 0A5.995 5.995 0 0012 12.75a5.995 5.995 0 00-5.058 2.772m0 0a3 3 0 00-4.681 2.72 8.99 8.99 0 003.74.477m.94-3.197a5.971 5.971 0 00-.94 3.197M15 6.75a3 3 0 11-6 0 3 3 0 016 0z"/>
        </svg>
        <p class="text-gray-500 font-medium">No requests</p>
        <p class="text-sm text-gray-400 mt-1">When someone wants to connect, you'll see them here.</p>
      </div>

      <!-- List -->
      <div v-else class="space-y-2">
        <div v-for="req in store.incoming" :key="req.id"
          class="bg-white rounded-2xl shadow-sm border border-gray-100 px-4 py-3 flex items-center gap-3">
          <RouterLink :to="`/users/${req.sender.id}`" class="shrink-0">
            <UserAvatar :user="req.sender" size="md" />
          </RouterLink>
          <div class="min-w-0 flex-1">
            <RouterLink :to="`/users/${req.sender.id}`" class="text-sm font-semibold text-gray-900 hover:underline truncate block">
              {{ req.sender.name }}
            </RouterLink>
            <p class="text-xs text-gray-400">@{{ req.sender.username }} · {{ timeAgo(req.created_at) }}</p>
          </div>
          <div class="flex items-center gap-2 shrink-0">
            <button @click="accept(req)" :disabled="busy === req.id"
              class="px-3 py-1.5 rounded-full bg-indigo-500 hover:bg-indigo-600 text-white text-xs font-medium disabled:opacity-60">
              Accept
            </button>
            <button @click="reject(req)" :disabled="busy === req.id"
              class="px-3 py-1.5 rounded-full bg-gray-100 hover:bg-gray-200 text-gray-600 text-xs font-medium disabled:opacity-60">
              Reject
            </button>
          </div>
        </div>
      </div>
    </div>
  </div>
</template>

<script setup>
import { ref, onMounted } from 'vue';
import { RouterLink } from 'vue-router';
import { useRequestsStore } from '@/stores/requests.js';
import UserAvatar from '@/components/ui/UserAvatar.vue';

const store = useRequestsStore();
const busy  = ref(null);

onMounted(() => store.fetchIncoming().catch(() => {}));
function reload() { store.fetchIncoming().catch(() => {}); }

async function accept(req) {
  busy.value = req.id;
  try { await store.accept(req.id); } catch { /* surfaced via store.error on reload */ }
  finally { busy.value = null; }
}
async function reject(req) {
  busy.value = req.id;
  try { await store.reject(req.id); } catch { /* ignore */ }
  finally { busy.value = null; }
}

function timeAgo(iso) {
  if (!iso) return '';
  const diff = Date.now() - new Date(iso).getTime();
  if (diff < 60000) return 'just now';
  if (diff < 3600000) return `${Math.floor(diff / 60000)}m ago`;
  if (diff < 86400000) return `${Math.floor(diff / 3600000)}h ago`;
  return new Date(iso).toLocaleDateString(undefined, { month: 'short', day: 'numeric' });
}
</script>
