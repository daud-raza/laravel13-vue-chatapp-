<template>
  <div>
    <!-- Selected chips -->
    <div v-if="selected.length" class="flex flex-wrap gap-2 mb-2">
      <span
        v-for="u in selected"
        :key="u.id"
        class="inline-flex items-center gap-1 pl-2 pr-1 py-1 bg-blue-50 text-blue-700 rounded-full text-xs font-medium"
      >
        {{ u.name }}
        <button type="button" @click="toggle(u)" class="w-4 h-4 rounded-full hover:bg-blue-200 flex items-center justify-center">×</button>
      </span>
    </div>

    <!-- Search -->
    <div class="relative">
      <svg class="absolute left-3 top-1/2 -translate-y-1/2 w-4 h-4 text-gray-400" fill="none" viewBox="0 0 24 24" stroke="currentColor">
        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z" />
      </svg>
      <input
        v-model="query"
        type="text"
        :placeholder="placeholder"
        class="w-full pl-10 pr-4 py-2 border border-gray-200 rounded-lg text-sm focus:outline-none focus:ring-2 focus:ring-blue-500"
      />
    </div>

    <!-- Results -->
    <div class="mt-2 max-h-56 overflow-y-auto border border-gray-100 rounded-lg divide-y divide-gray-50">
      <div v-if="searching" class="p-4 text-center">
        <div class="inline-block animate-spin w-5 h-5 rounded-full border-2 border-blue-500 border-t-transparent"></div>
      </div>
      <div v-else-if="results.length === 0" class="p-4 text-center text-sm text-gray-400">
        {{ query ? 'No users found' : 'Search for people to add' }}
      </div>
      <button
        v-for="u in results"
        :key="u.id"
        type="button"
        @click="toggle(u)"
        :disabled="excludeIds.includes(u.id)"
        class="w-full flex items-center gap-3 px-3 py-2 text-left hover:bg-gray-50 transition-colors disabled:opacity-40 disabled:cursor-not-allowed"
      >
        <UserAvatar :user="u" size="sm" />
        <div class="flex-1 min-w-0">
          <p class="text-sm font-medium text-gray-900 truncate">{{ u.name }}</p>
          <p class="text-xs text-gray-400 truncate">@{{ u.username }}</p>
        </div>
        <span v-if="isSelected(u)" class="text-blue-600 text-sm">✓</span>
        <span v-else-if="excludeIds.includes(u.id)" class="text-xs text-gray-400">Added</span>
      </button>
    </div>
  </div>
</template>

<script setup>
import { ref, watch } from 'vue';
import { usersApi } from '@/api/users.js';
import UserAvatar from '@/components/ui/UserAvatar.vue';

const props = defineProps({
  // Already-in-group ids to disable in the results.
  excludeIds:  { type: Array, default: () => [] },
  placeholder: { type: String, default: 'Search people...' },
});
const emit = defineEmits(['update:selected']);

const query     = ref('');
const results   = ref([]);
const selected  = ref([]);
const searching = ref(false);
let timer = null;

async function search() {
  searching.value = true;
  try {
    const { data } = await usersApi.list({ search: query.value, per_page: 20 });
    results.value = data.data;
  } finally {
    searching.value = false;
  }
}

watch(query, () => {
  clearTimeout(timer);
  timer = setTimeout(search, 300);
});

function isSelected(u) {
  return selected.value.some(s => s.id === u.id);
}

function toggle(u) {
  if (props.excludeIds.includes(u.id)) return;
  if (isSelected(u)) {
    selected.value = selected.value.filter(s => s.id !== u.id);
  } else {
    selected.value.push(u);
  }
  emit('update:selected', selected.value.map(s => s.id));
}

function reset() {
  selected.value = [];
  query.value = '';
  emit('update:selected', []);
}

defineExpose({ reset });

// Initial load
search();
</script>
