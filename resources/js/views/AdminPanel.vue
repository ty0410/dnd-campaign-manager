<template>
    <main class="admin-page">
        <header class="page-header">
            <h1>Administración</h1>
        </header>

        <div class="tab-bar admin-tabs" role="tablist" aria-label="Secciones de administración">
            <button v-for="entry in tabs" :key="entry.key" type="button" role="tab" class="tab" :class="{ 'is-active': tab === entry.key }" :aria-selected="tab === entry.key" @click="setTab(entry.key)">
                <AppIcon :name="entry.icon" /> {{ entry.label }}
            </button>
        </div>

        <AdminUsers v-if="tab === 'users'" />
        <AdminCharacters v-else-if="tab === 'characters'" />
        <AdminCampaigns v-else-if="tab === 'campaigns'" />
        <AdminAdmins v-else />
    </main>
</template>

<script setup>
import { ref } from 'vue';
import { useRoute, useRouter } from 'vue-router';
import AppIcon from '../components/AppIcon.vue';
import AdminUsers from '../components/AdminUsers.vue';
import AdminCharacters from '../components/AdminCharacters.vue';
import AdminCampaigns from '../components/AdminCampaigns.vue';
import AdminAdmins from '../components/AdminAdmins.vue';

const tabs = [
    { key: 'users', label: 'Usuarios', icon: 'users' },
    { key: 'characters', label: 'Personajes', icon: 'npc' },
    { key: 'campaigns', label: 'Campañas', icon: 'flag' },
    { key: 'admins', label: 'Administradores', icon: 'shield' },
];

const route = useRoute();
const router = useRouter();

// La pestaña activa viaja en la URL (?tab=...) para poder enlazarla desde el dashboard.
const tab = ref(tabs.some((entry) => entry.key === route.query.tab) ? route.query.tab : 'users');

function setTab(key) {
    tab.value = key;
    router.replace({ query: { ...route.query, tab: key } });
}
</script>
