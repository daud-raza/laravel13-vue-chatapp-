import client from './client.js';

export const requestsApi = {
    incoming: (params) => client.get('/follow-requests', { params }),
    outgoing: (params) => client.get('/follow-requests/outgoing', { params }),
    count:    ()       => client.get('/follow-requests/count'),
    accept:   (id)     => client.post(`/follow-requests/${id}/accept`),
    reject:   (id)     => client.post(`/follow-requests/${id}/reject`),
};
