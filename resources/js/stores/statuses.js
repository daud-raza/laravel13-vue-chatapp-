import { defineStore } from 'pinia';
import { ref } from 'vue';
import { statusesApi } from '@/api/statuses.js';

export const useStatusesStore = defineStore('statuses', () => {
    const groups  = ref([]);     // [{ user, has_unseen, is_own, statuses[] }]
    const loading = ref(false);
    const error   = ref('');

    async function fetchFeed() {
        loading.value = true;
        error.value = '';
        try {
            const { data } = await statusesApi.feed();
            groups.value = data.data;
        } catch (e) {
            error.value = e.response?.data?.message
                || (e.message === 'Network Error' ? 'Network error — check your connection.' : 'Failed to load statuses.');
            throw e;
        } finally {
            loading.value = false;
        }
    }

    async function createStatus(payload, onProgress) {
        const { data } = await statusesApi.create(
            payload,
            (evt) => { if (onProgress && evt.total) onProgress(Math.round((evt.loaded / evt.total) * 100)); }
        );
        await fetchFeed().catch(() => {});  // refresh rings so own status appears
        return data.status;
    }

    // Mark a status seen (idempotent) and flip the group's unseen flag locally.
    async function markViewed(statusId, ownerId) {
        try { await statusesApi.markViewed(statusId); } catch { /* expired/unauth — ignore */ }
        const group = groups.value.find(g => g.user.id === ownerId);
        if (group) {
            const st = group.statuses.find(s => s.id === statusId);
            if (st) st.seen = true;
            if (group.statuses.every(s => s.seen)) group.has_unseen = false;
        }
    }

    async function deleteStatus(statusId, ownerId) {
        await statusesApi.delete(statusId);
        const group = groups.value.find(g => g.user.id === ownerId);
        if (group) {
            group.statuses = group.statuses.filter(s => s.id !== statusId);
            if (group.statuses.length === 0) {
                groups.value = groups.value.filter(g => g.user.id !== ownerId);
            }
        }
    }

    return { groups, loading, error, fetchFeed, createStatus, markViewed, deleteStatus };
});
