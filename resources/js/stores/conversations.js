import { defineStore } from 'pinia';
import { ref } from 'vue';
import { conversationsApi } from '@/api/conversations.js';

export const useConversationsStore = defineStore('conversations', () => {
    const conversations       = ref([]);
    const activeConversation  = ref(null);
    const pagination          = ref(null);
    const loading             = ref(false);

    async function fetchConversations(params = {}) {
        loading.value = true;
        try {
            const { data } = await conversationsApi.list(params);
            conversations.value = data.data;
            pagination.value    = data.meta;
            return data;
        } finally {
            loading.value = false;
        }
    }

    async function createOrOpen(userId) {
        const { data } = await conversationsApi.create(userId);
        const conv = data.conversation;

        const existing = conversations.value.find(c => c.id === conv.id);
        if (!existing) {
            conversations.value.unshift(conv);
        }

        activeConversation.value = conv;
        return conv;
    }

    async function fetchConversation(id) {
        const { data } = await conversationsApi.show(id);
        activeConversation.value = data.conversation;
        return data.conversation;
    }

    function updateLastMessage(conversationId, message) {
        const conv = conversations.value.find(c => c.id === conversationId);
        if (conv) {
            conv.latest_message  = message;
            conv.last_message_at = message.created_at;

            // Move to top of list
            const idx = conversations.value.indexOf(conv);
            if (idx > 0) {
                conversations.value.splice(idx, 1);
                conversations.value.unshift(conv);
            }
        }
    }

    function incrementUnread(conversationId) {
        const conv = conversations.value.find(c => c.id === conversationId);
        if (conv) {
            conv.unread_count = (conv.unread_count || 0) + 1;
        }
    }

    function clearUnread(conversationId) {
        const conv = conversations.value.find(c => c.id === conversationId);
        if (conv) {
            conv.unread_count = 0;
        }
    }

    return {
        conversations,
        activeConversation,
        pagination,
        loading,
        fetchConversations,
        createOrOpen,
        fetchConversation,
        updateLastMessage,
        incrementUnread,
        clearUnread,
    };
});
