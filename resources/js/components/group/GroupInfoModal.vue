<template>
  <Teleport to="body">
    <Transition name="fade">
      <div v-if="open" class="fixed inset-0 z-50 flex items-center justify-center p-4 bg-black/40" @click.self="close">
        <div class="w-full max-w-lg bg-white rounded-2xl shadow-xl flex flex-col max-h-[90vh]">
          <!-- Header -->
          <div class="flex items-center justify-between px-6 py-4 border-b border-gray-200">
            <h2 class="text-lg font-semibold text-gray-900">Group Info</h2>
            <button class="p-1.5 text-gray-400 hover:text-gray-600 rounded-md" @click="close">✕</button>
          </div>

          <div class="flex-1 overflow-y-auto">
            <div v-if="loading" class="p-12 flex justify-center">
              <div class="animate-spin w-8 h-8 rounded-full border-4 border-blue-500 border-t-transparent"></div>
            </div>

            <template v-else-if="group">
              <!-- Photo + name + meta -->
              <div class="p-6 flex flex-col items-center text-center border-b border-gray-100">
                <div class="relative">
                  <GroupAvatar :group="group" size="xl" />
                  <button v-if="group.is_admin" @click="photoInput?.click()" title="Change photo"
                    class="absolute -bottom-1 -right-1 w-7 h-7 bg-blue-600 text-white rounded-full flex items-center justify-center shadow hover:bg-blue-700">
                    <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M15.232 5.232l3.536 3.536m-2.036-5.036a2.5 2.5 0 113.536 3.536L6.5 21.036H3v-3.572L16.732 3.732z" /></svg>
                  </button>
                  <input ref="photoInput" type="file" accept="image/jpeg,image/png,image/webp" class="hidden" @change="onPhoto" />
                </div>

                <div v-if="!editing" class="mt-3">
                  <h3 class="text-xl font-bold text-gray-900">{{ group.name }}</h3>
                  <p class="text-sm text-gray-500 mt-1">{{ group.members_count }} members</p>
                  <p v-if="group.description" class="text-sm text-gray-600 mt-2 max-w-sm">{{ group.description }}</p>
                  <p v-if="group.admin" class="text-xs text-gray-400 mt-2">Created by {{ group.admin.name }}</p>
                  <div v-if="group.is_admin" class="flex items-center justify-center gap-3 mt-3">
                    <button @click="startEdit" class="text-sm font-medium text-blue-600 hover:text-blue-700">Edit</button>
                    <button v-if="group.avatar_url" @click="removePhoto" class="text-sm font-medium text-gray-500 hover:text-gray-700">Remove photo</button>
                  </div>
                </div>

                <!-- Edit form -->
                <div v-else class="mt-3 w-full max-w-sm space-y-3">
                  <BaseInput v-model="editForm.name" label="Group name" :error="editErrors.name" />
                  <div>
                    <label class="block text-sm font-medium text-gray-700 mb-1 text-left">Description</label>
                    <textarea v-model="editForm.description" rows="2"
                      class="w-full px-3 py-2 border border-gray-300 rounded-lg text-sm focus:outline-none focus:ring-2 focus:ring-blue-500" />
                  </div>
                  <div class="flex justify-end gap-2">
                    <BaseButton variant="outline" size="sm" :disabled="savingEdit" @click="editing = false">Cancel</BaseButton>
                    <BaseButton variant="primary" size="sm" :loading="savingEdit" @click="saveEdit">Save</BaseButton>
                  </div>
                </div>
              </div>

              <!-- Add members (admin) -->
              <div v-if="group.is_admin" class="px-6 py-4 border-b border-gray-100">
                <button v-if="!addingMembers" @click="addingMembers = true"
                  class="flex items-center gap-2 text-sm font-medium text-blue-600 hover:text-blue-700">
                  <span class="w-7 h-7 rounded-full bg-blue-50 flex items-center justify-center">＋</span>
                  Add members
                </button>
                <div v-else>
                  <UserMultiSelect :exclude-ids="memberIds" placeholder="Search people to add..." @update:selected="toAdd = $event" />
                  <div class="flex justify-end gap-2 mt-3">
                    <BaseButton variant="outline" size="sm" @click="addingMembers = false; toAdd = []">Cancel</BaseButton>
                    <BaseButton variant="primary" size="sm" :loading="addingBusy" :disabled="!toAdd.length" @click="confirmAdd">Add {{ toAdd.length || '' }}</BaseButton>
                  </div>
                </div>
              </div>

              <!-- Member list -->
              <div class="px-6 py-4">
                <p class="text-xs font-semibold text-gray-400 uppercase mb-2">{{ group.members_count }} Members</p>
                <ul class="divide-y divide-gray-50">
                  <li v-for="m in group.members" :key="m.id" class="flex items-center gap-3 py-2">
                    <UserAvatar :user="m" size="sm" :show-status="true" />
                    <div class="flex-1 min-w-0">
                      <p class="text-sm font-medium text-gray-900 truncate">{{ m.name }}</p>
                      <p class="text-xs text-gray-400 truncate">@{{ m.username }}</p>
                    </div>
                    <span v-if="m.is_group_admin" class="text-xs font-medium text-blue-600 bg-blue-50 px-2 py-0.5 rounded-full">Admin</span>
                    <button v-else-if="group.is_admin" @click="removeMember(m)" :disabled="removingId === m.id"
                      class="text-xs font-medium text-red-500 hover:text-red-600 disabled:opacity-50">Remove</button>
                  </li>
                </ul>
              </div>

              <!-- Danger zone (admin) -->
              <div v-if="group.is_admin" class="px-6 py-4 border-t border-gray-100">
                <button @click="confirmDelete = true" class="text-sm font-medium text-red-600 hover:text-red-700">Delete group</button>
              </div>
            </template>
          </div>
        </div>
      </div>
    </Transition>

    <!-- Delete confirmation -->
    <BaseConfirmDialog
      :open="confirmDelete"
      title="Delete this group?"
      message="All group messages and memberships will be permanently removed for everyone. This cannot be undone."
      confirm-text="Delete group"
      :loading="deleting"
      @confirm="doDelete"
      @cancel="confirmDelete = false"
    />
  </Teleport>
