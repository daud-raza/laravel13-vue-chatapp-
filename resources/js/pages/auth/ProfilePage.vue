<template>
  <div class="h-full overflow-y-auto p-6">
    <div class="max-w-2xl mx-auto space-y-6">
      <h1 class="text-2xl font-bold text-gray-900">My Profile</h1>

      <!-- Avatar Section -->
      <div class="bg-white rounded-xl shadow-sm p-6">
        <h2 class="text-lg font-semibold text-gray-800 mb-4">Profile Picture</h2>
        <div class="flex items-center gap-6">
          <UserAvatar :user="authStore.user" size="xl" />
          <div>
            <label
              for="avatar-upload"
              class="cursor-pointer inline-flex items-center px-4 py-2 bg-blue-600 text-white rounded-lg text-sm font-medium hover:bg-blue-700 transition-colors"
            >
              Change photo
            </label>
            <input
              id="avatar-upload"
              type="file"
              accept="image/jpeg,image/png,image/webp"
              class="hidden"
              @change="handleAvatarChange"
            />
            <p class="mt-1 text-xs text-gray-400">JPEG, PNG or WebP · max 2 MB</p>
          </div>
        </div>
        <div v-if="avatarError" class="mt-2 text-sm text-red-600">{{ avatarError }}</div>
      </div>

      <!-- Profile Info -->
      <div class="bg-white rounded-xl shadow-sm p-6">
        <h2 class="text-lg font-semibold text-gray-800 mb-4">Profile Information</h2>
        <form @submit.prevent="handleUpdateProfile" class="space-y-4">
          <BaseInput v-model="profileForm.name" label="Full name" :error="profileErrors.name" />
          <BaseInput v-model="profileForm.username" label="Username" :error="profileErrors.username" />
          <div>
            <label class="block text-sm font-medium text-gray-700 mb-1">Bio</label>
            <textarea
              v-model="profileForm.bio"
              rows="3"
              placeholder="Tell people a bit about yourself..."
              class="w-full px-3 py-2 border border-gray-300 rounded-lg text-sm focus:outline-none focus:ring-2 focus:ring-blue-500"
            />
          </div>
          <div v-if="profileSuccess" class="p-3 bg-green-50 border border-green-200 rounded-lg text-sm text-green-700">
            {{ profileSuccess }}
          </div>
          <BaseButton type="submit" :loading="profileLoading">Save changes</BaseButton>
        </form>
      </div>

      <!-- Chat Wallpaper -->
      <div class="bg-white rounded-xl shadow-sm p-6">
        <h2 class="text-lg font-semibold text-gray-800 mb-1">Chat Wallpaper</h2>
        <p class="text-sm text-gray-500 mb-4">
          Set a wallpaper per chat — open any conversation and tap the
          <span class="inline-block align-middle">🖼️</span> icon in the header. Message colors adjust automatically. Available styles:
        </p>
        <div class="grid grid-cols-4 sm:grid-cols-7 gap-2">
          <div
            v-for="wp in wallpaperStore.catalog"
            :key="wp.key"
            class="aspect-[3/4] rounded-lg border border-gray-200 overflow-hidden relative"
            :style="{ background: wp.css }"
            :title="wp.label"
          >
            <span class="absolute bottom-0.5 left-0 right-0 text-[9px] font-medium text-center text-white drop-shadow">{{ wp.label }}</span>
          </div>
        </div>
        <p class="mt-3 text-xs text-gray-400">…plus your own uploaded image (JPEG, PNG or WebP · max 5 MB).</p>
      </div>

      <!-- Security Links -->
      <div class="bg-white rounded-xl shadow-sm p-6">
        <h2 class="text-lg font-semibold text-gray-800 mb-4">Security</h2>
        <RouterLink to="/profile/password" class="inline-flex items-center text-sm text-blue-600 hover:text-blue-700 font-medium">
          Change password →
        </RouterLink>
      </div>
    </div>
  </div>
</template>

<script setup>
import { reactive, ref, onMounted } from 'vue';
import { RouterLink } from 'vue-router';
import { useAuthStore } from '@/stores/auth.js';
import { useWallpaperStore } from '@/stores/wallpaper.js';
import UserAvatar from '@/components/ui/UserAvatar.vue';
import BaseInput  from '@/components/ui/BaseInput.vue';
import BaseButton from '@/components/ui/BaseButton.vue';

const authStore = useAuthStore();
const wallpaperStore = useWallpaperStore();

const profileForm = reactive({ name: '', username: '', bio: '' });
const profileErrors = reactive({ name: '', username: '' });
const profileLoading = ref(false);
const profileSuccess = ref('');
const avatarError = ref('');

onMounted(() => {
  profileForm.name     = authStore.user?.name     || '';
  profileForm.username = authStore.user?.username || '';
  profileForm.bio      = authStore.user?.bio      || '';
});

async function handleUpdateProfile() {
  Object.keys(profileErrors).forEach(k => (profileErrors[k] = ''));
  profileSuccess.value = '';
  profileLoading.value = true;

  try {
    await authStore.updateProfile(profileForm);
    profileSuccess.value = 'Profile updated successfully!';
  } catch (err) {
    if (err.response?.status === 422) {
      const e = err.response.data.errors || {};
      Object.keys(e).forEach(k => { if (profileErrors[k] !== undefined) profileErrors[k] = e[k][0]; });
    }
  } finally {
    profileLoading.value = false;
  }
}

async function handleAvatarChange(event) {
  const file = event.target.files?.[0];
  if (!file) return;

  if (file.size > 2 * 1024 * 1024) {
    avatarError.value = 'Image must be smaller than 2 MB.';
    return;
  }

  avatarError.value = '';
  const formData = new FormData();
  formData.append('avatar', file);

  try {
    await authStore.uploadAvatar(formData);
  } catch (err) {
    avatarError.value = err.response?.data?.message || 'Upload failed.';
  }
}
</script>
