<template>
    <main class="notfound-page">
        <p class="notfound-code" aria-hidden="true">404</p>
        <h1>Esta página se perdió en el dungeon</h1>
        <p>La dirección que buscas no existe o ha cambiado de sitio.</p>
        <div class="home-actions">
            <RouterLink class="primary-button" :to="authenticated ? '/dashboard' : '/'">{{ authenticated ? 'Volver al panel' : 'Ir al inicio' }}</RouterLink>
            <button type="button" class="secondary-button" @click="router.back()">Volver atrás</button>
        </div>
    </main>
</template>

<script setup>
import { computed } from 'vue';
import { RouterLink, useRouter } from 'vue-router';
import { getToken } from '../services/auth';

const router = useRouter();
const authenticated = computed(() => !!getToken());
</script>
