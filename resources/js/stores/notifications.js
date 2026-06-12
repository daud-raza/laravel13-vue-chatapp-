import { defineStore } from 'pinia';
import { ref } from 'vue';

export const useNotificationsStore = defineStore('notifications', () => {
    const notifications = ref([]);
    const onlineUsers   = ref(new Set());

    function addNotification(notification) {
        notifications.value.unshift({
            id:        Date.now(),
            read:      false,
            createdAt: new Date().toISOString(),
            ...notification,
        });
    }

    function markRead(id) {
        const n = notifications.value.find(n => n.id === id);
        if (n) n.read = true;
    }

    function markAllRead() {
        notifications.value.forEach(n => (n.read = true));
    }

    function removeNotification(id) {
        notifications.value = notifications.value.filter(n => n.id !== id);
    }

    function unreadCount() {
        return notifications.value.filter(n => !n.read).length;
    }

    function setUserOnline(userId) {
        onlineUsers.value.add(userId);
    }

    function setUserOffline(userId) {
        onlineUsers.value.delete(userId);
    }

    function isUserOnline(userId) {
        return onlineUsers.value.has(userId);
    }

    return {
        notifications,
        onlineUsers,
        addNotification,
        markRead,
        markAllRead,
        removeNotification,
        unreadCount,
        setUserOnline,
        setUserOffline,
        isUserOnline,
    };
});
