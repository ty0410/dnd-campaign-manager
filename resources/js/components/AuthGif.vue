<template>
    <img v-if="visible" class="auth-gif" :src="`/images/auth/${name}.gif`" alt="" loading="lazy" @error="visible = false">
</template>

<script setup>
import { ref } from 'vue';

// GIF opcional de las pantallas de acceso: public/images/auth/login.gif y register.gif.
defineProps({ name: { type: String, required: true } });
const visible = ref(true);
</script>
