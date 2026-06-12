import client from './client.js';

export const groupsApi = {
    list:   (params) => client.get('/groups', { params }),
    show:   (id)     => client.get(`/groups/${id}`),

    // Create accepts a FormData (name, description, photo, member_ids[]).
    create: (formData) => client.post('/groups', formData, {
        headers: { 'Content-Type': 'multipart/form-data' },
    }),

    update: (id, data) => client.put(`/groups/${id}`, data),
    delete: (id)       => client.delete(`/groups/${id}`),

    addMembers:    (id, memberIds) => client.post(`/groups/${id}/members`, { member_ids: memberIds }),
    removeMembers: (id, memberIds) => client.delete(`/groups/${id}/members`, { data: { member_ids: memberIds } }),

    uploadPhoto: (id, formData) => client.post(`/groups/${id}/photo`, formData, {
        headers: { 'Content-Type': 'multipart/form-data' },
    }),
    deletePhoto: (id) => client.delete(`/groups/${id}/photo`),
};
