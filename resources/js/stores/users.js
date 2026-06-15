import { defineStore } from 'pinia';
import { ref } from 'vue';
import { usersApi } from '@/api/users.js';
import { useAuthStore } from '@/stores/auth.js';

export const useUsersStore = defineStore('users', () => {
    const users       = ref([]);
    const currentUser = ref(null);
    const pagination  = ref(null);
    const loading     = ref(false);

    // Dedicated state for the authenticated user's "Following" tab.
    const myFollowing           = ref([]);
    const myFollowingPagination = ref(null);
    const myFollowingLoading    = ref(false);

    async function fetchUsers(params = {}) {
        loading.value = true;
        try {
            const { data } = await usersApi.list(params);
            // The backend already excludes the authenticated user at the query
            // level; this is a defense-in-depth guard so a stale/edge-case
            // response can never render the user's own card in the People list.
            const authStore = useAuthStore();
            const selfId    = authStore.user?.id;
            users.value      = data.data.filter(u => u.id !== selfId);
            pagination.value = data.meta;
            return data;
        } finally {
            loading.value = false;
        }
    }

    async function fetchUser(id) {
        const { data } = await usersApi.show(id);
        currentUser.value = data.user;
        return data.user;
    }

    // Fetch the authenticated user's following list. When `append` is true the
    // results are concatenated (infinite scroll); otherwise the list is reset.
    async function fetchMyFollowing(params = {}, { append = false } = {}) {
        myFollowingLoading.value = true;
        try {
            const { data } = await usersApi.myFollowing(params);
            const authStore = useAuthStore();
            const selfId    = authStore.user?.id;
            // Defense-in-depth: the user can never appear in their own list.
            const incoming  = data.data.filter(u => u.id !== selfId);

            myFollowing.value = append ? [...myFollowing.value, ...incoming] : incoming;
            myFollowingPagination.value = data.meta;
            return data;
        } finally {
            myFollowingLoading.value = false;
        }
    }

    async function loadMoreMyFollowing(search = '') {
        const p = myFollowingPagination.value;
        if (!p || p.current_page >= p.last_page) return;
        await fetchMyFollowing({ search, page: p.current_page + 1 }, { append: true });
    }

    async function followUser(id) {
        // "Follow" now sends a follow REQUEST; the response carries the new
        // request-based status ('request_sent' or 'friends' on mutual intent).
        const { data } = await usersApi.follow(id);
        const status = data.friendship_status || 'request_sent';
        if (currentUser.value?.id === id) currentUser.value.friendship_status = status;
        const u = users.value.find(u => u.id === id);
        if (u) u.friendship_status = status;
    }

    async function unfollowUser(id) {
        const { data } = await usersApi.unfollow(id);
        const status = data?.friendship_status || 'none';

        if (currentUser.value?.id === id) {
            currentUser.value.is_following = false;
            currentUser.value.friendship_status = status;
            currentUser.value.followers_count = Math.max(0, (currentUser.value.followers_count || 0) - 1);
        }

        const u = users.value.find(u => u.id === id);
        if (u) { u.is_following = false; u.friendship_status = status; }

        // Remove from the Following tab immediately (no refresh needed) and keep
        // the paginated total in sync.
        const idx = myFollowing.value.findIndex(u => u.id === id);
        if (idx !== -1) {
            myFollowing.value.splice(idx, 1);
            if (myFollowingPagination.value?.total != null) {
                myFollowingPagination.value.total = Math.max(0, myFollowingPagination.value.total - 1);
            }
        }

        // Keep the authenticated user's following_count consistent wherever shown.
        const authStore = useAuthStore();
        if (authStore.user && typeof authStore.user.following_count === 'number') {
            authStore.user.following_count = Math.max(0, authStore.user.following_count - 1);
        }
    }

    async function blockUser(id) {
        await usersApi.block(id);
        if (currentUser.value?.id === id) {
            currentUser.value.is_blocked = true;
        }
    }

    async function unblockUser(id) {
        await usersApi.unblock(id);
        if (currentUser.value?.id === id) {
            currentUser.value.is_blocked = false;
        }
    }

    async function fetchFollowers(userId, params = {}) {
        const { data } = await usersApi.followers(userId, params);
        return data;
    }

    async function fetchFollowing(userId, params = {}) {
        const { data } = await usersApi.following(userId, params);
        return data;
    }

    return {
        users,
        currentUser,
        pagination,
        loading,
        myFollowing,
        myFollowingPagination,
        myFollowingLoading,
        fetchUsers,
        fetchUser,
        fetchMyFollowing,
        loadMoreMyFollowing,
        followUser,
        unfollowUser,
        blockUser,
        unblockUser,
        fetchFollowers,
        fetchFollowing,
    };
});
