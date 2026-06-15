<template>
  <Teleport to="body">
    <Transition
      enter-active-class="transition duration-150 ease-out" enter-from-class="opacity-0"
      leave-active-class="transition duration-100 ease-in" leave-to-class="opacity-0">
      <div v-if="open" class="fixed inset-0 z-[60] bg-black/50 flex items-center justify-center p-4" @click.self="$emit('close')">
        <div class="bg-white rounded-2xl shadow-2xl w-full max-w-md max-h-[85vh] flex flex-col overflow-hidden">

          <!-- Header -->
          <div class="flex items-center justify-between px-5 py-4 border-b border-gray-100 shrink-0">
            <h2 class="font-semibold text-gray-900">Share post</h2>
            <button @click="$emit('close')" class="text-gray-400 hover:text-gray-600">
              <svg class="w-5 h-5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                <path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12"/>
              </svg>
            </button>
          </div>

          <!-- Tabs -->
          <div class="flex gap-1 px-5 pt-3 shrink-0">
            <button v-for="t in tabs" :key="t.key" @click="setTab(t.key)" :class="tabClass(t.key)">{{ t.label }}</button>
          </div>

          <div class="flex-1 overflow-y-auto px-5 py-4">
            <!-- CHAT tab -->
            <div v-if="tab === 'chat'">
              <p v-if="loadingChats" class="text-sm text-gray-400 py-6 text-center">Loading chats…</p>
              <p v-else-if="conversations.length === 0" class="text-sm text-gray-400 py-6 text-center">No chats yet.</p>
              <div v-else class="space-y-1">
                <button v-for="c in conversations" :key="c.id" @click="selectedChat = c.id"
                  :class="['w-full flex items-center gap-3 px-2 py-2 rounded-lg text-left transition-colors',
                    selectedChat === c.id ? 'bg-indigo-50 ring-1 ring-indigo-300' : 'hover:bg-gray-50']">
                  <GroupAvatar v-if="c.is_group" :group="c" size="sm" />
                  <UserAvatar v-else :user="c.other_participant" size="sm" />
                  <span class="text-sm font-medium text-gray-800 truncate flex-1">
                    {{ c.is_group ? c.name : c.other_participant?.name }}
                  </span>
                  <svg v-if="selectedChat === c.id" class="w-5 h-5 text-indigo-500" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M4.5 12.75l6 6 9-13.5"/>
                  </svg>
                </button>
              </div>
            </div>

            <!-- PEOPLE tab -->
            <div v-else-if="tab === 'people'">
              <UserMultiSelect placeholder="Search people to share with…" @update:selected="selectedUsers = $event" />
            </div>

            <!-- LINK tab -->
            <div v-else>
              <p class="text-sm text-gray-500 mb-3">Anyone who can already see this post (followers) can open it with this link.</p>
              <button v-if="!shareLink" @click="generateLink" :disabled="working"
                class="w-full py-2.5 rounded-lg bg-indigo-500 hover:bg-indigo-600 text-white text-sm font-medium disabled:opacity-60">
                {{ working ? 'Generating…' : 'Generate share link' }}
              </button>
              <div v-else class="flex items-center gap-2 bg-gray-100 rounded-lg px-3 py-2">
                <input :value="shareLink" readonly class="flex-1 bg-transparent text-sm text-gray-700 focus:outline-none truncate" />
                <button @click="copyLink" class="shrink-0 text-indigo-600 text-sm font-medium hover:underline">
                  {{ copied ? 'Copied!' : 'Copy' }}
                </button>
              </div>
            </div>

            <!-- Optional note (chat/people) -->
            <input v-if="tab !== 'link'" v-model="note" type="text" placeholder="Add a note (optional)"
              class="w-full mt-3 text-sm border border-gray-200 rounded-lg px-3 py-2 focus:outline-none focus:ring-1 focus:ring-indigo-400" />

            <p v-if="error" class="text-xs text-red-500 mt-2">{{ error }}</p>
            <p v-if="success" class="text-xs text-green-600 mt-2">{{ success }}</p>
          </div>

          <!-- Footer action (chat/people) -->
          <div v-if="tab !== 'link'" class="flex justify-end px-5 py-3 border-t border-gray-100 shrink-0">
            <button @click="submit" :disabled="!canSubmit"
              :class="['px-5 py-2 rounded-full text-sm font-medium transition-all',
                canSubmit ? 'bg-indigo-500 hover:bg-indigo-600 text-white' : 'bg-gray-200 text-gray-400 cursor-not-allowed']">
              {{ working ? 'Sharing…' : 'Send' }}
            </button>
          </div>
        </div>
      </div>
    </Transition>
  </Teleport>
