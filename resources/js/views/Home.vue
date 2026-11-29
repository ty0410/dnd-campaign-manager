<template>
    <main class="home-page">
        <BackgroundMedia />
        <h1>Gestor de Tasha para todo</h1>
        <p>Tu espacio para crear personajes y gestionar campañas de Dungeons & Dragons 5.ª edición.</p>
        <div class="home-actions">
            <RouterLink v-if="!authenticated" class="primary-button" to="/login">Iniciar sesión</RouterLink>
            <RouterLink v-if="!authenticated" class="secondary-button" to="/register">Crear cuenta</RouterLink>
            <RouterLink v-else class="primary-button" to="/dashboard">Ir al dashboard</RouterLink>
        </div>
    </main>
</template>

<script setup>
import BackgroundMedia from '../components/BackgroundMedia.vue';
import { computed } from 'vue';
import { RouterLink } from 'vue-router';
import { getToken } from '../services/auth';

const authenticated = computed(() => !!getToken());
</script>
