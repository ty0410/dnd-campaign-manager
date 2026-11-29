<template>
    <svg class="ability-icon" viewBox="0 0 24 24" width="1em" height="1em" fill="none" stroke="currentColor" stroke-width="1.7" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
        <!-- Fuerza: pesa -->
        <template v-if="name === 'strength'"><path d="M6 7v10M18 7v10M3.5 9.5v5M20.5 9.5v5M6 12h12" /></template>
        <!-- Destreza: pluma -->
        <template v-else-if="name === 'dexterity'"><path d="M20 4c-8 0-13 4-14 12l-2 4 4-2c8-1 12-6 12-14z" /><path d="M8 16l8-8" /></template>
        <!-- Constitución: corazón -->
        <template v-else-if="name === 'constitution'"><path d="M12 20.5s-8-5.2-8-10.8A4.4 4.4 0 0 1 12 7a4.4 4.4 0 0 1 8 2.7c0 5.6-8 10.8-8 10.8z" /></template>
        <!-- Inteligencia: libro abierto -->
        <template v-else-if="name === 'intelligence'"><path d="M3 5.5h6.5A2.5 2.5 0 0 1 12 8v12a2.5 2.5 0 0 0-2.5-2.5H3z" /><path d="M21 5.5h-6.5A2.5 2.5 0 0 0 12 8v12a2.5 2.5 0 0 1 2.5-2.5H21z" /></template>
        <!-- Sabiduría: ojo -->
        <template v-else-if="name === 'wisdom'"><path d="M2 12s3.8-6.5 10-6.5S22 12 22 12s-3.8 6.5-10 6.5S2 12 2 12z" /><circle cx="12" cy="12" r="2.8" /></template>
        <!-- Carisma: estrella -->
        <template v-else-if="name === 'charisma'"><path d="M12 3l2.6 5.6 6.1.7-4.5 4.2 1.2 6L12 16.5 6.6 19.5l1.2-6L3.3 9.3l6.1-.7z" /></template>
        <!-- Genérico -->
        <template v-else><circle cx="12" cy="12" r="8" /></template>
    </svg>
</template>

<script setup>
defineProps({ name: { type: String, required: true } });
</script>
