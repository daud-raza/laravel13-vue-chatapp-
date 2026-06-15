import { defineStore } from 'pinia';
import { ref } from 'vue';
import { requestsApi } from '@/api/requests.js';

export const useRequestsStore = defineStore('requests', () => {
    const incoming    = ref([]);
    const loading     = ref(false);
    const error       = ref('');
    const pendingCount = ref(0);

    async function fetchIncoming() {
        loading.value = true;
        error.value = '';
        try {
            const { data } = await requestsApi.incoming({ per_page: 30 });
            incoming.value = data.data;
            pendingCount.value = data.meta.total;
        } catch (e) {
            error.value = e.response?.data?.message
                || (e.message === 'Network Error' ? 'Network error — check your connection.' : 'Failed to load requests.');
            throw e;
        } finally {
            loading.value = false;
        }
    }

    async function fetchCount() {
        try {
            const { data } = await requestsApi.count();
            pendingCount.value = data.count;
        } catch { /* ignore */ }
    }

    async function accept(id) {
        await requestsApi.accept(id);
        incoming.value = incoming.value.filter(r => r.id !== id);
        pendingCount.value = Math.max(0, pendingCount.value - 1);
    }

    async function reject(id) {
        await requestsApi.reject(id);
        incoming.value = incoming.value.filter(r => r.id !== id);
        pendingCount.value = Math.max(0, pendingCount.value - 1);
    }

    return { incoming, loading, error, pendingCount, fetchIncoming, fetchCount, accept, reject };
});
