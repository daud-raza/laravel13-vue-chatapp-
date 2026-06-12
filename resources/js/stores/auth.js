import { defineStore } from 'pinia';
import { ref, computed } from 'vue';
import { authApi } from '@/api/auth.js';

export const useAuthStore = defineStore('auth', () => {
    const user  = ref(null);
    const token = ref(localStorage.getItem('auth_token'));

    // Token is the source of truth that survives a page refresh. The user
    // object is hydrated asynchronously (fetchUser), so basing auth on the
    // token alone prevents the router guard from bouncing to /login during
    // that hydration window. An invalid/expired token is caught by the 401
    // interceptor, which clears it.
    const isAuthenticated = computed(() => !!token.value);

    function setToken(t) {
        token.value = t;
        localStorage.setItem('auth_token', t);
        // Update Echo auth header
        if (window.Echo) {
            window.Echo.options.auth.headers.Authorization = `Bearer ${t}`;
        }
    }

    function clear() {
        user.value  = null;
        token.value = null;
        localStorage.removeItem('auth_token');
    }

    async function register(data) {
        const { data: res } = await authApi.register(data);
        setToken(res.token);
        user.value = res.user;
        return res;
    }

    async function login(credentials) {
        const { data: res } = await authApi.login(credentials);
        setToken(res.token);
        user.value = res.user;
        return res;
    }

    async function logout() {
        await authApi.logout().catch(() => {});
        clear();
    }

    async function fetchUser() {
        const { data: res } = await authApi.me();
        user.value = res.user;
        return res.user;
    }

    async function updateProfile(data) {
        const { data: res } = await authApi.updateProfile(data);
        user.value = res.user;
        return res.user;
    }

    async function uploadAvatar(formData) {
        const { data: res } = await authApi.uploadAvatar(formData);
        user.value = res.user;
        return res;
    }

    async function changePassword(data) {
        await authApi.changePassword(data);
    }

    return {
        user,
        token,
        isAuthenticated,
        register,
        login,
        logout,
        fetchUser,
        updateProfile,
        uploadAvatar,
        changePassword,
        clear,
    };
});