</template>

<script setup>
import { ref, reactive, computed, watch } from 'vue';
import { useGroupsStore } from '@/stores/groups.js';
import GroupAvatar       from '@/components/group/GroupAvatar.vue';
import UserAvatar        from '@/components/ui/UserAvatar.vue';
import BaseInput         from '@/components/ui/BaseInput.vue';
import BaseButton        from '@/components/ui/BaseButton.vue';
import BaseConfirmDialog from '@/components/ui/BaseConfirmDialog.vue';
import UserMultiSelect   from '@/components/group/UserMultiSelect.vue';

const props = defineProps({
  open:    { type: Boolean, default: false },
  groupId: { type: Number,  default: null },
});
const emit = defineEmits(['close', 'deleted']);

const groupsStore = useGroupsStore();

const loading       = ref(false);
const editing       = ref(false);
const savingEdit    = ref(false);
const addingMembers = ref(false);
const addingBusy    = ref(false);
const removingId    = ref(null);
const confirmDelete = ref(false);
const deleting      = ref(false);
const toAdd         = ref([]);
const photoInput    = ref(null);

const editForm   = reactive({ name: '', description: '' });
const editErrors = reactive({ name: '' });

const group     = computed(() => groupsStore.activeGroup);
const memberIds = computed(() => (group.value?.members || []).map(m => m.id));

watch(() => [props.open, props.groupId], async ([isOpen, id]) => {
  if (isOpen && id) {
    loading.value = true;
    editing.value = false;
    addingMembers.value = false;
    toAdd.value = [];
    try {
      await groupsStore.fetchGroup(id);
    } finally {
      loading.value = false;
    }
  }
}, { immediate: true });

function startEdit() {
  editForm.name = group.value.name;
  editForm.description = group.value.description || '';
  editErrors.name = '';
  editing.value = true;
}

async function saveEdit() {
  editErrors.name = '';
  if (!editForm.name.trim()) { editErrors.name = 'Group name is required.'; return; }
  savingEdit.value = true;
  try {
    await groupsStore.updateGroup(props.groupId, { name: editForm.name.trim(), description: editForm.description.trim() || null });
    editing.value = false;
  } catch (err) {
    editErrors.name = err.response?.data?.errors?.name?.[0] || 'Could not save.';
  } finally {
    savingEdit.value = false;
  }
}

async function onPhoto(e) {
  const file = e.target.files?.[0];
  e.target.value = '';
  if (!file || file.size > 5 * 1024 * 1024) return;
  try { await groupsStore.uploadPhoto(props.groupId, file); } catch { /* ignore */ }
}

async function removePhoto() {
  try { await groupsStore.deletePhoto(props.groupId); } catch { /* ignore */ }
}

async function confirmAdd() {
  if (!toAdd.value.length) return;
  addingBusy.value = true;
  try {
    await groupsStore.addMembers(props.groupId, toAdd.value);
    addingMembers.value = false;
    toAdd.value = [];
  } finally {
    addingBusy.value = false;
  }
}

async function removeMember(m) {
  removingId.value = m.id;
  try { await groupsStore.removeMembers(props.groupId, [m.id]); }
  finally { removingId.value = null; }
}

async function doDelete() {
  deleting.value = true;
  try {
    await groupsStore.deleteGroup(props.groupId);
    confirmDelete.value = false;
    emit('deleted', props.groupId);
    close();
  } finally {
    deleting.value = false;
  }
}

function close() {
  if (savingEdit.value || deleting.value) return;
  emit('close');
}
</script>

<style scoped>
.fade-enter-active, .fade-leave-active { transition: opacity 0.15s ease; }
.fade-enter-from, .fade-leave-to { opacity: 0; }
</style>
