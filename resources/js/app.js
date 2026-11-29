import { createApp } from 'vue';
import App from './App.vue';
import router from './router';

// Paleta de color: la nueva es la predeterminada. La anterior se recupera con
// localStorage.setItem('paleta', 'clasico') y recargando (o quitando la clave para volver a la nueva).
try {
    const paleta = localStorage.getItem('paleta');
    if (paleta) document.documentElement.dataset.paleta = paleta;
} catch { /* sin almacenamiento: paleta por defecto */ }

createApp(App)
    .use(router)
    .mount('#app');