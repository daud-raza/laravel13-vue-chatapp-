import axios from 'axios';
import Echo from 'laravel-echo';
import Pusher from 'pusher-js';

// ─── Axios ────────────────────────────────────────────────────────────────────
window.axios = axios;
axios.defaults.baseURL = import.meta.env.VITE_APP_URL || 'http://localhost:8000';
axios.defaults.withCredentials = true;
axios.defaults.withXSRFToken = true;
axios.defaults.headers.common['Accept'] = 'application/json';
axios.defaults.headers.common['X-Requested-With'] = 'XMLHttpRequest';

// ─── Laravel Echo / Reverb ────────────────────────────────────────────────────
window.Pusher = Pusher;

window.Echo = new Echo({
    broadcaster: 'reverb',
    key:         import.meta.env.VITE_REVERB_APP_KEY,
    wsHost:      import.meta.env.VITE_REVERB_HOST,
    wsPort:      import.meta.env.VITE_REVERB_PORT ?? 8080,
    wssPort:     import.meta.env.VITE_REVERB_PORT ?? 443,
    forceTLS:    (import.meta.env.VITE_REVERB_SCHEME ?? 'http') === 'https',
    enabledTransports: ['ws', 'wss'],
    authorizer: (channel) => ({
        authorize: (socketId, callback) => {
            const token = localStorage.getItem('auth_token') ?? '';
            const appUrl = import.meta.env.VITE_APP_URL || 'http://localhost:8000';
            fetch(`${appUrl}/api/broadcasting/auth`, {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                    'Accept': 'application/json',
                    'Authorization': `Bearer ${token}`,
                    'X-Socket-ID': socketId,
                },
                body: JSON.stringify({ socket_id: socketId, channel_name: channel.name }),
            })
                .then(res => res.json())
                .then(data => callback(null, data))
                .catch(err => callback(err, null));
        },
    }),
});
