import { ref } from 'vue';
import { statusesApi } from '@/api/statuses.js';

/**
 * Open the fullscreen StatusViewer for a single user when their avatar is
 * clicked. Fetches that user's active statuses on demand; exposes a `groups`
 * array shaped exactly like the StatusBar feed groups (so StatusViewer can be
 * reused as-is). Returns whether any statuses were found, so callers can fall
 * back to other behavior (e.g. navigate to the profile) when there are none.
 */
export function useUserStatusViewer() {
  const viewerOpen = ref(false);
  const groups     = ref([]);
  const loading    = ref(false);

  // Returns true if the viewer was opened (user has active statuses).
  async function openForUser(userId) {
    if (loading.value) return false;
    loading.value = true;
    try {
      const { data } = await statusesApi.userStatuses(userId);
      const statuses = data.data || [];
      if (statuses.length === 0) return false;
      groups.value = [{
        user: data.user,
        is_own: false,
        has_unseen: statuses.some(s => !s.seen),
        statuses,
      }];
      viewerOpen.value = true;
      return true;
    } catch {
      // 403 (not allowed) / network — treat as "no viewer".
      return false;
    } finally {
      loading.value = false;
    }
  }

  function close() {
    viewerOpen.value = false;
    groups.value = [];
  }

  return { viewerOpen, groups, loading, openForUser, close };
}