</template>

<script setup>
import { ref, computed, watch } from 'vue';
import { postsApi } from '@/api/posts.js';
import { conversationsApi } from '@/api/conversations.js';
import UserAvatar from '@/components/ui/UserAvatar.vue';
import GroupAvatar from '@/components/group/GroupAvatar.vue';
import UserMultiSelect from '@/components/group/UserMultiSelect.vue';

const props = defineProps({
  open: { type: Boolean, required: true },
  post: { type: Object, default: null },
});
defineEmits(['close']);

const tabs = [
  { key: 'chat',   label: 'Chat' },
  { key: 'people', label: 'People' },
  { key: 'link',   label: 'Link' },
];

const tab           = ref('chat');
const note          = ref('');
const error         = ref('');
const success       = ref('');
const working       = ref(false);

const conversations = ref([]);
const loadingChats  = ref(false);
const selectedChat  = ref(null);
const selectedUsers = ref([]);

const shareLink     = ref('');
const copied        = ref(false);

const canSubmit = computed(() => {
  if (working.value) return false;
  if (tab.value === 'chat')   return !!selectedChat.value;
  if (tab.value === 'people') return selectedUsers.value.length > 0;
  return false;
});

function tabClass(t) {
  return ['px-3 py-1.5 rounded-lg text-sm font-medium',
    tab.value === t ? 'bg-indigo-50 text-indigo-600' : 'text-gray-500 hover:text-gray-700'];
}

function setTab(t) { tab.value = t; error.value = ''; success.value = ''; }

async function loadChats() {
  loadingChats.value = true;
  try {
    const { data } = await conversationsApi.list({ per_page: 50 });
    conversations.value = data.data || [];
  } catch { /* ignore */ } finally {
    loadingChats.value = false;
  }
}

async function submit() {
  if (!canSubmit.value || !props.post) return;
  working.value = true;
  error.value = '';
  success.value = '';
  try {
    if (tab.value === 'chat') {
      await postsApi.share(props.post.id, {
        share_type: 'chat', conversation_id: selectedChat.value, note: note.value || undefined,
      });
      success.value = 'Shared to chat.';
    } else {
      const { data } = await postsApi.share(props.post.id, {
        share_type: 'users', user_ids: selectedUsers.value.map(u => u.id), note: note.value || undefined,
      });
      success.value = data.message || 'Shared.';
    }
  } catch (e) {
    error.value = e.response?.data?.message
      || (e.message === 'Network Error' ? 'Network error — please try again.' : 'Failed to share.');
  } finally {
    working.value = false;
  }
}

async function generateLink() {
  if (!props.post) return;
  working.value = true;
  error.value = '';
  try {
    const { data } = await postsApi.share(props.post.id, { share_type: 'link' });
    shareLink.value = data.url;
  } catch (e) {
    error.value = e.response?.data?.message || 'Failed to generate link.';
  } finally {
    working.value = false;
  }
}

async function copyLink() {
  try {
    await navigator.clipboard.writeText(shareLink.value);
    copied.value = true;
    setTimeout(() => { copied.value = false; }, 1500);
  } catch { /* clipboard blocked */ }
}

watch(() => props.open, (isOpen) => {
  if (isOpen) {
    tab.value = 'chat';
    note.value = '';
    error.value = '';
    success.value = '';
    selectedChat.value = null;
    selectedUsers.value = [];
    shareLink.value = '';
    copied.value = false;
    loadChats();
  }
});
</script>
