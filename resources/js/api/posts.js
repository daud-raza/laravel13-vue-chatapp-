import client from './client.js';

export const postsApi = {
    feed:      (params)       => client.get('/posts', { params }),
    userPosts: (userId, params) => client.get(`/users/${userId}/posts`, { params }),
    show:      (id)           => client.get(`/posts/${id}`),
    update:    (id, data)     => client.put(`/posts/${id}`, data),
    delete:    (id)           => client.delete(`/posts/${id}`),

    // Create a post with optional images/PDFs (multipart). onUploadProgress is
    // an axios progress callback receiving the native ProgressEvent.
    create: ({ content = '', files = [] }, onUploadProgress) => {
        const form = new FormData();
        if (content) form.append('content', content);
        files.forEach((file) => form.append('attachments[]', file));
        return client.post('/posts', form, {
            headers: { 'Content-Type': 'multipart/form-data' },
            onUploadProgress,
        });
    },

    // Comments
    comments:      (postId, params)  => client.get(`/posts/${postId}/comments`, { params }),
    addComment:    (postId, comment) => client.post(`/posts/${postId}/comments`, { comment }),
    updateComment: (commentId, comment) => client.put(`/comments/${commentId}`, { comment }),
    deleteComment: (commentId)       => client.delete(`/comments/${commentId}`),
};
