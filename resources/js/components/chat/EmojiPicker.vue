<template>
  <Teleport to="body">
    <Transition
      enter-active-class="transition duration-150 ease-out"
      enter-from-class="opacity-0 scale-95 translate-y-2"
      enter-to-class="opacity-100 scale-100 translate-y-0"
      leave-active-class="transition duration-100 ease-in"
      leave-from-class="opacity-100 scale-100 translate-y-0"
      leave-to-class="opacity-0 scale-95 translate-y-2"
    >
      <div v-if="open"
        ref="pickerWrap"
        class="fixed z-50"
        :style="positionStyle">
        <emoji-picker class="light" />
      </div>
    </Transition>
  </Teleport>
</template>

<script setup>
import { ref, computed, watch, nextTick, onUnmounted } from 'vue';
import { Picker } from 'emoji-picker-element';

if (!customElements.get('emoji-picker')) {
  customElements.define('emoji-picker', Picker);
}

const props = defineProps({
  open:     { type: Boolean, required: true },
  anchorEl: { type: Object,  default: null },
});

const emit = defineEmits(['select', 'close']);

const pickerWrap = ref(null);
const position   = ref({ bottom: 0, left: 0 });

const positionStyle = computed(() => ({
  bottom: `${position.value.bottom}px`,
  left:   `${position.value.left}px`,
  transformOrigin: 'bottom left',
}));

function computePosition() {
  const anchor = props.anchorEl;
  if (!anchor) return;
  const rect  = anchor.getBoundingClientRect();
  const viewW = window.innerWidth;
  const pickerW = 350;
  let left   = rect.left;
  let bottom = window.innerHeight - rect.top + 8;
  if (left + pickerW > viewW - 8) left = viewW - pickerW - 8;
  if (left < 8) left = 8;
  position.value = { bottom, left };
}

// ── Native event listeners ───────────────────────────────────────────────────
let emojiHandler   = null;
let outsideHandler = null;

function getPickerEl() {
  return pickerWrap.value?.querySelector('emoji-picker') ?? null;
}

function detach() {
  const el = getPickerEl();
  if (el && emojiHandler)       el.removeEventListener('emoji-click', emojiHandler);
  if (outsideHandler)           document.removeEventListener('click', outsideHandler, true);
  emojiHandler   = null;
  outsideHandler = null;
}

watch(() => props.open, async (val) => {
  detach();
  if (!val) return;

  await nextTick();
  computePosition();

  const el = getPickerEl();
  if (el) {
    emojiHandler = (e) => {
      const unicode = e.detail?.unicode ?? e.detail?.emoji?.unicode;
      if (unicode) {
        emit('select', unicode);
        saveRecent(unicode);
      }
    };
    el.addEventListener('emoji-click', emojiHandler);
  }

  // Close when clicking outside both the picker and the anchor button
  // Use capture so we see the event before stopPropagation anywhere
  outsideHandler = (e) => {
    const wrap   = pickerWrap.value;
    const anchor = props.anchorEl;
    if (wrap   && wrap.contains(e.target))   return;
    if (anchor && anchor.contains(e.target)) return;
    emit('close');
  };
  // Delay one tick so the current open-click doesn't immediately close it
  setTimeout(() => {
    document.addEventListener('click', outsideHandler, true);
  }, 0);
});

onUnmounted(detach);

// ── Recent emojis ────────────────────────────────────────────────────────────
const RECENT_KEY = 'chat_recent_emojis';
const MAX_RECENT = 24;

function saveRecent(emoji) {
  try {
    const recent = JSON.parse(localStorage.getItem(RECENT_KEY) || '[]');
    const filtered = recent.filter(e => e !== emoji);
    filtered.unshift(emoji);
    localStorage.setItem(RECENT_KEY, JSON.stringify(filtered.slice(0, MAX_RECENT)));
  } catch {}
}
</script>

<style>
/* Style the emoji-picker-element to match the app's indigo theme */
emoji-picker {
  --background: #ffffff;
  --border-color: #e5e7eb;
  --border-size: 1px;
  --border-radius: 12px;
  --category-emoji-size: 1.1rem;
  --emoji-size: 1.5rem;
  --emoji-padding: 0.35rem;
  --indicator-color: #6366f1;
  --input-border-color: #e5e7eb;
  --input-border-radius: 8px;
  --input-font-color: #374151;
  --input-placeholder-color: #9ca3af;
  --outline-color: #6366f1;
  --category-font-color: #6b7280;
  --button-active-background: #eef2ff;
  --button-hover-background: #f5f3ff;
  --skintone-border-radius: 50%;
  width: 350px;
  height: 420px;
  border-radius: 12px;
  box-shadow: 0 20px 60px rgba(0, 0, 0, 0.15), 0 4px 16px rgba(0, 0, 0, 0.08);
  border: 1px solid #e5e7eb;
  overflow: hidden;
}
</style>
