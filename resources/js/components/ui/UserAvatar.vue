<template>
  <div class="relative inline-flex shrink-0">
    <img
      v-if="user?.avatar_url"
      :src="user.avatar_url"
      :alt="user?.name"
      :class="sizeClass"
      class="rounded-full object-cover"
    />
    <div
      v-else
      :class="[sizeClass, bgColor]"
      class="rounded-full flex items-center justify-center font-semibold text-white uppercase select-none"
    >
      {{ initials }}
    </div>

    <!-- Online indicator -->
    <span
      v-if="showStatus"
      :class="user?.is_online ? 'bg-green-400' : 'bg-gray-300'"
      class="absolute bottom-0 right-0 block rounded-full ring-2 ring-white"
      :style="dotStyle"
    />
  </div>
</template>

<script setup>
import { computed } from 'vue';

const props = defineProps({
  user:       { type: Object, default: null },
  size:       { type: String, default: 'md' },   // xs, sm, md, lg, xl
  showStatus: { type: Boolean, default: false },
});

const sizeMap = {
  xs: 'w-6 h-6 text-[10px]',
  sm: 'w-8 h-8 text-xs',
  md: 'w-10 h-10 text-sm',
  lg: 'w-12 h-12 text-base',
  xl: 'w-16 h-16 text-lg',
};

const dotSizeMap = {
  xs: { width: '7px', height: '7px' },
  sm: { width: '8px', height: '8px' },
  md: { width: '10px', height: '10px' },
  lg: { width: '12px', height: '12px' },
  xl: { width: '14px', height: '14px' },
};

const colors = [
  'bg-blue-500', 'bg-purple-500', 'bg-green-500',
  'bg-yellow-500', 'bg-red-500', 'bg-indigo-500', 'bg-pink-500',
];

const sizeClass = computed(() => sizeMap[props.size] || sizeMap.md);
const dotStyle  = computed(() => dotSizeMap[props.size] || dotSizeMap.md);

const bgColor = computed(() => {
  if (!props.user?.name) return 'bg-gray-400';
  const idx = props.user.name.charCodeAt(0) % colors.length;
  return colors[idx];
});

const initials = computed(() => {
  if (!props.user?.name) return '?';
  return props.user.name
    .split(' ')
    .map(w => w[0])
    .slice(0, 2)
    .join('');
});
</script>
