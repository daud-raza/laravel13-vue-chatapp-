import client from './client.js';

export const usersApi = {
    list:       (params)  => client.get('/users', { params }),
    show:       (id)      => client.get(`/users/${id}`),
    follow:     (id)      => client.post(`/users/${id}/follow`),
    unfollow:   (id)      => client.delete(`/users/${id}/follow`),
    followers:  (id, params) => client.get(`/users/${id}/followers`, { params }),
    following:  (id, params) => client.get(`/users/${id}/following`, { params }),
    myFollowing: (params)    => client.get('/users/me/following', { params }),
    block:      (id)      => client.post(`/users/${id}/block`),
    unblock:    (id)      => client.delete(`/users/${id}/block`),
};
