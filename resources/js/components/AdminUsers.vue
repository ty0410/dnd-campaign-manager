<template>
    <div class="admin-section">
        <AdminFilters v-model="filters" :fields="fields" />

        <p class="admin-count" aria-live="polite">{{ list.loading.value ? 'Buscando...' : `${list.total.value} usuario${list.total.value === 1 ? '' : 's'}` }}</p>
        <p v-if="message" class="success-message" role="status">{{ message }}</p>
        <p v-if="list.error.value || actionError" class="error-message" role="alert">{{ list.error.value || actionError }}</p>

        <div v-if="list.rows.value.length" class="admin-table-wrap">
            <table class="admin-table">
                <thead><tr><th>Usuario</th><th>Correo</th><th>Contenido</th><th>Registro</th><th>Estado</th><th class="col-actions">Acciones</th></tr></thead>
                <tbody>
                    <tr v-for="user in list.rows.value" :key="user.id" :class="{ 'is-deactivated': user.deactivated_at }">
                        <td><div class="admin-cell-main"><UserAvatar :user="user" /><span class="admin-cell-stack"><strong>@{{ user.username }}</strong><small>{{ user.name }}</small></span></div></td>
                        <td>{{ user.email }}</td>
                        <td><div class="admin-counts"><span title="Personajes"><AppIcon name="npc" /> {{ user.characters_count }}</span><span title="Campañas dirigidas"><AppIcon name="crown" /> {{ user.mastered_campaigns_count }}</span></div></td>
                        <td>{{ shortDate(user.created_at) }}</td>
                        <td><span class="tag" :class="user.deactivated_at ? 'tag--off' : 'tag--ok'">{{ user.deactivated_at ? 'De baja' : 'Activo' }}</span></td>
                        <td class="col-actions">
                            <button v-if="!user.deactivated_at" class="danger-button" type="button" :disabled="busyId === user.id" @click="deactivate(user)">Dar de baja</button>
                            <button v-else class="secondary-button" type="button" :disabled="busyId === user.id" @click="reactivate(user)">Reactivar</button>
                        </td>
                    </tr>
                </tbody>
            </table>
        </div>
        <p v-else-if="!list.loading.value" class="empty-hint">No hay usuarios que coincidan con los filtros.</p>

        <AdminPager :page="list.page.value" :last-page="list.lastPage.value" @go="list.goTo" />
        
    </div>
</template>

<script setup>
import { confirmDialog } from '../services/feedback';
import { onMounted, ref } from 'vue';
import api from '../services/api';
import { useAdminList } from '../services/adminList';
import { shortDate } from '../services/format';
import AppIcon from './AppIcon.vue';
import AdminFilters from './AdminFilters.vue';
import AdminPager from './AdminPager.vue';
import UserAvatar from './UserAvatar.vue';

const fields = [
    { key: 'search', type: 'search', label: 'Buscar usuarios', placeholder: 'Nombre, usuario o correo...' },
    { key: 'status', type: 'select', label: 'Estado', options: [{ value: '', label: 'Todos' }, { value: 'active', label: 'Activos' }, { value: 'deactivated', label: 'De baja' }] },
    { key: 'content', type: 'select', label: 'Contenido', options: [{ value: '', label: 'Cualquiera' }, { value: 'with_characters', label: 'Con personajes' }, { value: 'without_characters', label: 'Sin personajes' }, { value: 'dm', label: 'Dungeon Masters' }] },
    { key: 'from', type: 'date', label: 'Registro desde' },
    { key: 'to', type: 'date', label: 'Registro hasta' },
    { key: 'sort', type: 'select', label: 'Orden', options: [{ value: '', label: 'Más recientes' }, { value: 'oldest', label: 'Más antiguos' }, { value: 'name', label: 'Nombre' }, { value: 'username', label: 'Usuario' }, { value: 'characters', label: 'Más personajes' }, { value: 'campaigns', label: 'Más campañas' }] },
];
const filters = ref({ search: '', status: '', content: '', from: '', to: '', sort: '' });
const list = useAdminList('/admin/users', filters);

const message = ref('');
const actionError = ref('');
const busyId = ref(null);

async function change(user, action, question) {
    if (question && !(await confirmDialog(question))) return;
    busyId.value = user.id; message.value = ''; actionError.value = '';
    try {
        const { data } = await api.post(`/admin/users/${user.id}/${action}`);
        message.value = data.message;
        await list.load();
    } catch (err) {
        actionError.value = err.response?.data?.message || 'No se pudo completar la acción.';
    } finally { busyId.value = null; }
}

const deactivate = (user) => change(user, 'deactivate', `¿Dar de baja a @${user.username}? No podrá iniciar sesión hasta que lo reactives.`);
const reactivate = (user) => change(user, 'reactivate');

onMounted(() => list.load());
</script>
