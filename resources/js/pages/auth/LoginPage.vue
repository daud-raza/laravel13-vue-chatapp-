<template>
  <div class="min-h-screen flex items-center justify-center bg-gradient-to-br from-blue-50 to-indigo-100 px-4">
    <div class="w-full max-w-md">
      <div class="bg-white rounded-2xl shadow-xl p-8">
        <!-- Logo -->
        <div class="text-center mb-8">
          <h1 class="text-3xl font-bold text-blue-600 mb-2">ChatApp</h1>
          <p class="text-gray-500 text-sm">Sign in to continue</p>
        </div>

        <form @submit.prevent="handleLogin" class="space-y-5">
          <BaseInput
            v-model="form.email"
            label="Email address"
            type="email"
            placeholder="you@example.com"
            :error="errors.email"
            autocomplete="email"
          />
          <BaseInput
            v-model="form.password"
            label="Password"
            type="password"
            placeholder="••••••••"
            :error="errors.password"
            autocomplete="current-password"
          />

          <div v-if="generalError" class="p-3 bg-red-50 border border-red-200 rounded-lg text-sm text-red-700">
            {{ generalError }}
          </div>

          <BaseButton type="submit" class="w-full" :loading="loading">
            Sign in
          </BaseButton>
        </form>

        <p class="mt-6 text-center text-sm text-gray-500">
          Don't have an account?
          <RouterLink to="/register" class="font-medium text-blue-600 hover:text-blue-700">Create one</RouterLink>
        </p>
      </div>
    </div>
  </div>
</template>

<script setup>
import { reactive, ref } from 'vue';
import { useRouter, RouterLink } from 'vue-router';
import { useAuthStore } from '@/stores/auth.js';
import BaseInput  from '@/components/ui/BaseInput.vue';
import BaseButton from '@/components/ui/BaseButton.vue';

const router    = useRouter();
const authStore = useAuthStore();

const form = reactive({ email: '', password: '' });
const errors = reactive({ email: '', password: '' });
const generalError = ref('');
const loading = ref(false);

async function handleLogin() {
  errors.email = '';
  errors.password = '';
  generalError.value = '';
  loading.value = true;

  try {
    await authStore.login(form);
    const redirect = new URLSearchParams(window.location.search).get('redirect');
    router.push(redirect || '/chat');
  } catch (err) {
    if (err.response?.status === 422) {
      const e = err.response.data.errors || {};
      errors.email    = e.email?.[0] || '';
      errors.password = e.password?.[0] || '';
    } else {
      generalError.value = err.response?.data?.message || 'Login failed. Please try again.';
    }
  } finally {
    loading.value = false;
  }
}
</script>
