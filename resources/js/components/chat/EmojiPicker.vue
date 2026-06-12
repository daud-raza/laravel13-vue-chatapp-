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
      <div v-if="open" ref="wrapRef" class="fixed z-50" :style="posStyle">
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
  anchorEl: { type: Object,  default: null }, // raw HTMLElement of the toggle button
});
const emit = defineEmits(['select', 'close']);

const wrapRef  = ref(null);
const position = ref({ bottom: 0, left: 0 });

const posStyle = computed(() => ({
  bottom: `${position.value.bottom}px`,
  left:   `${position.value.left}px`,
  transformOrigin: 'bottom left',
}));

function reposition() {
  const anchor = props.anchorEl;
  if (!anchor || typeof anchor.getBoundingClientRect !== 'function') return;
  const rect    = anchor.getBoundingClientRect();
  const pickerW = 350;
  let left      = rect.left;
  let bottom    = window.innerHeight - rect.top + 8;
  if (left + pickerW > window.innerWidth - 8) left = window.innerWidth - pickerW - 8;
  if (left < 8) left = 8;
  position.value = { bottom, left };
}

// The emoji-click event is dispatched with composed:true + bubbles:true, so it
// propagates all the way up to `document`. Listening there sidesteps every
// timing problem with locating the <emoji-picker> element inside a <Transition>
// (querySelector returned null because the element isn't in the DOM yet on the
// tick we checked). Only one picker is open at a time, so a document listener is
// unambiguous. We verify the event came from our picker via composedPath().
function handleEmojiClick(event) {
  // Only one picker is open at a time, and this listener is only registered while
  // open, so any emoji-click reaching the document is ours.
  const unicode = event.detail?.unicode ?? event.detail?.emoji?.unicode;
  if (!unicode) return;
  emit('select', unicode);
  saveRecent(unicode);
}

// ── Outside-click to close ──────────────────────────────────────────────────
// Use composedPath() so clicks that originate INSIDE the picker's shadow DOM are
// correctly recognized as "inside" — a plain contains(e.target) check misses them
// because composed events are retargeted to the host element. Critically, the
// library fires `emoji-click` ASYNCHRONOUSLY (it awaits before dispatch), so if we
// close on the synchronous click first, the picker unmounts and the listener dies
// before the emoji-click ever arrives.
function onOutsideClick(e) {
  const path   = typeof e.composedPath === 'function' ? e.composedPath() : [];
  const anchor = props.anchorEl;
  const wrap   = wrapRef.value;
  if (wrap && (path.includes(wrap) || wrap.contains(e.target))) return; // inside picker
  if (anchor && (path.includes(anchor) || anchor.contains(e.target))) return; // toggle btn
  emit('close');
}

watch(() => props.open, async (val) => {
  if (val) {
    await nextTick();
    reposition();
    document.addEventListener('emoji-click', handleEmojiClick);
    // Delay so the click that opened the picker doesn't immediately close it.
    setTimeout(() => document.addEventListener('click', onOutsideClick, true), 0);
  } else {
    document.removeEventListener('emoji-click', handleEmojiClick);
    document.removeEventListener('click', onOutsideClick, true);
  }
});

onUnmounted(() => {
  document.removeEventListener('emoji-click', handleEmojiClick);
  document.removeEventListener('click', onOutsideClick, true);
});

// ── Recently used ───────────────────────────────────────────────────────────
function saveRecent(unicode) {
  try {
    const list = JSON.parse(localStorage.getItem('chat_recent_emojis') || '[]');
    const deduped = list.filter(u => u !== unicode);
    deduped.unshift(unicode);
    localStorage.setItem('chat_recent_emojis', JSON.stringify(deduped.slice(0, 24)));
  } catch { /* ignore quota / parse errors */ }
}
</script>

<style>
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
  box-shadow: 0 20px 60px rgba(0,0,0,.15), 0 4px 16px rgba(0,0,0,.08);
  border: 1px solid #e5e7eb;
  overflow: hidden;
}
</style>
