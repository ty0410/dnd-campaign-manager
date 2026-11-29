<template>
    <section class="dashboard-page">
        <BackgroundMedia />
        <header class="dash-hero">
            <div class="dash-hero-copy">
                <p class="dash-greeting">{{ isAdmin ? 'Gestión' : greeting }}</p>
                <h1>{{ user?.name || 'Dashboard' }}</h1>
            </div>
            <div v-if="!isAdmin" class="dash-actions">
                <RouterLink class="primary-button" to="/characters/create"><AppIcon name="plus" /> Nuevo personaje</RouterLink>
                <RouterLink class="secondary-button" to="/campaigns"><AppIcon name="crown" /> Mis campañas</RouterLink>
            </div>
        </header>

        <!-- Administradores: estado de la comunidad y accesos a la gestión -->
        <template v-if="isAdmin">
            <p v-if="statsError" class="error-message" role="alert">{{ statsError }}</p>

            <div class="bento stagger">
                <RouterLink v-for="card in adminCards" :key="card.title" class="bento-tile" :class="`tone-${card.tone}`" :to="card.to">
                    <AppIcon :name="card.icon" />
                    <h3>{{ card.title }}</h3>
                    <p>{{ card.text }}</p>
                </RouterLink>
            </div>

            <div class="admin-recent">
                <section class="panel">
                    <header class="panel-heading"><h2><AppIcon name="npc" /> Últimos personajes</h2></header>
                    <ul v-if="stats?.recent_characters?.length" class="admin-detail-list recent-list">
                        <li v-for="character in stats.recent_characters" :key="character.id"><strong>{{ character.name }}</strong><small> · nivel {{ character.level }} · @{{ character.user?.username || character.user?.name }}</small></li>
                    </ul>
                    <p v-else class="empty-hint">Sin actividad.</p>
                </section>
                <section class="panel">
                    <header class="panel-heading"><h2><AppIcon name="flag" /> Últimas campañas</h2></header>
                    <ul v-if="stats?.recent_campaigns?.length" class="admin-detail-list recent-list">
                        <li v-for="campaign in stats.recent_campaigns" :key="campaign.id"><strong>{{ campaign.name }}</strong><small> · @{{ campaign.master?.username || campaign.master?.name }}</small></li>
                    </ul>
                    <p v-else class="empty-hint">Sin actividad.</p>
                </section>
            </div>

            <h2 class="dashboard-heading">Mi cuenta</h2>
        </template>

        <div class="dash-row">
            <section class="panel dash-panel">
                <header class="panel-heading"><h2><AppIcon name="npc" /> Mis personajes</h2><RouterLink to="/characters">Ver todos</RouterLink></header>
                <ul v-if="recentCharacters.length" class="dash-chars">
                    <li v-for="character in recentCharacters" :key="character.id">
                        <RouterLink class="dash-char" :to="`/characters/${character.id}`">
                            <span class="dash-char-portrait">
                                <img v-if="character.image_url" :src="character.image_url" :alt="`Retrato de ${character.name}`" loading="lazy">
                                <template v-else>{{ character.name.slice(0, 1).toUpperCase() }}</template>
                            </span>
                            <strong>{{ character.name }}</strong>
                            <small>{{ [character.race, `Nivel ${character.level}`].filter(Boolean).join(' · ') }}</small>
                        </RouterLink>
                    </li>
                </ul>
                <p v-else class="empty-hint">Aún no tienes personajes. <RouterLink to="/characters/create">Crea el primero</RouterLink>.</p>
            </section>

            <section class="panel dash-panel">
                <header class="panel-heading"><h2><AppIcon name="crown" /> Mis campañas</h2><RouterLink to="/campaigns">Ver todas</RouterLink></header>
                <ul v-if="recentCampaigns.length" class="dash-camps">
                    <li v-for="campaign in recentCampaigns" :key="campaign.id">
                        <RouterLink class="dash-camp" :style="campaign.image_url ? { '--cover': `url('${campaign.image_url}')` } : {}" :to="`/campaigns/${campaign.id}`">
                            <strong>{{ campaign.name }}</strong>
                            <small v-if="campaign.description">{{ campaign.description }}</small>
                        </RouterLink>
                    </li>
                </ul>
                <p v-else class="empty-hint">Aún no diriges ninguna campaña. <RouterLink to="/campaigns">Crea una</RouterLink>.</p>
            </section>
        </div>

        <div class="bento stagger">
            <RouterLink v-for="tile in tiles" :key="tile.to" class="bento-tile" :class="[`tone-${tile.tone}`, tile.wide && 'is-wide']" :to="tile.to">
                <AppIcon :name="tile.icon" />
                <span v-if="tile.badge" class="bento-badge" :aria-label="`${tile.badge} pendientes`">{{ tile.badge }}</span>
                <h3>{{ tile.title }}</h3>
                <p>{{ tile.text }}</p>
            </RouterLink>
        </div>
    </section>
