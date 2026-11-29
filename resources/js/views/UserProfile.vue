<template>
    <main class="user-profile-page">
        <RouterLink class="back-link" to="/friends"><AppIcon name="back" /> Amigos</RouterLink>

        <p v-if="loading" class="state-message">Cargando...</p>
        <p v-if="error" class="error-message" role="alert">{{ error }}</p>

        <template v-if="profile">
            <div class="profile-layout profile-layout--public">
                <aside class="profile-side">
                    <section class="panel profile-identity">
                        <UserAvatar :user="profile" size="xl" />
                        <h1>@{{ profile.username }}</h1>
                        <span v-if="profile.is_admin" class="tag tag--warn">Administrador</span>

                        <p v-if="message" :class="isError ? 'error-message' : 'success-message'" role="status">{{ message }}</p>

                        <div class="profile-actions">
                            <RouterLink v-if="profile.relation === 'self'" class="secondary-button" to="/profile"><AppIcon name="edit" /> Editar mi perfil</RouterLink>
                            <button v-else-if="profile.can_request" class="primary-button" type="button" :disabled="busy" @click="sendRequest">Enviar solicitud de amistad</button>
                            <span v-else-if="profile.relation === 'friends'" class="tag tag--ok">Sois amigos</span>
                            <span v-else-if="profile.relation === 'pending_sent'" class="tag tag--warn">Solicitud enviada</span>
                            <template v-else-if="profile.relation === 'pending_received'">
                                <button class="primary-button" type="button" :disabled="busy" @click="respond('accept')">Aceptar solicitud</button>
                                <button class="secondary-button" type="button" :disabled="busy" @click="respond('reject')">Rechazar</button>
                            </template>
                            <p v-else class="muted">No puedes enviar solicitudes de amistad a esta cuenta.</p>
                        </div>
                    </section>

                    <section class="panel">
                        <header class="panel-heading"><h2><AppIcon name="scroll" /> Ficha de jugador</h2></header>
                        <dl class="profile-facts">
                            <div><dt><AppIcon :name="styleIcon" /> Estilo</dt><dd>{{ profile.play_style ? playStyleLabel(profile.play_style) : 'Sin indicar' }}</dd></div>
                            <div><dt><AppIcon name="sword" /> Clase favorita</dt><dd>{{ profile.favorite_class ? classLabel(profile.favorite_class) : 'Sin indicar' }}</dd></div>
                            <div v-if="profile.stats?.highest_level"><dt><AppIcon name="star" /> Nivel más alto</dt><dd>{{ profile.stats.highest_level }}</dd></div>
                            <div><dt><AppIcon name="clock" /> Miembro desde</dt><dd>{{ since }}</dd></div>
                        </dl>
                    </section>
                </aside>

                <div class="profile-main">
                    <section v-if="profile.bio" class="panel">
                        <header class="panel-heading"><h2><AppIcon name="book" /> Sobre mí</h2></header>
                        <p class="profile-bio">{{ profile.bio }}</p>
                    </section>

                    <section class="panel">
                        <header class="panel-heading"><h2><AppIcon name="npc" /> Personajes</h2></header>
                        <ul v-if="profile.characters?.length" class="char-tiles">
                            <li v-for="character in profile.characters" :key="character.id">
                                <component :is="profile.relation === 'self' ? RouterLink : 'div'" v-bind="profile.relation === 'self' ? { to: `/characters/${character.id}` } : {}">
                                    <span class="char-tile-image">
                                        <img v-if="character.image_url" :src="character.image_url" :alt="`Retrato de ${character.name}`" loading="lazy">
                                        <template v-else>{{ character.name.slice(0, 1).toUpperCase() }}</template>
                                    </span>
                                    <strong>{{ character.name }}</strong>
                                    <small>{{ [character.race, character.classes, `Nivel ${character.level}`].filter(Boolean).join(' · ') }}</small>
                                </component>
                            </li>
                        </ul>
                        <p v-else-if="profile.characters" class="empty-hint">Aún no tiene personajes.</p>
                        <p v-else class="empty-hint">Este jugador no muestra sus personajes.</p>
                    </section>
                </div>
            </div>
        </template>
    </main>
</template>

<script setup>
import { computed, onMounted, ref, watch } from 'vue';
import { RouterLink, useRoute } from 'vue-router';
import api from '../services/api';
import AppIcon from '../components/AppIcon.vue';
import UserAvatar from '../components/UserAvatar.vue';
import { PLAY_STYLES, classLabel, playStyleLabel } from '../services/profileOptions';
import { errorText, monthYear } from '../services/format';

const route = useRoute();
const profile = ref(null);
const loading = ref(true);
const error = ref('');
const busy = ref(false);
const message = ref('');
const isError = ref(false);

const since = computed(() => monthYear(profile.value?.member_since));
const styleIcon = computed(() => PLAY_STYLES.find((style) => style.key === profile.value?.play_style)?.icon || 'star');
async function load() {
    loading.value = true; error.value = ''; profile.value = null;
    try {
        profile.value = (await api.get(`/users/${route.params.username}`)).data;
    } catch (err) {
        error.value = errorText(err, 'No se pudo cargar el perfil.');
    } finally { loading.value = false; }
}

// Acciones de amistad: misma petición y mismo manejo de resultado.
async function act(request, fallback) {
    busy.value = true; message.value = '';
    try {
        const { data } = await request();
        isError.value = false; message.value = data.message;
        await load();
    } catch (err) {
        isError.value = true; message.value = errorText(err, fallback);
    } finally { busy.value = false; }
}

const sendRequest = () => act(() => api.post('/friend-requests', { user_id: profile.value.id }), 'No se pudo enviar la solicitud.');
const respond = (action) => act(() => api.post(`/friend-requests/${profile.value.friendship_id}/${action}`), 'No se pudo responder.');

watch(() => route.params.username, load);
onMounted(load);
</script>
