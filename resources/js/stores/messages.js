import { defineStore } from 'pinia';
import { ref } from 'vue';
import { messagesApi } from '@/api/conversations.js';
import { useConversationsStore } from '@/stores/conversations.js';

export const useMessagesStore = defineStore('messages', () => {
    // Map of conversationId -> message[]
    const messagesByConv = ref({});
    const cursors        = ref({});   // Map of conversationId -> nextCursor
    const loading        = ref(false);
    const typingUsers    = ref({});   // Map of conversationId -> Set of user names

    function getMessages(conversationId) {
        return messagesByConv.value[conversationId] || [];
    }

    async function fetchMessages(conversationId, cursor = null) {
        loading.value = true;
        try {
            const { data } = await messagesApi.list(conversationId, { cursor, per_page: 30 });

            const incoming = [...data.data].reverse(); // API returns newest first, reverse for display

            if (!messagesByConv.value[conversationId]) {
                messagesByConv.value[conversationId] = [];
            }

            if (cursor) {
                // Prepend older messages (infinite scroll upward)
                messagesByConv.value[conversationId] = [
                    ...incoming,
                    ...messagesByConv.value[conversationId],
                ];
            } else {
                messagesByConv.value[conversationId] = incoming;
            }

            cursors.value[conversationId] = data.next_cursor;
            return data;
        } finally {
            loading.value = false;
        }
    }

    async function sendMessage(conversationId, body, type = 'text') {
        const { data } = await messagesApi.send(conversationId, { body, type });
        const message = data.message;
        appendMessage(conversationId, message);
        // Move this conversation to the top of the sidebar list for the sender.
        useConversationsStore().updateLastMessage(conversationId, message);
        return message;
    }

    function appendMessage(conversationId, message) {
        if (!messagesByConv.value[conversationId]) {
            messagesByConv.value[conversationId] = [];
        }
        messagesByConv.value[conversationId].push(message);
    }

    function markMessagesRead(conversationId, userId) {
        const messages = messagesByConv.value[conversationId];
        if (!messages) return;

        messages.forEach(msg => {
            if (!msg.read_by) msg.read_by = [];
            if (!msg.read_by.includes(userId)) {
                msg.read_by.push(userId);
            }
        });
    }

    function deleteMessage(conversationId, messageId) {
        const messages = messagesByConv.value[conversationId];
        if (!messages) return;
        const idx = messages.findIndex(m => m.id === messageId);
        if (idx !== -1) {
            messages[idx] = { ...messages[idx], is_deleted: true, body: 'This message was deleted.' };
        }
    }

    function setTyping(conversationId, userName, isTyping) {
        if (!typingUsers.value[conversationId]) {
            typingUsers.value[conversationId] = new Set();
        }
        if (isTyping) {
            typingUsers.value[conversationId].add(userName);
        } else {
            typingUsers.value[conversationId].delete(userName);
        }
    }

    function getTypingUsers(conversationId) {
        return [...(typingUsers.value[conversationId] || [])];
    }

    function hasMoreMessages(conversationId) {
        return !!cursors.value[conversationId];
    }

    async function loadMore(conversationId) {
        const cursor = cursors.value[conversationId];
        if (cursor) {
            await fetchMessages(conversationId, cursor);
        }
    }

    return {
        messagesByConv,
        loading,
        getMessages,
        fetchMessages,
        sendMessage,
        appendMessage,
        markMessagesRead,
        deleteMessage,
        setTyping,
        getTypingUsers,
        hasMoreMessages,
        loadMore,
    };
});
