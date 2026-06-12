<template>
  <div class="h-full overflow-y-auto p-6">
    <div class="max-w-md mx-auto">
      <h1 class="text-2xl font-bold text-gray-900 mb-6">Change Password</h1>

      <div class="bg-white rounded-xl shadow-sm p-6">
        <form @submit.prevent="handleChange" class="space-y-4">
          <BaseInput
            v-model="form.current_password"
            label="Current password"
            type="password"
            placeholder="••••••••"
            :error="errors.current_password"
          />
          <BaseInput
            v-model="form.password"
            label="New password"
            type="password"
            placeholder="Min. 8 characters"
            :error="errors.password"
          />
          <BaseInput
            v-model="form.password_confirmation"
            label="Confirm new password"
            type="password"
            placeholder="Repeat new password"
            :error="errors.password_confirmation"
          />

          <div v-if="success" class="p-3 bg-green-50 border border-green-200 rounded-lg text-sm text-green-700">
            {{ success }}
          </div>
          <div v-if="generalError" class="p-3 bg-red-50 border border-red-200 rounded-lg text-sm text-red-700">
            {{ generalError }}
          </div>

          <div class="flex gap-3">
            <BaseButton type="submit" :loading="loading">Update password</BaseButton>
            <RouterLink to="/profile">
              <BaseButton variant="secondary">Cancel</BaseButton>
            </RouterLink>
          </div>
        </form>
      </div>
    </div>
  </div>
</template>

<script setup>
import { reactive, ref } from 'vue';
import { RouterLink } from 'vue-router';
import { useAuthStore } from '@/stores/auth.js';
import BaseInput  from '@/components/ui/BaseInput.vue';
import BaseButton from '@/components/ui/BaseButton.vue';

const authStore = useAuthStore();

const form = reactive({ current_password: '', password: '', password_confirmation: '' });
const errors = reactive({ current_password: '', password: '', password_confirmation: '' });
const success = ref('');
const generalError = ref('');
const loading = ref(false);

async function handleChange() {
  Object.keys(errors).forEach(k => (errors[k] = ''));
  success.value = '';
  generalError.value = '';
  loading.value = true;

  try {
    await authStore.changePassword(form);
    success.value = 'Password changed successfully!';
    Object.keys(form).forEach(k => (form[k] = ''));
  } catch (err) {
    if (err.response?.status === 422) {
      const e = err.response.data.errors || {};
      Object.keys(e).forEach(k => { if (errors[k] !== undefined) errors[k] = e[k][0]; });
    } else {
      generalError.value = err.response?.data?.message || 'Failed to change password.';
    }
  } finally {
    loading.value = false;
  }
}
</script>
