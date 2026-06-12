import axios from 'axios';

const client = axios.create({
    baseURL: (import.meta.env.VITE_APP_URL || 'http://localhost:8000') + '/api',
    withCredentials: true,
    headers: {
        Accept: 'application/json',
        'Content-Type': 'application/json',
    },
});

// Attach token from localStorage before every request
client.interceptors.request.use((config) => {
    const token = localStorage.getItem('auth_token');
    if (token) {
        config.headers.Authorization = `Bearer ${token}`;
    }
    // Attach Echo's socket ID so the backend's ->toOthers() can exclude
    // the sender from its own broadcasts (typing, messages, read receipts).
    const socketId = window.Echo?.socketId();
    if (socketId) {
        config.headers['X-Socket-ID'] = socketId;
    }
    return config;
});

// Intercept 401 — clear auth and redirect to login
client.interceptors.response.use(
    (response) => response,
    async (error) => {
        if (error.response?.status === 401) {
            localStorage.removeItem('auth_token');
            window.location.href = '/login';
        }
        return Promise.reject(error);
    }
);

export default client;
