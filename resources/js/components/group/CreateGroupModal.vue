<template>
  <Teleport to="body">
    <Transition name="fade">
      <div v-if="open" class="fixed inset-0 z-50 flex items-center justify-center p-4 bg-black/40" @click.self="close">
        <div class="w-full max-w-lg bg-white rounded-2xl shadow-xl flex flex-col max-h-[90vh]">
          <div class="flex items-center justify-between px-6 py-4 border-b border-gray-200">
            <h2 class="text-lg font-semibold text-gray-900">New Group</h2>
            <button class="p-1.5 text-gray-400 hover:text-gray-600 rounded-md" @click="close">✕</button>
          </div>

          <div class="flex-1 overflow-y-auto p-6 space-y-4">
            <!-- Photo -->
            <div class="flex items-center gap-4">
              <div class="relative">
                <div class="w-20 h-20 rounded-full bg-indigo-100 overflow-hidden flex items-center justify-center">
                  <img v-if="photoPreview" :src="photoPreview" class="w-full h-full object-cover" />
                  <svg v-else class="w-9 h-9 text-indigo-400" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.5"><path stroke-linecap="round" stroke-linejoin="round" d="M15 6.75a3 3 0 11-6 0 3 3 0 016 0zM4.5 19.5a7.5 7.5 0 0115 0" /></svg>
                </div>
              </div>
              <div>
                <button type="button" @click="photoInput?.click()" class="text-sm font-medium text-blue-600 hover:text-blue-700">
                  {{ photoPreview ? 'Change photo' : 'Add photo' }}
                </button>
                <input ref="photoInput" type="file" accept="image/jpeg,image/png,image/webp" class="hidden" @change="onPhoto" />
                <p class="text-xs text-gray-400 mt-0.5">Optional · max 5 MB</p>
              </div>
            </div>

            <BaseInput v-model="form.name" label="Group name" placeholder="e.g. Weekend Trip" :error="errors.name" />

            <div>
              <label class="block text-sm font-medium text-gray-700 mb-1">Description (optional)</label>
              <textarea v-model="form.description" rows="2" placeholder="What's this group about?"
                class="w-full px-3 py-2 border border-gray-300 rounded-lg text-sm focus:outline-none focus:ring-2 focus:ring-blue-500" />
            </div>

            <div>
              <label class="block text-sm font-medium text-gray-700 mb-1">Add members</label>
              <UserMultiSelect ref="memberSelect" @update:selected="memberIds = $event" />
            </div>

            <p v-if="generalError" class="text-sm text-red-600">{{ generalError }}</p>
          </div>

          <div class="flex justify-end gap-3 px-6 py-4 border-t border-gray-200">
            <BaseButton variant="outline" size="sm" :disabled="saving" @click="close">Cancel</BaseButton>
            <BaseButton variant="primary" size="sm" :loading="saving" @click="submit">Create Group</BaseButton>
          </div>
        </div>
      </div>
    </Transition>
  </Teleport>
</template>

<script setup>
import { ref, reactive, watch } from 'vue';
import { useGroupsStore } from '@/stores/groups.js';
import BaseInput  from '@/components/ui/BaseInput.vue';
import BaseButton from '@/components/ui/BaseButton.vue';
import UserMultiSelect from '@/components/group/UserMultiSelect.vue';

const props = defineProps({ open: { type: Boolean, default: false } });
const emit  = defineEmits(['close', 'created']);

const groupsStore = useGroupsStore();

const form         = reactive({ name: '', description: '' });
const errors       = reactive({ name: '' });
const generalError = ref('');
const memberIds    = ref([]);
const photoFile    = ref(null);
const photoPreview = ref('');
const saving       = ref(false);
const photoInput   = ref(null);
const memberSelect = ref(null);

function onPhoto(e) {
  const file = e.target.files?.[0];
  e.target.value = '';
  if (!file) return;
  if (file.size > 5 * 1024 * 1024) { generalError.value = 'Photo must be 5MB or smaller.'; return; }
  photoFile.value = file;
  photoPreview.value = URL.createObjectURL(file);
  generalError.value = '';
}

async function submit() {
  errors.name = '';
  generalError.value = '';
  if (!form.name.trim()) { errors.name = 'Group name is required.'; return; }

  saving.value = true;
  try {
    const fd = new FormData();
    fd.append('name', form.name.trim());
    if (form.description.trim()) fd.append('description', form.description.trim());
    if (photoFile.value) fd.append('photo', photoFile.value);
    memberIds.value.forEach(id => fd.append('member_ids[]', id));

    const group = await groupsStore.createGroup(fd);
    emit('created', group);
    close();
  } catch (err) {
    if (err.response?.status === 422) {
      errors.name = err.response.data.errors?.name?.[0] || '';
      generalError.value = errors.name ? '' : (err.response.data.message || 'Validation failed.');
    } else {
      generalError.value = 'Could not create group. Please try again.';
    }
  } finally {
    saving.value = false;
  }
}

function close() {
  if (saving.value) return;
  emit('close');
}

// Reset state whenever the modal is opened.
watch(() => props.open, (isOpen) => {
  if (isOpen) {
    form.name = '';
    form.description = '';
    errors.name = '';
    generalError.value = '';
    memberIds.value = [];
    photoFile.value = null;
    photoPreview.value = '';
    memberSelect.value?.reset?.();
  }
});
</script>

<style scoped>
.fade-enter-active, .fade-leave-active { transition: opacity 0.15s ease; }
.fade-enter-from, .fade-leave-to { opacity: 0; }
</style>
