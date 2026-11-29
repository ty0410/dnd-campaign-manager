<template>
    <Teleport to="body">
        <div v-if="media" class="page-bg" aria-hidden="true">
            <video v-if="media.video" ref="video" :src="media.url" autoplay loop muted playsinline disablepictureinpicture preload="auto"></video>
            <img v-else :src="media.url" alt="">
        </div>
    </Teleport>
</template>

<script>
// Se busca una sola vez; las páginas siguientes reutilizan el resultado.
const CANDIDATES = ['fondo.mp4', 'fondo.webm', 'fondo.gif', 'fondo.jpg', 'fondo.png'];

const exists = async (url) => {
    try {
        const response = await fetch(url, { method: 'HEAD' });
        // Laravel responde con la página de la app a las rutas que no existen: se descarta el HTML.
        return response.ok && !(response.headers.get('content-type') || '').includes('text/html');
    } catch {
        return false;
    }
};

const lookups = {};

const findMedia = (preferred) => {
    const key = preferred || 'default';
    lookups[key] ??= (async () => {
        for (const file of preferred ? [preferred] : CANDIDATES) {
            const url = `/images/bg/${file}`;
            if (await exists(url)) return { url, video: /\.(mp4|webm)$/.test(file) };
        }
        return null;
    })();
    return lookups[key];
};
</script>

<script setup>
import { nextTick, onMounted, ref } from 'vue';

// Fondo opcional a pantalla completa: public/images/bg/fondo.(mp4|webm|gif|jpg|png).
const props = defineProps({
    // Nombre del archivo dentro de public/images/bg. Sin valor: fondo.(mp4|webm|gif|jpg|png).
    file: { type: String, default: '' },
});
const media = ref(null);
const video = ref(null);
const reducedMotion = window.matchMedia?.('(prefers-reduced-motion: reduce)').matches;

onMounted(async () => {
    const found = await findMedia(props.file);
    // Con «reducir movimiento» solo se muestran los fondos que no se animan.
    media.value = found && !(reducedMotion && (found.video || found.url.endsWith('.gif'))) ? found : null;
    await nextTick();
    // Vue no siempre refleja el atributo «muted» en el elemento: se silencia por propiedad.
    if (video.value) {
        video.value.muted = true;
        video.value.volume = 0;
        video.value.play?.().catch(() => {});
    }
});
</script>
