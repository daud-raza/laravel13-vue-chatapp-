import { defineStore } from 'pinia';
import { ref } from 'vue';
import { groupsApi } from '@/api/groups.js';

export const useGroupsStore = defineStore('groups', () => {
    const groups       = ref([]);        // list for the Groups tab
    const pagination   = ref(null);
    const loading      = ref(false);
    const activeGroup  = ref(null);      // detailed group (Group Info screen)

    async function fetchGroups(params = {}, { append = false } = {}) {
        loading.value = true;
        try {
            const { data } = await groupsApi.list(params);
            groups.value     = append ? [...groups.value, ...data.data] : data.data;
            pagination.value = data.meta;
            return data;
        } finally {
            loading.value = false;
        }
    }

    async function loadMore(search = '') {
        const p = pagination.value;
        if (!p || p.current_page >= p.last_page || loading.value) return;
        await fetchGroups({ search, page: p.current_page + 1 }, { append: true });
    }

    async function fetchGroup(id) {
        const { data } = await groupsApi.show(id);
        activeGroup.value = data.group;
        return data.group;
    }

    async function createGroup(formData) {
        const { data } = await groupsApi.create(formData);
        // Prepend to the list optimistically.
        groups.value.unshift(data.group);
        return data.group;
    }

    async function updateGroup(id, payload) {
        const { data } = await groupsApi.update(id, payload);
        applyGroup(data.group);
        return data.group;
    }

    async function uploadPhoto(id, file) {
        const form = new FormData();
        form.append('photo', file);
        const { data } = await groupsApi.uploadPhoto(id, form);
        applyGroup(data.group);
        return data.group;
    }

    async function deletePhoto(id) {
        const { data } = await groupsApi.deletePhoto(id);
        applyGroup(data.group);
        return data.group;
    }

    async function addMembers(id, memberIds) {
        const { data } = await groupsApi.addMembers(id, memberIds);
        applyGroup(data.group);
        return data;
    }

    async function removeMembers(id, memberIds) {
        const { data } = await groupsApi.removeMembers(id, memberIds);
        applyGroup(data.group);
        return data;
    }

    async function deleteGroup(id) {
        await groupsApi.delete(id);
        groups.value = groups.value.filter(g => g.id !== id);
        if (activeGroup.value?.id === id) activeGroup.value = null;
    }

    // Sync a fresh group object into both the active view and the list.
    function applyGroup(group) {
        if (activeGroup.value?.id === group.id) activeGroup.value = group;
        const idx = groups.value.findIndex(g => g.id === group.id);
        if (idx !== -1) {
            groups.value[idx] = {
                ...groups.value[idx],
                name:          group.name,
                description:   group.description,
                avatar_url:    group.avatar_url,
                members_count: group.members_count,
            };
        }
    }

    return {
        groups, pagination, loading, activeGroup,
        fetchGroups, loadMore, fetchGroup, createGroup, updateGroup,
        uploadPhoto, deletePhoto, addMembers, removeMembers, deleteGroup,
    };
});
