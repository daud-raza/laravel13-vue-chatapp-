<template>
  <div class="h-full overflow-y-auto bg-[#f0f2f5]" ref="scrollEl" @scroll.passive="onScroll">
    <div class="max-w-xl mx-auto px-4 py-6">

      <!-- Header -->
      <div class="flex items-center justify-between mb-4">
        <h1 class="text-xl font-bold text-gray-900">Posts</h1>
        <button @click="showCreate = true"
          class="flex items-center gap-1.5 bg-indigo-500 hover:bg-indigo-600 text-white text-sm font-medium px-4 py-2 rounded-full transition-colors">
          <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
            <path stroke-linecap="round" stroke-linejoin="round" d="M12 4.5v15m7.5-7.5h-15"/>
          </svg>
          New post
        </button>
      </div>

      <!-- Create prompt -->
      <button @click="showCreate = true"
        class="w-full bg-white rounded-2xl shadow-sm border border-gray-100 px-4 py-3 mb-4 flex items-center gap-3 text-left hover:bg-gray-50 transition-colors">
        <UserAvatar :user="authStore.user" size="md" />
        <span class="text-sm text-gray-400">Share something with your followers…</span>
      </button>

      <!-- Loading (initial) -->
      <div v-if="postsStore.loading && postsStore.feed.length === 0" class="flex justify-center py-12">
        <div class="w-7 h-7 border-2 border-indigo-500 border-t-transparent rounded-full animate-spin"></div>
      </div>

      <!-- Error -->
      <div v-else-if="postsStore.error && postsStore.feed.length === 0" class="text-center py-12">
        <p class="text-sm text-red-500 mb-3">{{ postsStore.error }}</p>
        <button @click="reload" class="text-sm text-indigo-600 font-medium hover:underline">Try again</button>
      </div>

      <!-- Empty -->
      <div v-else-if="postsStore.feed.length === 0" class="text-center py-16">
        <p class="text-gray-500 font-medium">Your feed is empty</p>
        <p class="text-sm text-gray-400 mt-1">Follow people or create your first post to get started.</p>
      </div>

      <!-- Feed -->
      <div v-else class="space-y-4">
        <PostCard v-for="post in postsStore.feed" :key="post.id" :post="post"
          @comments="openComments" @delete="confirmDelete" />

        <div v-if="postsStore.loading" class="flex justify-center py-4">
          <div class="w-5 h-5 border-2 border-indigo-400 border-t-transparent rounded-full animate-spin"></div>
        </div>
        <div v-else-if="postsStore.hasMore()" class="text-center py-2">
          <button @click="loadMore" class="text-sm text-indigo-600 font-medium hover:underline">Load more</button>
        </div>
        <p v-else class="text-center text-xs text-gray-400 py-4">You're all caught up.</p>
      </div>
    </div>

    <!-- Create modal -->
    <CreatePostModal :open="showCreate" @close="showCreate = false" />

    <!-- Comments modal -->
    <CommentsModal
      :open="showComments"
      :post-id="activePost?.id ?? null"
      :can-comment="true"
      @close="showComments = false"
      @added="onCommentAdded"
    />

    <!-- Delete confirm -->
    <BaseConfirmDialog
      :open="!!deleteTarget"
      title="Delete post"
      message="This post and its attachments will be permanently removed."
      confirm-text="Delete"
      @confirm="doDelete"
      @cancel="deleteTarget = null"
    />
  </div>
</template>

<script setup>
import { ref, onMounted } from 'vue';
import { usePostsStore } from '@/stores/posts.js';
import { useAuthStore } from '@/stores/auth.js';
import UserAvatar from '@/components/ui/UserAvatar.vue';
import PostCard from '@/components/post/PostCard.vue';
import CreatePostModal from '@/components/post/CreatePostModal.vue';
import CommentsModal from '@/components/post/CommentsModal.vue';
import BaseConfirmDialog from '@/components/ui/BaseConfirmDialog.vue';

const postsStore = usePostsStore();
const authStore  = useAuthStore();

const scrollEl     = ref(null);
const showCreate   = ref(false);
const showComments = ref(false);
const activePost   = ref(null);
const deleteTarget = ref(null);

onMounted(() => {
  postsStore.reset();
  postsStore.fetchFeed().catch(() => {});
});

function reload() {
  postsStore.reset();
  postsStore.fetchFeed().catch(() => {});
}

function loadMore() {
  if (postsStore.loading || !postsStore.hasMore()) return;
  postsStore.fetchFeed({ append: true }).catch(() => {});
}

function onScroll(e) {
  const el = e.target;
  if (el.scrollTop + el.clientHeight >= el.scrollHeight - 200) loadMore();
}

function openComments(post) {
  activePost.value = post;
  showComments.value = true;
}

function onCommentAdded(postId) {
  postsStore.incrementCommentCount(postId, 1);
}

function confirmDelete(post) {
  deleteTarget.value = post;
}

async function doDelete() {
  const target = deleteTarget.value;
  deleteTarget.value = null;
  if (target) await postsStore.deletePost(target.id).catch(() => {});
}
</script>
