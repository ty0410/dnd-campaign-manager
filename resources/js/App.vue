<template>
    <div class="app-shell">
        <header class="app-header">
            <RouterLink class="brand" to="/"><span class="brand-mark"><AppIcon name="cauldron" /></span><span class="brand-name">Gestor de Tasha para todo</span></RouterLink>
            <nav v-if="isAuthenticated" class="main-nav" aria-label="Menú principal">
                <RouterLink to="/characters">Mis personajes</RouterLink>
                <RouterLink to="/campaigns">Mis campañas</RouterLink>
                <RouterLink to="/other-campaigns">Otras campañas</RouterLink>
                <RouterLink to="/reglas">API</RouterLink>
                <RouterLink to="/friends" class="nav-friends">Amigos<span v-if="friendRequests" class="nav-badge" :aria-label="`${friendRequests} solicitudes de amistad pendientes`">{{ friendRequests }}</span></RouterLink>
                <RouterLink v-if="isAdmin" to="/admin" class="admin-link">Administración</RouterLink>
                <RouterLink v-if="currentUser" to="/profile" class="nav-profile" :aria-label="`Mi perfil (${currentUser.username || currentUser.name})`" title="Mi perfil">
                    <UserAvatar :user="currentUser" size="sm" />
                </RouterLink>
                <button type="button" class="secondary-button logout-button" @click="handleLogout">Cerrar sesión</button>
            </nav>
            <nav v-else class="main-nav" aria-label="Menú de acceso">
                <RouterLink to="/login">Iniciar sesión</RouterLink>
                <RouterLink to="/register">Registrarse</RouterLink>
            </nav>
        </header>
        <main class="page-content">
            <RouterView v-slot="{ Component, route: currentRoute }">
                <Transition name="page" mode="out-in">
                    <component :is="Component" :key="currentRoute.path" />
                </Transition>
            </RouterView>
        </main>
        <FeedbackHost />
        <DiceRoller />
        <DiceTray v-if="isAuthenticated" />
    </div>
</template>

<script setup>
import { ref, computed, onMounted, onBeforeUnmount } from 'vue';
import { RouterLink, RouterView, useRouter } from 'vue-router';
import DiceRoller from './components/DiceRoller.vue';
import DiceTray from './components/DiceTray.vue';
import UserAvatar from './components/UserAvatar.vue';
import AppIcon from './components/AppIcon.vue';
import FeedbackHost from './components/FeedbackHost.vue';
import api from './services/api';
import { notify } from './services/feedback';
import { getToken, logout, getCurrentUser, removeToken, isAdminUser } from './services/auth';

const router = useRouter();
const isAuthenticated = ref(!!getToken());

const currentUser = ref(null);
const isAdmin = computed(() => isAuthenticated.value && isAdminUser(currentUser.value));

// Solicitudes de amistad pendientes: insignia en el menú y aviso al llegar una nueva.
const friendRequests = ref(0);
let previousKnown = null;
let friendTimer = null;

const refreshFriendRequests = async () => {
    if (!getToken()) {
        friendRequests.value = 0;
        previousKnown = null;
        return;
    }
    try {
        const { data } = await api.get('/friends/summary');
        const count = Number(data.incoming) || 0;
        if (previousKnown !== null && count > previousKnown) {
            notify(count - previousKnown === 1 ? 'Tienes una nueva solicitud de amistad.' : 'Tienes nuevas solicitudes de amistad.', 'info');
        }
        previousKnown = count;
        friendRequests.value = count;
    } catch { /* se reintenta en el siguiente ciclo */ }
};

const updateAuthentication = async () => {
    isAuthenticated.value = !!getToken();

    if (!isAuthenticated.value) {
        currentUser.value = null;
        friendRequests.value = 0;
        previousKnown = null;
        return;
    }
    refreshFriendRequests();

    try {
        currentUser.value = await getCurrentUser();
    } catch {
        currentUser.value = null;
    }
};

onMounted(async () => {
    window.addEventListener('auth-changed', updateAuthentication);
    window.addEventListener('friends-changed', refreshFriendRequests);
    window.addEventListener('focus', refreshFriendRequests);
    friendTimer = setInterval(refreshFriendRequests, 60000);
    if (isAuthenticated.value) {
        refreshFriendRequests();
        try {
            currentUser.value = await getCurrentUser();
        } catch {
            removeToken();
            updateAuthentication();
            router.replace('/login');
        }
    }
});

onBeforeUnmount(() => {
    window.removeEventListener('auth-changed', updateAuthentication);
    window.removeEventListener('friends-changed', refreshFriendRequests);
    window.removeEventListener('focus', refreshFriendRequests);
    clearInterval(friendTimer);
});

const handleLogout = async () => {
    try {
        await logout();
    } finally {
        updateAuthentication();
        window.dispatchEvent(new Event('auth-changed'));
        router.push('/login');
    }
};
</script>
