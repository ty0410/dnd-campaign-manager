<template>
    <main class="auth-page">
        <AuthGif name="login" />
        <h1>Recuperar contraseña</h1>

        <form @submit.prevent="send">
            <div>
                <label for="email">Correo electrónico</label>
                <input id="email" v-model="email" type="email" placeholder="correo@ejemplo.com" required autocomplete="email">
            </div>
            <button type="submit" :disabled="sending">{{ sending ? 'Enviando...' : 'Enviar enlace' }}</button>
        </form>

        <p v-if="message" :class="isError ? 'error-message' : 'success-message'" role="status">{{ message }}</p>

        <p class="auth-links"><RouterLink to="/login">Volver a iniciar sesión</RouterLink></p>
    </main>
</template>

<script setup>
import AuthGif from '../components/AuthGif.vue';
import { ref } from 'vue';
import { RouterLink } from 'vue-router';
import api from '../services/api';

const email = ref('');
const message = ref('');
const isError = ref(false);
const sending = ref(false);

async function send() {
    sending.value = true;
    message.value = '';
    isError.value = false;
    try {
        const { data } = await api.post('/forgot-password', { email: email.value });
        message.value = data.message;
    } catch (error) {
        isError.value = true;
        message.value = error.response?.data?.errors?.email?.[0] || error.response?.data?.message || 'No se pudo enviar el enlace.';
    } finally {
        sending.value = false;
    }
}
</script>
