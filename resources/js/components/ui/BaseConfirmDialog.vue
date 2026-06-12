<template>
  <Teleport to="body">
    <Transition name="fade">
      <div
        v-if="open"
        class="fixed inset-0 z-50 flex items-center justify-center p-4 bg-black/40"
        @click.self="onCancel"
      >
        <div
          role="dialog"
          aria-modal="true"
          class="w-full max-w-sm bg-white rounded-2xl shadow-xl p-6"
          @keydown.esc="onCancel"
        >
          <h2 class="text-lg font-semibold text-gray-900">{{ title }}</h2>
          <p class="mt-2 text-sm text-gray-500">{{ message }}</p>

          <div class="mt-6 flex justify-end gap-3">
            <BaseButton variant="outline" size="sm" :disabled="loading" @click="onCancel">
              {{ cancelText }}
            </BaseButton>
            <BaseButton :variant="confirmVariant" size="sm" :loading="loading" @click="onConfirm">
              {{ confirmText }}
            </BaseButton>
          </div>
        </div>
      </div>
    </Transition>
  </Teleport>
</template>

<script setup>
defineProps({
  open:           { type: Boolean, default: false },
  title:          { type: String,  default: 'Are you sure?' },
  message:        { type: String,  default: '' },
  confirmText:    { type: String,  default: 'Confirm' },
  cancelText:     { type: String,  default: 'Cancel' },
  confirmVariant: { type: String,  default: 'danger' },
  loading:        { type: Boolean, default: false },
});

const emit = defineEmits(['confirm', 'cancel']);

function onConfirm() { emit('confirm'); }
function onCancel()  { emit('cancel'); }
</script>

<script>
import BaseButton from '@/components/ui/BaseButton.vue';
export default { components: { BaseButton } };
</script>

<style scoped>
.fade-enter-active,
.fade-leave-active { transition: opacity 0.15s ease; }
.fade-enter-from,
.fade-leave-to { opacity: 0; }
</style>
