import client from './client.js';

export const conversationsApi = {
    list:   (params) => client.get('/conversations', { params }),
    create: (userId) => client.post('/conversations', { user_id: userId }),
    show:   (id)     => client.get(`/conversations/${id}`),

    getWallpaper: (id)        => client.get(`/conversations/${id}/wallpaper`),
    setWallpaper: (id, key)   => client.put(`/conversations/${id}/wallpaper`, { wallpaper: key }),
    uploadWallpaper: (id, formData) => client.post(`/conversations/${id}/wallpaper/upload`, formData, {
        headers: { 'Content-Type': 'multipart/form-data' },
    }),
};

export const messagesApi = {
    list:     (convId, params) => client.get(`/conversations/${convId}/messages`, { params }),
    send:     (convId, data)   => client.post(`/conversations/${convId}/messages`, data),
    markRead: (convId)         => client.post(`/conversations/${convId}/messages/read`),
    typing:   (convId, typing) => client.post(`/conversations/${convId}/messages/typing`, { is_typing: typing }),
    delete:   (msgId)          => client.delete(`/messages/${msgId}`),
};
