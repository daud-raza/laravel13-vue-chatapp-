<template>
  <Teleport to="body">
    <div v-if="open" class="fixed inset-0 z-[70] bg-black flex items-center justify-center select-none"
      @mousedown="pause" @mouseup="resume" @mouseleave="resume"
      @touchstart.passive="pause" @touchend.passive="resume">

      <div v-if="current" class="relative w-full h-full max-w-md mx-auto flex flex-col">

        <!-- Progress bars (one per status of current user) -->
        <div class="absolute top-2 left-2 right-2 z-20 flex gap-1">
          <div v-for="(s, i) in currentGroup.statuses" :key="s.id" class="flex-1 h-0.5 bg-white/30 rounded-full overflow-hidden">
            <div class="h-full bg-white transition-none"
              :style="{ width: i < statusIndex ? '100%' : i === statusIndex ? progress + '%' : '0%' }"></div>
          </div>
        </div>

        <!-- Header -->
        <div class="absolute top-5 left-3 right-3 z-20 flex items-center gap-2.5 text-white">
          <UserAvatar :user="currentGroup.user" size="sm" />
          <div class="min-w-0 flex-1">
            <p class="text-sm font-semibold leading-tight truncate">{{ currentGroup.user.name }}</p>
            <p class="text-[11px] text-white/70">{{ timeAgo(current.created_at) }} · {{ timeRemaining(current.expires_in) }} left</p>
          </div>
          <!-- Delete (own status) -->
          <button v-if="current.is_own" @click.stop="onDelete" class="p-1.5 text-white/80 hover:text-white" title="Delete">
            <svg class="w-5 h-5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.5">
              <path stroke-linecap="round" stroke-linejoin="round" d="M14.74 9l-.346 9m-4.788 0L9.26 9m9.968-3.21c.342.052.682.107 1.022.166m-1.022-.165L18.16 19.673a2.25 2.25 0 01-2.244 2.077H8.084a2.25 2.25 0 01-2.244-2.077L4.772 5.79m14.456 0a48.108 48.108 0 00-3.478-.397m-12 .562c.34-.059.68-.114 1.022-.165m0 0a48.11 48.11 0 013.478-.397m7.5 0v-.916c0-1.18-.91-2.164-2.09-2.201a51.964 51.964 0 00-3.32 0c-1.18.037-2.09 1.022-2.09 2.201v.916m7.5 0a48.667 48.667 0 00-7.5 0"/>
            </svg>
          </button>
          <button @click.stop="$emit('close')" class="p-1.5 text-white/80 hover:text-white" title="Close">
            <svg class="w-5 h-5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
              <path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12"/>
            </svg>
          </button>
        </div>

        <!-- Status content -->
        <div class="flex-1 flex items-center justify-center"
          :style="current.type === 'text' ? { background: current.background || '#6366f1' } : {}">
          <img v-if="current.type === 'image'" :src="current.media_url" alt="" class="max-w-full max-h-full object-contain" />
          <div v-else class="px-8 text-center">
            <p class="text-white text-2xl font-semibold leading-snug whitespace-pre-wrap break-words">{{ current.content }}</p>
          </div>
        </div>

        <!-- Tap zones: left = prev, right = next -->
        <button class="absolute inset-y-0 left-0 w-1/3 z-10" @click.stop="prev" aria-label="Previous"></button>
        <button class="absolute inset-y-0 right-0 w-1/3 z-10" @click.stop="next" aria-label="Next"></button>

        <!-- Owner analytics footer (own status only): views + avatar strip -->
        <button v-if="current.is_own" @click.stop="openViewers"
          class="absolute bottom-0 inset-x-0 z-20 flex items-center gap-2 px-4 py-3 bg-gradient-to-t from-black/70 to-transparent text-white">
          <svg class="w-5 h-5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.5">
            <path stroke-linecap="round" stroke-linejoin="round" d="M2.036 12.322a1.012 1.012 0 010-.639C3.423 7.51 7.36 4.5 12 4.5c4.638 0 8.573 3.007 9.963 7.178.07.207.07.431 0 .639C20.577 16.49 16.64 19.5 12 19.5c-4.638 0-8.573-3.007-9.963-7.178z"/>
            <path stroke-linecap="round" stroke-linejoin="round" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z"/>
          </svg>
          <span class="text-sm font-medium">{{ current.views_count || 0 }} {{ (current.views_count || 0) === 1 ? 'view' : 'views' }}</span>
          <!-- avatar strip -->
          <div v-if="previewViewers.length" class="flex -space-x-2 ml-1">
            <UserAvatar v-for="pv in previewViewers" :key="pv.id" :user="pv.viewer" size="xs"
              class="ring-2 ring-black/40 rounded-full" />
          </div>
          <svg class="w-4 h-4 ml-auto opacity-70" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
            <path stroke-linecap="round" stroke-linejoin="round" d="M8.25 4.5l7.5 7.5-7.5 7.5"/>
          </svg>
        </button>
      </div>

      <!-- Owner viewer-list modal -->
      <StatusViewersModal :open="viewersOpen" :status-id="current?.id ?? null" @close="closeViewers" />
    </div>
  </Teleport>
</template>

