<template>
    <main class="profile-page">
        <header class="page-header">
            <h1>Mi perfil</h1>
        </header>

        <p v-if="loading" class="state-message">Cargando...</p>

        <div v-if="user" class="profile-layout">
            <aside class="profile-side">
                <section class="panel profile-identity">
                    <UserAvatar :user="{ ...user, avatar_url: previewUrl }" size="xl" />
                    <h2>@{{ user.username }}</h2>
                    <span v-if="user.role === 'admin'" class="tag tag--warn">Administrador</span>
                    <p class="muted">{{ user.email }}</p>
                    <p class="muted"><AppIcon name="clock" /> Desde {{ since }}</p>

                    <div class="photo-controls">
                        <label class="secondary-button file-button" for="avatar"><AppIcon name="camera" /> {{ selectedImage ? 'Cambiar elección' : 'Cambiar foto' }}</label>
                        <input id="avatar" class="visually-hidden" type="file" accept="image/jpeg,image/png,image/webp" @change="selectImage">
                        <button v-if="selectedImage" class="ghost-button" type="button" @click="clearSelection">Cancelar</button>
                        <button v-else-if="user.avatar_url" class="ghost-button" type="button" @click="removeAvatar">Quitar foto</button>
                        <small>JPG, PNG o WebP · máx. 2 MB</small>
                    </div>

                    <RouterLink class="secondary-button" :to="`/users/${user.username}`"><AppIcon name="external" /> Ver mi perfil público</RouterLink>
                </section>

                <details class="panel profile-security">
                    <summary><AppIcon name="lock" /> Seguridad</summary>
                    <form class="profile-form" @submit.prevent="changePassword">
                        <label for="current_password">Contraseña actual</label>
                        <input id="current_password" v-model="password.current" type="password" autocomplete="current-password" required>
                        <label for="new_password">Nueva contraseña</label>
                        <input id="new_password" v-model="password.next" type="password" autocomplete="new-password" minlength="8" required>
                        <label for="new_password2">Repetir contraseña</label>
                        <input id="new_password2" v-model="password.confirm" type="password" autocomplete="new-password" minlength="8" required>
                        <p v-if="passwordMessage" :class="passwordIsError ? 'error-message' : 'success-message'" role="alert">{{ passwordMessage }}</p>
                        <div class="form-actions">
                            <button class="secondary-button" type="submit" :disabled="changingPassword">{{ changingPassword ? 'Cambiando...' : 'Cambiar contraseña' }}</button>
                        </div>
                    </form>
                </details>
            </aside>

            <div class="profile-main">
                <form class="panel profile-form" @submit.prevent="save">
                    <header class="panel-heading"><h2><AppIcon name="npc" /> Perfil</h2></header>

                    <div class="field-row">
                        <div>
                            <label for="username">Usuario</label>
                            <div class="username-field"><span aria-hidden="true">@</span><input id="username" v-model.trim="form.username" required minlength="3" maxlength="30" pattern="[A-Za-z0-9_]+" autocomplete="off" :disabled="usernameLocked"></div>
                            <small v-if="usernameLocked" class="field-lock"><AppIcon name="lock" /> Cambiable el {{ nextChange }}</small>
                            <small v-else>Solo puedes cambiarlo una vez cada 30 días.</small>
                        </div>
                        <div>
                            <label for="name">Nombre</label>
                            <input id="name" v-model.trim="form.name" required maxlength="255">
                            <small>Solo lo ves tú.</small>
                        </div>
                    </div>

                    <label for="bio">Sobre mí</label>
                    <textarea id="bio" v-model="form.bio" rows="3" maxlength="300" placeholder="Cuéntanos qué tipo de jugador eres"></textarea>
                    <small class="field-counter">{{ (form.bio || '').length }}/300</small>

                    <div class="field-row">
                        <div>
                            <label for="play_style">Estilo de juego</label>
                            <select id="play_style" v-model="form.play_style">
                                <option value="">Sin indicar</option>
                                <option v-for="style in PLAY_STYLES" :key="style.key" :value="style.key">{{ style.label }}</option>
                            </select>
                        </div>
                        <div>
                            <label for="favorite_class">Clase favorita</label>
                            <select id="favorite_class" v-model="form.favorite_class">
                                <option value="">Sin indicar</option>
                                <option v-for="option in CLASS_OPTIONS" :key="option.key" :value="option.key">{{ option.label }}</option>
                            </select>
                        </div>
                    </div>

                    <label class="switch-row" for="show_characters">
                        <input id="show_characters" v-model="form.show_characters" type="checkbox">
                        <span>Mostrar mis personajes en mi perfil público</span>
                    </label>

                    <p v-if="message" :class="messageIsError ? 'error-message' : 'success-message'" role="alert">{{ message }}</p>
                    <div class="form-actions">
                        <button class="primary-button" type="submit" :disabled="saving">{{ saving ? 'Guardando...' : 'Guardar' }}</button>
                    </div>
                </form>

                <section v-if="characters.length" class="panel">
                    <header class="panel-heading"><h2><AppIcon name="npc" /> Mis personajes</h2><RouterLink class="chip-button" to="/characters">Ver todos</RouterLink></header>
                    <ul class="char-tiles">
                        <li v-for="character in characters" :key="character.id">
                            <RouterLink :to="`/characters/${character.id}`">
                                <span class="char-tile-image">
                                    <img v-if="character.image_url" :src="character.image_url" :alt="`Retrato de ${character.name}`" loading="lazy">
                                    <template v-else>{{ character.name.slice(0, 1).toUpperCase() }}</template>
                                </span>
                                <strong>{{ character.name }}</strong>
                                <small>{{ [character.race, character.classes, `Nivel ${character.level}`].filter(Boolean).join(' · ') }}</small>
                            </RouterLink>
                        </li>
                    </ul>
                </section>
                </div>
        </div>
    </main>
