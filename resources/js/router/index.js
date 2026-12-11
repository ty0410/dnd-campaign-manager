
import { createRouter, createWebHistory } from 'vue-router';
import { getCachedUser, getToken, isAdminUser } from '../services/auth';

import Home from '../views/Home.vue';
import Login from '../views/Login.vue';
import ForgotPassword from '../views/ForgotPassword.vue';
import ResetPassword from '../views/ResetPassword.vue';
import Register from '../views/Register.vue';
import Dashboard from '../views/Dashboard.vue';
import Campaigns from '../views/Campaigns.vue';
import CampaignDetail from '../views/CampaignDetail.vue';
import Characters from '../views/Characters.vue';
import CharacterCreate from '../views/CharacterCreate.vue';
import CharacterDetail from '../views/CharacterDetail.vue';
import AdminPanel from '../views/AdminPanel.vue';
import CampaignItemPage from '../views/CampaignItemPage.vue';
import Profile from '../views/Profile.vue';
import UserProfile from '../views/UserProfile.vue';
import Friends from '../views/Friends.vue';
import OtherCampaigns from '../views/OtherCampaigns.vue';
import DndApi from '../views/DndApi.vue';
import LegalNotice from '../views/LegalNotice.vue';
import NotFound from '../views/NotFound.vue';

const router = createRouter({
    history: createWebHistory(),
    routes: [
        { path: '/', name: 'home', component: Home, meta: { title: 'Inicio' } },
        { path: '/login', name: 'login', component: Login, meta: { title: 'Iniciar sesión', guestOnly: true } },
        { path: '/forgot-password', name: 'forgot-password', component: ForgotPassword, meta: { title: 'Recuperar contraseña', guestOnly: true } },
        { path: '/reset-password', name: 'reset-password', component: ResetPassword, meta: { title: 'Nueva contraseña', guestOnly: true } },
        { path: '/register', name: 'register', component: Register, meta: { title: 'Crear cuenta', guestOnly: true } },
        { path: '/dashboard', name: 'dashboard', component: Dashboard, meta: { title: 'Panel', requiresAuth: true } },
        { path: '/characters', name: 'characters', component: Characters, meta: { title: 'Mis personajes', requiresAuth: true } },
        { path: '/characters/:id', name: 'character-detail', component: CharacterDetail, meta: { title: 'Ficha de personaje', requiresAuth: true } },
        { path: '/characters/create', name: 'character-create', component: CharacterCreate, meta: { title: 'Nuevo personaje', requiresAuth: true } },
        { path: '/campaigns', name: 'campaigns', component: Campaigns, meta: { title: 'Mis campañas', requiresAuth: true } },
        { path: '/campaigns/:id', name: 'campaign-detail', component: CampaignDetail, meta: { title: 'Campaña', requiresAuth: true } },
        {
            path: '/campaigns/:id/edit',
            redirect: (to) => ({ path: `/campaigns/${to.params.id}`, query: { edit: '1' } }),
        },
        { path: '/other-campaigns', name: 'other-campaigns', component: OtherCampaigns, meta: { title: 'Otras campañas', requiresAuth: true } },
        { path: '/reglas', name: 'api', component: DndApi, meta: { title: 'Reglas y catálogo', requiresAuth: true } },
        { path: '/api-2014', redirect: '/reglas' },
        { path: '/campaigns/:id/:type(sessions|locations|npcs|encounters)/:itemId', name: 'campaign-item', component: CampaignItemPage, meta: { title: 'Detalle de campaña', requiresAuth: true } },
        { path: '/profile', name: 'profile', component: Profile, meta: { title: 'Mi perfil', requiresAuth: true } },
        { path: '/users/:username', name: 'user-profile', component: UserProfile, meta: { title: 'Perfil de usuario', requiresAuth: true } },
        { path: '/friends', name: 'friends', component: Friends, meta: { title: 'Amigos', requiresAuth: true } },
        { path: '/admin', name: 'admin', component: AdminPanel, meta: { title: 'Administración', requiresAuth: true, requiresAdmin: true } },
        { path: '/aviso-legal', name: 'legal', component: LegalNotice, meta: { title: 'Aviso legal' } },
        { path: '/:pathMatch(.*)*', name: 'not-found', component: NotFound, meta: { title: 'Página no encontrada' } },
    ],
    // Al cambiar de página se vuelve arriba; con «atrás» se recupera la posición.
    scrollBehavior: (to, from, saved) => saved || { top: 0 },
});

const BASE_TITLE = 'Gestor de Tasha para todo';
router.afterEach((to) => {
    document.title = to.meta.title && to.name !== 'home' ? `${to.meta.title} · ${BASE_TITLE}` : BASE_TITLE;
});

router.beforeEach(async (to) => {
    const authenticated = !!getToken();

    if (to.name === 'home' && authenticated) {
        return { name: 'dashboard' };
    }

    if (to.meta.requiresAuth && !authenticated) {
        return {
            name: 'login',
            query: { redirect: to.fullPath },
        };
    }

    if (to.meta.guestOnly && authenticated) {
        return { name: 'dashboard' };
    }

    // Zona exclusiva de administradores (el servidor lo vuelve a comprobar).
    if (to.meta.requiresAdmin && !isAdminUser(await getCachedUser())) {
        return { name: 'dashboard' };
    }
});

export default router;
