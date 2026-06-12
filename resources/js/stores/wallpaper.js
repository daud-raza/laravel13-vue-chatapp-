import { defineStore } from 'pinia';
import { ref } from 'vue';
import { conversationsApi } from '@/api/conversations.js';

// Sensible default matching config/wallpapers.php "default" so the chat has a
// correct background/bubble scheme before the API responds.
const DEFAULT_WALLPAPER = {
    key: 'default',
    type: 'predefined',
    css: '#f0f2f5',
    image_url: null,
    bubble: {
        own:      { bg: '#6366f1', text: '#ffffff' },
        received: { bg: '#ffffff', text: '#111827' },
        meta:     '#9ca3af',
    },
};

// Mirror of config/wallpapers.php so the picker/preview can render before (or
// without) an API round-trip. The server remains the source of truth for what
// is actually applied.
const STATIC_CATALOG = [
    { key: 'default',  label: 'Default',  css: '#f3f4f6' },
    { key: 'emerald',  label: 'Emerald',  css: 'linear-gradient(135deg, #064e3b 0%, #10b981 100%)' },
    { key: 'sunset',   label: 'Sunset',   css: 'linear-gradient(135deg, #7c2d12 0%, #f97316 60%, #fbbf24 100%)' },
    { key: 'ocean',    label: 'Ocean',    css: 'linear-gradient(135deg, #0c4a6e 0%, #0ea5e9 100%)' },
    { key: 'midnight', label: 'Midnight', css: 'linear-gradient(135deg, #0f172a 0%, #334155 100%)' },
    { key: 'rose',     label: 'Rose',     css: 'linear-gradient(135deg, #831843 0%, #ec4899 100%)' },
    { key: 'graphite', label: 'Graphite', css: '#e5e7eb' },
];

export const useWallpaperStore = defineStore('wallpaper', () => {
    // conversationId -> resolved wallpaper descriptor
    const byConversation = ref({});
    const catalog        = ref([...STATIC_CATALOG]);
    const loading        = ref(false);

    function get(conversationId) {
        return byConversation.value[conversationId] || DEFAULT_WALLPAPER;
    }

    async function fetch(conversationId) {
        loading.value = true;
        try {
            const { data } = await conversationsApi.getWallpaper(conversationId);
            byConversation.value[conversationId] = data.wallpaper;
            catalog.value = data.catalog;
            return data;
        } finally {
            loading.value = false;
        }
    }

    async function setPredefined(conversationId, key) {
        const { data } = await conversationsApi.setWallpaper(conversationId, key);
        byConversation.value[conversationId] = data.wallpaper;
        return data.wallpaper;
    }

    async function upload(conversationId, file) {
        const form = new FormData();
        form.append('wallpaper', file);
        const { data } = await conversationsApi.uploadWallpaper(conversationId, form);
        byConversation.value[conversationId] = data.wallpaper;
        return data.wallpaper;
    }

    return { byConversation, catalog, loading, get, fetch, setPredefined, upload };
});
