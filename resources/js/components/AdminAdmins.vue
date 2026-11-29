<template>
    <div class="admin-section admin-admins">
        <section class="admin-card">
            <h2><AppIcon name="shield" /> Nuevo administrador</h2>
            <form @submit.prevent="create">
                <label for="admin-name">Nombre</label>
                <input id="admin-name" v-model.trim="form.name" required maxlength="255" autocomplete="off">
                <label for="admin-username">Usuario</label>
                <input id="admin-username" v-model.trim="form.username" required minlength="3" maxlength="30" pattern="[A-Za-z0-9_]+" autocomplete="off">
                <label for="admin-email">Correo electrónico</label>
                <input id="admin-email" v-model.trim="form.email" type="email" required maxlength="255" autocomplete="off">
                <div class="field-row">
                    <div><label for="admin-password">Contraseña</label><input id="admin-password" v-model="form.password" type="password" required minlength="8" autocomplete="new-password"></div>
                    <div><label for="admin-password2">Repetir</label><input id="admin-password2" v-model="form.password_confirmation" type="password" required minlength="8" autocomplete="new-password"></div>
                </div>
                <p v-if="message" :class="messageIsError ? 'error-message' : 'success-message'" role="alert">{{ message }}</p>
                <button class="primary-button" type="submit" :disabled="saving">{{ saving ? 'Creando...' : 'Crear administrador' }}</button>
            </form>
        </section>

        <section class="admin-card">
            <h2><AppIcon name="users" /> Administradores <span class="tab-count">{{ admins.length }}</span></h2>
            <div class="search-field admin-search">
                <AppIcon name="search" />
                <input v-model.trim="search" type="search" placeholder="Buscar..." aria-label="Buscar administradores">
            </div>
            <p v-if="loading" class="empty-hint">Cargando...</p>
            <p v-if="error" class="error-message" role="alert">{{ error }}</p>
            <ul v-if="shown.length" class="admin-people">
                <li v-for="admin in shown" :key="admin.id">
                    <UserAvatar :user="admin" />
                    <span class="admin-cell-stack"><strong>@{{ admin.username }}</strong><small>{{ admin.name }} · {{ admin.email }}</small></span>
                    <small class="muted">{{ shortDate(admin.created_at) }}</small>
                </li>
            </ul>
            <p v-else-if="!loading" class="empty-hint">Sin resultados.</p>
        </section>
    </div>
</template>

<script setup>
import { computed, onMounted, ref } from 'vue';
import api from '../services/api';
import AppIcon from './AppIcon.vue';
import UserAvatar from './UserAvatar.vue';
import { errorText, shortDate } from '../services/format';

const admins = ref([]);
const search = ref('');
const shown = computed(() => {
    const term = search.value.toLowerCase();
    return term ? admins.value.filter((admin) => `${admin.name} ${admin.username} ${admin.email}`.toLowerCase().includes(term)) : admins.value;
});
const loading = ref(true);
const error = ref('');
const saving = ref(false);
const message = ref('');
const messageIsError = ref(false);
const form = ref({ name: '', username: '', email: '', password: '', password_confirmation: '' });

async function load() {
    loading.value = true; error.value = '';
    try {
        const { data } = await api.get('/admin/admins');
        admins.value = data;
    } catch (err) {
        error.value = err.response?.data?.message || 'No se pudo cargar la lista.';
    } finally { loading.value = false; }
}

async function create() {
    saving.value = true; message.value = ''; messageIsError.value = false;
    try {
        const { data } = await api.post('/admin/admins', form.value);
        message.value = `${data.message} (${data.user.email})`;
        form.value = { name: '', username: '', email: '', password: '', password_confirmation: '' };
        await load();
    } catch (err) {
        messageIsError.value = true;
        message.value = errorText(err, 'No se pudo crear la cuenta.');
    } finally { saving.value = false; }
}

onMounted(load);
</script>
