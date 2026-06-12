import { onMounted, onUnmounted } from 'vue';
import { useNotificationsStore } from '@/stores/notifications.js';
import { useUsersStore } from '@/stores/users.js';

/**
 * Subscribe to the global presence-users channel to track online status.
 */
export function useOnlinePresence() {
    const notificationsStore = useNotificationsStore();
    const usersStore = useUsersStore();

    function subscribe() {
        if (!window.Echo) return;

        window.Echo
            .channel('presence-users')
            .listen('.user.online', (payload) => {
                notificationsStore.setUserOnline(payload.user_id);
                // Update user in store if cached
                const u = usersStore.users.find(u => u.id === payload.user_id);
                if (u) u.is_online = true;
            })
            .listen('.user.offline', (payload) => {
                notificationsStore.setUserOffline(payload.user_id);
                const u = usersStore.users.find(u => u.id === payload.user_id);
                if (u) { u.is_online = false; u.last_seen_at = payload.last_seen_at; }
            });
    }

    function unsubscribe() {
        if (!window.Echo) return;
        window.Echo.leave('presence-users');
    }

    onMounted(subscribe);
    onUnmounted(unsubscribe);
}
