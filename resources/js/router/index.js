import { createRouter, createWebHistory } from 'vue-router';
import { useAuthStore } from '@/stores/auth.js';

const routes = [
    // ─── Auth (public, redirect if already logged in) ──────────────────────
    {
        path: '/login',
        name: 'login',
        component: () => import('@/pages/auth/LoginPage.vue'),
        meta: { guest: true },
    },
    {
        path: '/register',
        name: 'register',
        component: () => import('@/pages/auth/RegisterPage.vue'),
        meta: { guest: true },
    },

    // ─── App shell (protected) ─────────────────────────────────────────────
    {
        path: '/',
        component: () => import('@/components/layout/AppLayout.vue'),
        meta: { requiresAuth: true },
        children: [
            {
                path: '',
                redirect: '/chat',
            },
            // Chat
            {
                path: 'chat',
                name: 'chat',
                component: () => import('@/pages/chat/ChatPage.vue'),
            },
            {
                path: 'chat/:conversationId',
                name: 'chat.conversation',
                component: () => import('@/pages/chat/ChatPage.vue'),
                props: route => ({ conversationId: Number(route.params.conversationId) }),
            },

            // Users
            {
                path: 'users',
                name: 'users',
                component: () => import('@/pages/users/UserListPage.vue'),
            },
            {
                path: 'following',
                name: 'following',
                component: () => import('@/pages/users/MyFollowingPage.vue'),
            },
            {
                path: 'requests',
                name: 'requests',
                component: () => import('@/pages/users/RequestsPage.vue'),
            },
            {
                path: 'groups',
                name: 'groups',
                component: () => import('@/pages/groups/GroupsPage.vue'),
            },
            {
                path: 'posts',
                name: 'posts',
                component: () => import('@/pages/posts/PostsPage.vue'),
            },
            {
                path: 'post/:token/share',
                name: 'post.shared',
                component: () => import('@/pages/posts/SharedPostPage.vue'),
                props: route => ({ token: String(route.params.token) }),
            },
            {
                path: 'users/:id',
                name: 'users.show',
                component: () => import('@/pages/users/UserProfilePage.vue'),
                props: route => ({ userId: Number(route.params.id) }),
            },
            {
                path: 'users/:id/followers',
                name: 'users.followers',
                component: () => import('@/pages/users/FollowersPage.vue'),
                props: route => ({ userId: Number(route.params.id) }),
            },
            {
                path: 'users/:id/following',
                name: 'users.following',
                component: () => import('@/pages/users/FollowingPage.vue'),
                props: route => ({ userId: Number(route.params.id) }),
            },

            // Profile
            {
                path: 'profile',
                name: 'profile',
                component: () => import('@/pages/auth/ProfilePage.vue'),
            },
            {
                path: 'profile/password',
                name: 'profile.password',
                component: () => import('@/pages/auth/ChangePasswordPage.vue'),
            },
        ],
    },

    // 404 fallback
    {
        path: '/:pathMatch(.*)*',
        redirect: '/',
    },
];

const router = createRouter({
    history: createWebHistory(),
    routes,
    scrollBehavior: () => ({ top: 0 }),
});

// ─── Navigation Guards ──────────────────────────────────────────────────────
router.beforeEach((to) => {
    const authStore = useAuthStore();

    if (to.meta.requiresAuth && !authStore.isAuthenticated) {
        return { name: 'login', query: { redirect: to.fullPath } };
    }

    if (to.meta.guest && authStore.isAuthenticated) {
        return { name: 'chat' };
    }
});

export default router;
