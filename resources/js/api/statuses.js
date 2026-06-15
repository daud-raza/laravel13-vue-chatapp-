import client from './client.js';

export const statusesApi = {
    feed:         ()         => client.get('/statuses'),
    userStatuses: (userId)   => client.get(`/users/${userId}/statuses`),
    markViewed:   (id)       => client.post(`/statuses/${id}/view`),
    viewers:      (id, params) => client.get(`/statuses/${id}/viewers`, { params }),
    delete:       (id)       => client.delete(`/statuses/${id}`),

    // Create a status (multipart so image type can carry a file).
    create: ({ type, content = '', media = null, background = null }, onUploadProgress) => {
        const form = new FormData();
        form.append('type', type);
        if (content) form.append('content', content);
        if (media) form.append('media', media);
        if (background) form.append('background', background);
        return client.post('/statuses', form, {
            headers: { 'Content-Type': 'multipart/form-data' },
            onUploadProgress,
        });
    },
};