<script setup>
import { ref, computed, watch, onUnmounted } from 'vue';
import UserAvatar from '@/components/ui/UserAvatar.vue';
import StatusViewersModal from '@/components/status/StatusViewersModal.vue';
import { useStatusesStore } from '@/stores/statuses.js';
import { statusesApi } from '@/api/statuses.js';

const props = defineProps({
  open:        { type: Boolean, required: true },
  groups:      { type: Array,   default: () => [] },  // ordered groups to view
  startGroup:  { type: Number,  default: 0 },          // index into groups
});
const emit = defineEmits(['close']);

const statusesStore = useStatusesStore();

const groupIndex  = ref(0);
const statusIndex = ref(0);
const progress    = ref(0);
const DURATION    = 5000;   // ms per status

const viewersOpen    = ref(false);
const previewViewers = ref([]);   // small avatar strip (own status)

let timer = null;
let startTime = 0;
let elapsed = 0;
let paused = false;

const currentGroup = computed(() => props.groups[groupIndex.value] || null);
const current = computed(() => currentGroup.value?.statuses[statusIndex.value] || null);

function clearTimer() {
  if (timer) { cancelAnimationFrame(timer); timer = null; }
}

function tick() {
  if (paused) return;
  const now = performance.now();
  const total = elapsed + (now - startTime);
  progress.value = Math.min(100, (total / DURATION) * 100);
  if (total >= DURATION) {
    next();
  } else {
    timer = requestAnimationFrame(tick);
  }
}

function startStatus() {
  clearTimer();
  progress.value = 0;
  elapsed = 0;
  startTime = performance.now();
  paused = false;
  // Mark the current status viewed (skips own + already-seen on the server).
  const c = current.value;
  if (c && !c.is_own) {
    c.seen = true;   // local update so the ring/unseen state reflects immediately
    statusesStore.markViewed(c.id, currentGroup.value.user.id);
  } else if (c && c.is_own) {
    loadPreviewViewers(c.id);   // owner: fetch small avatar strip
  } else {
    previewViewers.value = [];
  }
  timer = requestAnimationFrame(tick);
}

function pause() {
  if (paused) return;
  paused = true;
  elapsed += performance.now() - startTime;
  clearTimer();
}

function resume() {
  if (!paused || viewersOpen.value) return;   // stay paused while modal is open
  paused = false;
  startTime = performance.now();
  timer = requestAnimationFrame(tick);
}

// ── Owner analytics ────────────────────────────────────────────────────────
async function loadPreviewViewers(statusId) {
  previewViewers.value = [];
  try {
    const { data } = await statusesApi.viewers(statusId, { per_page: 3 });
    previewViewers.value = data.data;
  } catch { /* 403/none — leave empty */ }
}

function openViewers() {
  pause();
  viewersOpen.value = true;
}

function closeViewers() {
  viewersOpen.value = false;
  resume();
}

function next() {
  const grp = currentGroup.value;
  if (!grp) return;
  if (statusIndex.value < grp.statuses.length - 1) {
    statusIndex.value++;
    startStatus();
  } else if (groupIndex.value < props.groups.length - 1) {
    groupIndex.value++;
    statusIndex.value = 0;
    startStatus();
  } else {
    emit('close');
  }
}

function prev() {
  if (statusIndex.value > 0) {
    statusIndex.value--;
    startStatus();
  } else if (groupIndex.value > 0) {
    groupIndex.value--;
    statusIndex.value = (props.groups[groupIndex.value].statuses.length || 1) - 1;
    startStatus();
  } else {
    startStatus(); // restart first
  }
}

async function onDelete() {
  const c = current.value;
  if (!c) return;
  clearTimer();
  await statusesStore.deleteStatus(c.id, currentGroup.value.user.id).catch(() => {});
  // Group may have shrunk/disappeared — recompute safely.
  if (!props.groups[groupIndex.value]) { emit('close'); return; }
  if (statusIndex.value >= props.groups[groupIndex.value].statuses.length) {
    statusIndex.value = Math.max(0, props.groups[groupIndex.value].statuses.length - 1);
  }
  if (props.groups[groupIndex.value].statuses.length === 0) { emit('close'); return; }
  startStatus();
}

// Open / start.
watch(() => props.open, (isOpen) => {
  if (isOpen) {
    groupIndex.value = Math.min(props.startGroup, Math.max(0, props.groups.length - 1));
    statusIndex.value = 0;
    if (current.value) startStatus();
    else emit('close');
  } else {
    clearTimer();
  }
});

// If the current status expires mid-view, skip it.
watch(current, (c) => {
  if (c && c.expires_in <= 0) next();
});

onUnmounted(clearTimer);

function timeAgo(iso) {
  if (!iso) return '';
  const diff = Date.now() - new Date(iso).getTime();
  if (diff < 60000) return 'just now';
  if (diff < 3600000) return `${Math.floor(diff / 60000)}m ago`;
  return `${Math.floor(diff / 3600000)}h ago`;
}
function timeRemaining(seconds) {
  if (seconds <= 0) return 'expired';
  const h = Math.floor(seconds / 3600);
  if (h >= 1) return `${h}h`;
  return `${Math.max(1, Math.floor(seconds / 60))}m`;
}
</script>