</template>

<script setup>
import { computed, onMounted, ref } from 'vue';
import { RouterLink } from 'vue-router';
import api from '../services/api';
import AppIcon from '../components/AppIcon.vue';
import BackgroundMedia from '../components/BackgroundMedia.vue';
import { getCurrentUser, isAdminUser } from '../services/auth';

const user = ref(null);
const stats = ref(null);
const pendingFriends = ref(0);
const statsError = ref('');
const characters = ref([]);
const campaigns = ref([]);

const greeting = (() => {
    const hour = new Date().getHours();
    if (hour >= 6 && hour < 13) return 'Buenos días';
    if (hour >= 13 && hour < 21) return 'Buenas tardes';
    return 'Buenas noches';
})();

const newest = (list, limit) => [...list]
    .sort((a, b) => new Date(b.updated_at || 0) - new Date(a.updated_at || 0) || b.id - a.id)
    .slice(0, limit);
const recentCharacters = computed(() => newest(characters.value, 4));
const recentCampaigns = computed(() => newest(campaigns.value, 3));
const listOf = (data) => (Array.isArray(data) ? data : data?.data || []);

const isAdmin = computed(() => isAdminUser(user.value));

const tiles = computed(() => [
    { to: '/other-campaigns', icon: 'flag', tone: 'teal', title: 'Otras campañas', text: 'Donde juegas.' },
    { to: '/friends', icon: 'users', tone: 'rose', title: 'Amigos', text: 'Jugadores y solicitudes.', badge: pendingFriends.value || null },
    { to: '/reglas', icon: 'book', tone: 'sand', title: 'API', text: 'Conjuros, monstruos y equipo.', wide: true },
]);

const adminCards = [
    { icon: 'users', tone: 'violet', title: 'Usuarios', text: 'Bajas y reactivaciones.', to: { path: '/admin', query: { tab: 'users' } } },
    { icon: 'npc', tone: 'gold', title: 'Personajes', text: 'Buscar, editar y borrar.', to: { path: '/admin', query: { tab: 'characters' } } },
    { icon: 'flag', tone: 'teal', title: 'Campañas', text: 'Revisar su contenido.', to: { path: '/admin', query: { tab: 'campaigns' } } },
    { icon: 'shield', tone: 'rose', title: 'Administradores', text: 'Crear cuentas.', to: { path: '/admin', query: { tab: 'admins' } } },
];

const quiet = (request, apply) => request().then(({ data }) => apply(data)).catch(() => {});

onMounted(async () => {
    try {
        user.value = await getCurrentUser();
    } catch {
        return; // El interceptor global y el guard de rutas gestionarán sesiones caducadas.
    }

    if (isAdmin.value) {
        try {
            stats.value = (await api.get('/admin/stats')).data;
        } catch (err) {
            statsError.value = err.response?.data?.message || 'No se pudo cargar el resumen.';
        }
    }

    quiet(() => api.get('/characters'), (data) => { characters.value = listOf(data); });
    quiet(() => api.get('/campaigns'), (data) => { campaigns.value = listOf(data); });
    quiet(() => api.get('/friends/summary'), (data) => { pendingFriends.value = data.incoming; });
});
</script>
