<template>
  <div class="min-h-screen flex items-center justify-center bg-gradient-to-br from-blue-50 to-indigo-100 px-4 py-8">
    <div class="w-full max-w-md">
      <div class="bg-white rounded-2xl shadow-xl p-8">
        <div class="text-center mb-8">
          <h1 class="text-3xl font-bold text-blue-600 mb-2">ChatApp</h1>
          <p class="text-gray-500 text-sm">Create your account</p>
        </div>

        <form @submit.prevent="handleRegister" class="space-y-4">
          <BaseInput
            v-model="form.name"
            label="Full name"
            placeholder="John Doe"
            :error="errors.name"
          />
          <BaseInput
            v-model="form.username"
            label="Username"
            placeholder="johndoe"
            :error="errors.username"
          />
          <BaseInput
            v-model="form.email"
            label="Email address"
            type="email"
            placeholder="john@example.com"
            :error="errors.email"
          />
          <BaseInput
            v-model="form.password"
            label="Password"
            type="password"
            placeholder="Min. 8 characters"
            :error="errors.password"
          />
          <BaseInput
            v-model="form.password_confirmation"
            label="Confirm password"
            type="password"
            placeholder="Repeat password"
            :error="errors.password_confirmation"
          />

          <div v-if="generalError" class="p-3 bg-red-50 border border-red-200 rounded-lg text-sm text-red-700">
            {{ generalError }}
          </div>

          <BaseButton type="submit" class="w-full" :loading="loading">
            Create account
          </BaseButton>
        </form>

        <p class="mt-6 text-center text-sm text-gray-500">
          Already have an account?
          <RouterLink to="/login" class="font-medium text-blue-600 hover:text-blue-700">Sign in</RouterLink>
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

const form = reactive({
  name: '', username: '', email: '',
  password: '', password_confirmation: '',
});
const errors = reactive({
  name: '', username: '', email: '',
  password: '', password_confirmation: '',
});
const generalError = ref('');
const loading = ref(false);

async function handleRegister() {
  Object.keys(errors).forEach(k => (errors[k] = ''));
  generalError.value = '';
  loading.value = true;

  try {
    await authStore.register(form);
    router.push('/chat');
  } catch (err) {
    if (err.response?.status === 422) {
      const e = err.response.data.errors || {};
      Object.keys(e).forEach(k => { if (errors[k] !== undefined) errors[k] = e[k][0]; });
    } else {
      generalError.value = err.response?.data?.message || 'Registration failed.';
    }
  } finally {
    loading.value = false;
  }
}
</script>
