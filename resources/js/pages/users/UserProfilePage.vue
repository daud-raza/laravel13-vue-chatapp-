<template>
  <div class="h-full overflow-y-auto p-6">
    <div v-if="loading" class="flex justify-center py-16">
      <div class="animate-spin w-8 h-8 rounded-full border-4 border-blue-500 border-t-transparent"></div>
    </div>

    <div v-else-if="user" class="max-w-2xl mx-auto">
      <!-- Profile Header -->
      <div class="bg-white rounded-xl shadow-sm p-6 mb-6">
        <div class="flex items-start gap-6">
          <button type="button" @click="onAvatarClick"
            class="rounded-full shrink-0 focus:outline-none"
            :class="hasStatus ? 'p-[3px] bg-gradient-to-tr from-indigo-500 to-pink-500' : ''"
            :title="hasStatus ? 'View status' : ''">
            <span :class="hasStatus ? 'block bg-white rounded-full p-[2px]' : ''">
              <UserAvatar :user="user" size="xl" :show-status="true" />
            </span>
          </button>
          <div class="flex-1">
            <h1 class="text-2xl font-bold text-gray-900">{{ user.name }}</h1>
            <p class="text-gray-500">@{{ user.username }}</p>
            <p v-if="user.bio" class="mt-2 text-gray-600 text-sm">{{ user.bio }}</p>

            <!-- Online status -->
            <p class="mt-1 text-xs text-gray-400">
              <span v-if="user.is_online" class="text-green-500 font-medium">● Online</span>
              <span v-else>Last seen {{ formatDate(user.last_seen_at) }}</span>
            </p>

            <!-- Stats -->
            <div class="flex gap-6 mt-4">
              <RouterLink :to="`/users/${user.id}/followers`" class="text-center hover:text-blue-600 transition-colors">
                <span class="block font-bold text-lg text-gray-900">{{ user.followers_count || 0 }}</span>
                <span class="text-xs text-gray-400">Followers</span>
              </RouterLink>
              <RouterLink :to="`/users/${user.id}/following`" class="text-center hover:text-blue-600 transition-colors">
                <span class="block font-bold text-lg text-gray-900">{{ user.following_count || 0 }}</span>
                <span class="text-xs text-gray-400">Following</span>
              </RouterLink>
            </div>
          </div>
        </div>

        <!-- Action Buttons -->
        <div v-if="!isOwnProfile" class="flex gap-3 mt-5">
          <!-- Connection button reflects request-based status -->
          <BaseButton
            v-if="friendStatus === 'none'"
            variant="primary"
            :loading="actionLoading === 'follow'"
            @click="handleFollow"
          >Send Request</BaseButton>
          <BaseButton
            v-else-if="friendStatus === 'request_sent'"
            variant="secondary"
            :loading="actionLoading === 'unfollow'"
            @click="handleUnfollow"
          >Requested</BaseButton>
          <BaseButton
            v-else-if="friendStatus === 'request_received'"
            variant="primary"
            :loading="actionLoading === 'accept'"
            @click="handleAcceptInbound"
          >Accept Request</BaseButton>
          <BaseButton
            v-else-if="friendStatus === 'friends'"
            variant="secondary"
            :loading="actionLoading === 'unfollow'"
            @click="handleUnfollow"
          >Friends ✓</BaseButton>

          <!-- Message only when friends -->
          <BaseButton
            v-if="friendStatus === 'friends'"
            variant="outline"
            @click="handleMessage"
          >Message</BaseButton>

          <BaseButton
            v-if="!user.is_blocked"
            variant="danger"
            :loading="actionLoading === 'block'"
            @click="handleBlock"
          >Block</BaseButton>
          <BaseButton
            v-else
            variant="secondary"
            :loading="actionLoading === 'unblock'"
            @click="handleUnblock"
          >Unblock</BaseButton>
        </div>

        <div v-else class="mt-5">
          <RouterLink to="/profile">
            <BaseButton variant="outline">Edit Profile</BaseButton>
          </RouterLink>
        </div>
      </div>

      <!-- Posts (own profile, or followed users only) -->
      <section>
        <h2 class="text-lg font-semibold text-gray-900 mb-3">Posts</h2>

        <div v-if="canSeePosts">
          <div v-if="postsLoading" class="flex justify-center py-8">
            <div class="w-6 h-6 border-2 border-indigo-500 border-t-transparent rounded-full animate-spin"></div>
          </div>
          <p v-else-if="postsError" class="text-sm text-red-500">{{ postsError }}</p>
          <p v-else-if="userPosts.length === 0" class="text-sm text-gray-400 py-6 text-center">No posts yet.</p>
          <div v-else class="space-y-4">
            <PostCard v-for="post in userPosts" :key="post.id" :post="post"
              @comments="openComments" @delete="confirmDelete" />
          </div>
        </div>

        <!-- Locked (not following) -->
        <div v-else class="bg-white rounded-xl shadow-sm p-8 text-center">
          <svg class="w-8 h-8 text-gray-300 mx-auto mb-2" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.5">
            <path stroke-linecap="round" stroke-linejoin="round" d="M16.5 10.5V6.75a4.5 4.5 0 10-9 0v3.75m-.75 11.25h10.5a2.25 2.25 0 002.25-2.25v-6.75a2.25 2.25 0 00-2.25-2.25H6.75a2.25 2.25 0 00-2.25 2.25v6.75a2.25 2.25 0 002.25 2.25z"/>
          </svg>
          <p class="text-sm text-gray-500">Follow {{ user.name }} to see their posts.</p>
        </div>
      </section>
    </div>

    <!-- Comments modal -->
    <CommentsModal :open="showComments" :post-id="activePost?.id ?? null" :can-comment="canSeePosts"
      @close="showComments = false" @added="onCommentAdded" />

    <!-- Delete confirm -->
    <BaseConfirmDialog :open="!!deleteTarget" title="Delete post"
      message="This post and its attachments will be permanently removed."
      confirm-text="Delete" @confirm="doDelete" @cancel="deleteTarget = null" />

    <!-- Status viewer (opened from the avatar) -->
    <StatusViewer :open="statusViewer.viewerOpen.value" :groups="statusViewer.groups.value"
      :start-group="0" @close="onStatusViewerClose" />
  </div>
