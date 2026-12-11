<template>
    <main class="legal-page">
        <h1>Aviso legal</h1>
        <p>
            Gestor de Tasha para todo es un proyecto educativo sin ánimo de lucro.
            <em>Dungeons &amp; Dragons</em> es una marca de Wizards of the Coast; este
            proyecto no está afiliado ni respaldado por ella.
        </p>
        <p>
            Los datos del juego proceden de
            <a href="https://www.dnd5eapi.co/" target="_blank" rel="noopener noreferrer">D&amp;D 5e API</a>,
            basada en el SRD 5.1 publicado bajo licencia OGL 1.0a.
        </p>
        <p>
            El código fuente está disponible en
            <a href="https://github.com/ty0410/dnd-campaign-manager" target="_blank" rel="noopener noreferrer">GitHub</a>.
        </p>
        <RouterLink class="secondary-button" to="/">Volver al inicio</RouterLink>
    </main>
</template>

<script setup>
import { RouterLink } from 'vue-router';
</script>
