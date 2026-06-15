import { defineStore } from 'pinia';
import { ref } from 'vue';
import { postsApi } from '@/api/posts.js';

export const usePostsStore = defineStore('posts', () => {
    const feed       = ref([]);          // feed posts (oldest fetch first → appended)
    const nextCursor = ref(null);
    const loading    = ref(false);
    const error      = ref('');

    function reset() {
        feed.value = [];
        nextCursor.value = null;
        error.value = '';
    }

    // Load the feed. `append` continues from the stored cursor (infinite scroll).
    async function fetchFeed({ append = false } = {}) {
        if (loading.value) return;
        loading.value = true;
        error.value = '';
        try {
            const { data } = await postsApi.feed({ cursor: append ? nextCursor.value : null, per_page: 10 });
            feed.value = append ? [...feed.value, ...data.data] : data.data;
            nextCursor.value = data.next_cursor;
        } catch (e) {
            error.value = e.response?.data?.message
                || (e.message === 'Network Error' ? 'Network error — check your connection.' : 'Failed to load the feed.');
            throw e;
        } finally {
            loading.value = false;
        }
    }

    async function createPost({ content, files }, onProgress) {
        const { data } = await postsApi.create(
            { content, files },
            (evt) => { if (onProgress && evt.total) onProgress(Math.round((evt.loaded / evt.total) * 100)); }
        );
        // Prepend new post to the feed for an instant local update.
        feed.value.unshift(data.post);
        return data.post;
    }

    async function deletePost(id) {
        await postsApi.delete(id);
        feed.value = feed.value.filter(p => p.id !== id);
    }

    // Keep a post's comment count in sync after the comments modal adds one.
    function incrementCommentCount(postId, by = 1) {
        const post = feed.value.find(p => p.id === postId);
        if (post) post.comments_count = (post.comments_count || 0) + by;
    }

    const hasMore = () => !!nextCursor.value;

    return { feed, loading, error, hasMore, reset, fetchFeed, createPost, deletePost, incrementCommentCount };
});