</template>

<script setup>
import { computed, onBeforeUnmount, onMounted, ref } from 'vue';
import { RouterLink } from 'vue-router';
import api from '../services/api';
import AppIcon from '../components/AppIcon.vue';
import UserAvatar from '../components/UserAvatar.vue';
import { CLASS_OPTIONS, PLAY_STYLES } from '../services/profileOptions';
import { errorText, formatLongDate } from '../services/format';

const user = ref(null);
const characters = ref([]);
const nextChangeAt = ref(null);
const form = ref({});
const loading = ref(true);
const saving = ref(false);
const message = ref('');
const messageIsError = ref(false);
const selectedImage = ref(null);
const localPreview = ref('');
const previewUrl = computed(() => localPreview.value || user.value?.avatar_url || null);

const usernameLocked = computed(() => !!nextChangeAt.value);
const nextChange = computed(() => formatLongDate(nextChangeAt.value));
const since = computed(() => formatLongDate(user.value?.created_at));

function apply(payload) {
    user.value = payload.user;
    nextChangeAt.value = payload.username_next_change_at;
    form.value = {
        username: user.value.username || '',
        name: user.value.name || '',
        bio: user.value.bio || '',
        play_style: user.value.play_style || '',
        favorite_class: user.value.favorite_class || '',
        show_characters: !!user.value.show_characters,
    };
}

async function load() {
    try {
        apply((await api.get('/profile')).data);
        characters.value = (await api.get(`/users/${user.value.username}`)).data.characters || [];
    } catch {
        fail('No se pudo cargar el perfil.');
    } finally { loading.value = false; }
}

function selectImage(event) {
    const file = event.target.files?.[0];
    if (!file) return;
    if (!['image/jpeg', 'image/png', 'image/webp'].includes(file.type)) { fail('Selecciona una imagen JPG, PNG o WebP.'); event.target.value = ''; return; }
    if (file.size > 2 * 1024 * 1024) { fail('La imagen no puede superar los 2 MB.'); event.target.value = ''; return; }
    clearSelection();
    selectedImage.value = file;
    localPreview.value = URL.createObjectURL(file);
    message.value = '';
}

function clearSelection() {
    selectedImage.value = null;
    if (localPreview.value) URL.revokeObjectURL(localPreview.value);
    localPreview.value = '';
}

function fail(text) { message.value = text; messageIsError.value = true; }

async function save() {
    saving.value = true; message.value = '';
    try {
        const payload = { ...form.value, play_style: form.value.play_style || null, favorite_class: form.value.favorite_class || null, bio: form.value.bio || null };
        if (usernameLocked.value) delete payload.username;
        const { data } = await api.patch('/profile', payload);
        if (selectedImage.value) {
            const body = new FormData();
            body.append('avatar', selectedImage.value);
            await api.post('/profile/avatar', body, { headers: { 'Content-Type': undefined } });
        }
        clearSelection();
        await load();
        window.dispatchEvent(new Event('auth-changed')); // refresca la foto del menú
        messageIsError.value = false; message.value = data.message;
    } catch (err) {
        fail(errorText(err, 'No se pudo guardar el perfil.'));
    } finally { saving.value = false; }
}

async function removeAvatar() {
    try {
        await api.delete('/profile/avatar');
        await load();
        window.dispatchEvent(new Event('auth-changed'));
    } catch (err) { fail(errorText(err, 'No se pudo quitar la foto.')); }
}

// ---- Contraseña ----
const password = ref({ current: '', next: '', confirm: '' });
const changingPassword = ref(false);
const passwordMessage = ref('');
const passwordIsError = ref(false);

async function changePassword() {
    changingPassword.value = true; passwordMessage.value = '';
    try {
        const { data } = await api.patch('/profile/password', {
            current_password: password.value.current,
            password: password.value.next,
            password_confirmation: password.value.confirm,
        });
        password.value = { current: '', next: '', confirm: '' };
        passwordIsError.value = false; passwordMessage.value = data.message;
    } catch (err) {
        passwordIsError.value = true; passwordMessage.value = errorText(err, 'No se pudo cambiar la contraseña.');
    } finally { changingPassword.value = false; }
}

onMounted(load);
onBeforeUnmount(clearSelection);
</script>
