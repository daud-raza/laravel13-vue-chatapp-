import client from './client.js';

export const authApi = {
    register:       (data)   => client.post('/auth/register', data),
    login:          (data)   => client.post('/auth/login', data),
    logout:         ()       => client.post('/auth/logout'),
    me:             ()       => client.get('/auth/me'),
    updateProfile:  (data)   => client.put('/auth/profile', data),
    uploadAvatar:   (formData) => client.post('/auth/avatar', formData, {
        headers: { 'Content-Type': 'multipart/form-data' },
    }),
    changePassword: (data)   => client.put('/auth/password', data),
};
