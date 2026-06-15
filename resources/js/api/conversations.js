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

export const sharedMediaApi = {
    images:    (convId, params) => client.get(`/conversations/${convId}/shared/images`, { params }),
    documents: (convId, params) => client.get(`/conversations/${convId}/shared/documents`, { params }),
    links:     (convId, params) => client.get(`/conversations/${convId}/shared/links`, { params }),
};

export const messagesApi = {
    list:     (convId, params) => client.get(`/conversations/${convId}/messages`, { params }),
    send:     (convId, data)   => client.post(`/conversations/${convId}/messages`, data),
    markRead: (convId)         => client.post(`/conversations/${convId}/messages/read`),
    typing:   (convId, typing) => client.post(`/conversations/${convId}/messages/typing`, { is_typing: typing }),
    delete:   (msgId)          => client.delete(`/messages/${msgId}`),

    // Send a message with one or more file attachments (multipart). `body` may
    // be empty when there are only attachments. `onUploadProgress` is an axios
    // progress callback receiving the native ProgressEvent.
    sendWithAttachments: (convId, { body = '', files = [] }, onUploadProgress) => {
        const form = new FormData();
        if (body) form.append('body', body);
        files.forEach((file) => form.append('attachments[]', file));
        return client.post(`/conversations/${convId}/messages`, form, {
            headers: { 'Content-Type': 'multipart/form-data' },
            onUploadProgress,
        });
    },
};
