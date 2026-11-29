<template>
    <Teleport to="body">
        <div v-if="feedback.confirm" class="confirm-backdrop" @click.self="answerConfirm(false)" @keydown.esc="answerConfirm(false)">
            <div class="confirm-modal" role="alertdialog" aria-modal="true" aria-labelledby="confirm-title" aria-describedby="confirm-message">
                <h2 id="confirm-title">{{ feedback.confirm.title }}</h2>
                <p id="confirm-message" class="confirm-message">{{ feedback.confirm.message }}</p>
                <div class="confirm-actions">
                    <button ref="cancelButton" type="button" class="secondary-button" @click="answerConfirm(false)">Cancelar</button>
                    <button type="button" :class="feedback.confirm.danger ? 'danger-button' : 'primary-button'" @click="answerConfirm(true)">{{ feedback.confirm.confirmLabel }}</button>
                </div>
            </div>
        </div>
        <TransitionGroup name="toast" tag="div" class="toast-stack" aria-live="polite">
            <div v-for="toast in feedback.toasts" :key="toast.id" class="toast" :class="`toast-${toast.type}`" role="status">
                <span>{{ toast.message }}</span>
                <button type="button" class="toast-close" aria-label="Cerrar aviso" @click="dismissToast(toast.id)">×</button>
            </div>
        </TransitionGroup>
    </Teleport>
</template>

<script setup>
import { ref, watch, nextTick } from 'vue';
import { feedback, answerConfirm, dismissToast } from '../services/feedback';

const cancelButton = ref(null);

watch(() => feedback.confirm, async (value) => {
    if (value) {
        await nextTick();
        cancelButton.value?.focus();
    }
});
</script>
