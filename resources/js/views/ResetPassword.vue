<template>
    <main class="auth-page">
        <AuthGif name="login" />
        <h1>Nueva contraseña</h1>

        <form @submit.prevent="reset">
            <div>
                <label for="password">Contraseña nueva</label>
                <input id="password" v-model="password" type="password" minlength="8" required autocomplete="new-password">
            </div>
            <div>
                <label for="password_confirmation">Repite la contraseña</label>
                <input id="password_confirmation" v-model="confirmation" type="password" minlength="8" required autocomplete="new-password">
            </div>
            <button type="submit" :disabled="sending">{{ sending ? 'Guardando...' : 'Cambiar contraseña' }}</button>
        </form>

        <p v-if="message" :class="isError ? 'error-message' : 'success-message'" role="status">{{ message }}</p>

        <p class="auth-links"><RouterLink to="/login">Ir a iniciar sesión</RouterLink></p>
    </main>
</template>

<script setup>
import AuthGif from '../components/AuthGif.vue';
import { ref } from 'vue';
import { RouterLink, useRoute, useRouter } from 'vue-router';
import api from '../services/api';

const route = useRoute();
const router = useRouter();
const password = ref('');
const confirmation = ref('');
const message = ref('');
const isError = ref(false);
const sending = ref(false);

async function reset() {
    sending.value = true;
    message.value = '';
    isError.value = false;
    try {
        const { data } = await api.post('/reset-password', {
            token: String(route.query.token || ''),
            email: String(route.query.email || ''),
            password: password.value,
            password_confirmation: confirmation.value,
        });
        message.value = data.message;
        setTimeout(() => router.replace('/login'), 1800);
    } catch (error) {
        isError.value = true;
        const errors = error.response?.data?.errors;
        message.value = (errors && Object.values(errors).flat()[0]) || error.response?.data?.message || 'No se pudo cambiar la contraseña.';
    } finally {
        sending.value = false;
    }
}
</script>
