import './bootstrap.js';
import '../css/app.css';
import { createApp } from 'vue';
import { createPinia } from 'pinia';
import router from './router/index.js';
import App from './App.vue';
import { useAuthStore } from '@/stores/auth.js';

const app = createApp(App);
const pinia = createPinia();

app.use(pinia);

// Restore the authenticated user from the persisted token before the router
// resolves the first route, so a hard refresh on a protected page doesn't
// bounce to /login. An invalid token is cleared by fetchUser's failure path.
const authStore = useAuthStore();

async function bootstrap() {
    if (authStore.token) {
        await authStore.fetchUser().catch(() => authStore.clear());
    }
    app.use(router);
    await router.isReady();
    app.mount('#app');
}

bootstrap();