</template>

<script setup>
import { ref, computed, onMounted } from 'vue';
import { useRouter, RouterLink } from 'vue-router';
import { useAuthStore } from '@/stores/auth.js';
import { useUsersStore } from '@/stores/users.js';
import { useConversationsStore } from '@/stores/conversations.js';
import UserAvatar from '@/components/ui/UserAvatar.vue';
import BaseButton from '@/components/ui/BaseButton.vue';
import PostCard from '@/components/post/PostCard.vue';
import CommentsModal from '@/components/post/CommentsModal.vue';
import BaseConfirmDialog from '@/components/ui/BaseConfirmDialog.vue';
import { postsApi } from '@/api/posts.js';
import { usePostsStore } from '@/stores/posts.js';
import { statusesApi } from '@/api/statuses.js';
import { usersApi } from '@/api/users.js';
import { requestsApi } from '@/api/requests.js';
import StatusViewer from '@/components/status/StatusViewer.vue';
import { useUserStatusViewer } from '@/composables/useUserStatusViewer.js';

const props = defineProps({ userId: { type: Number, required: true } });

const router = useRouter();
const authStore  = useAuthStore();
const usersStore = useUsersStore();
const conversationsStore = useConversationsStore();
const postsStore = usePostsStore();
const statusViewer = useUserStatusViewer();

const user        = ref(null);
const loading     = ref(true);
const actionLoading = ref('');
const hasStatus   = ref(false);   // shows the gradient ring on the avatar

// Click the avatar → open this user's status viewer if they have any.
async function onAvatarClick() {
  await statusViewer.openForUser(props.userId);
}

// When the viewer closes, recompute the ring from the just-viewed group (the
// viewer locally marks statuses seen), so a fully-seen story drops the ring.
function onStatusViewerClose() {
  const group = statusViewer.groups.value[0];
  if (group) hasStatus.value = group.statuses.some(s => !s.seen);
  statusViewer.close();
}

// Preload whether this user has UNSEEN active statuses (for the ring).
async function checkStatus() {
  try {
    const { data } = await statusesApi.userStatuses(props.userId);
    const statuses = data.data || [];
    hasStatus.value = statuses.some(s => !s.seen);
  } catch {
    hasStatus.value = false;   // 403 / none
  }
}

const isOwnProfile = computed(() => authStore.user?.id === props.userId);

// Posts visible only to the owner or a follower.
const userPosts    = ref([]);
const postsLoading = ref(false);
const postsError   = ref('');
const showComments = ref(false);
const activePost   = ref(null);
const deleteTarget = ref(null);

const canSeePosts = computed(() => isOwnProfile.value || !!user.value?.is_following);

async function loadPosts() {
  if (!canSeePosts.value) return;
  postsLoading.value = true;
  postsError.value = '';
  try {
    const { data } = await postsApi.userPosts(props.userId, { per_page: 10 });
    userPosts.value = data.data;
  } catch (e) {
    postsError.value = e.response?.status === 403
      ? 'You must follow this user to view their posts.'
      : (e.response?.data?.message || 'Failed to load posts.');
  } finally {
    postsLoading.value = false;
  }
}

function openComments(post) { activePost.value = post; showComments.value = true; }
function onCommentAdded(postId) {
  const p = userPosts.value.find(x => x.id === postId);
  if (p) p.comments_count = (p.comments_count || 0) + 1;
}
function confirmDelete(post) { deleteTarget.value = post; }
async function doDelete() {
  const target = deleteTarget.value;
  deleteTarget.value = null;
  if (!target) return;
  await postsApi.delete(target.id).catch(() => {});
  userPosts.value = userPosts.value.filter(p => p.id !== target.id);
}

onMounted(async () => {
  try {
    user.value = await usersStore.fetchUser(props.userId);
    await loadPosts();
    checkStatus();   // fire-and-forget: decide whether to ring the avatar
  } finally {
    loading.value = false;
  }
});

function formatDate(dateStr) {
  if (!dateStr) return 'unknown';
  return new Date(dateStr).toLocaleDateString(undefined, { month: 'short', day: 'numeric' });
}

// Current request-based connection status from the loaded user.
const friendStatus = computed(() => user.value?.friendship_status || 'none');

async function handleFollow() {
  actionLoading.value = 'follow';
  try {
    const { data } = await usersApi.follow(props.userId);
    if (user.value) user.value.friendship_status = data.friendship_status;
    // If this instantly became a friendship (mutual-intent), refresh posts.
    if (data.friendship_status === 'friends') { user.value.is_following = true; await loadPosts(); }
  } finally { actionLoading.value = ''; }
}

async function handleUnfollow() {
  actionLoading.value = 'unfollow';
  try {
    const { data } = await usersApi.unfollow(props.userId);
    if (user.value) {
      user.value.friendship_status = data.friendship_status;
      user.value.is_following = false;
    }
    userPosts.value = [];   // no longer friends → posts inaccessible
  } finally { actionLoading.value = ''; }
}

async function handleAcceptInbound() {
  // Accept the request this user sent me. Find it via my incoming inbox.
  actionLoading.value = 'accept';
  try {
    const { data } = await requestsApi.incoming({ per_page: 50 });
    const req = (data.data || []).find(r => r.sender?.id === props.userId);
    if (req) {
      await requestsApi.accept(req.id);
      if (user.value) { user.value.friendship_status = 'friends'; user.value.is_following = true; }
      await loadPosts();
    }
  } finally { actionLoading.value = ''; }
}

async function handleBlock() {
  actionLoading.value = 'block';
  await usersStore.blockUser(props.userId);
  user.value = { ...user.value, is_blocked: true };
  actionLoading.value = '';
}

async function handleUnblock() {
  actionLoading.value = 'unblock';
  await usersStore.unblockUser(props.userId);
  user.value = { ...user.value, is_blocked: false };
  actionLoading.value = '';
}

async function handleMessage() {
  const conv = await conversationsStore.createOrOpen(props.userId);
  router.push(`/chat/${conv.id}`);
}
</script>
