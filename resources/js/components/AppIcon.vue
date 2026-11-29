<template>
    <svg class="icon" viewBox="0 0 24 24" aria-hidden="true" focusable="false" v-html="paths[name]"></svg>
</template>

<script setup>
// Iconos de trazo (currentColor). Contenido estático definido aquí, nunca datos de usuario.
defineProps({
    name: { type: String, required: true },
});

const paths = {
    clock: '<circle cx="12" cy="12" r="9"/><path d="M12 7v5l3 2"/>',
    pin: '<path d="M12 21s-7-6.2-7-11a7 7 0 1 1 14 0c0 4.8-7 11-7 11z"/><circle cx="12" cy="10" r="2.5"/>',
    npc: '<circle cx="12" cy="8" r="3.5"/><path d="M5 20c0-3.9 3.1-6 7-6s7 2.1 7 6"/>',
    party: '<circle cx="9" cy="8" r="3.2"/><path d="M3 19c0-3.4 2.7-5.2 6-5.2s6 1.8 6 5.2"/><path d="M16 5.2a3.2 3.2 0 0 1 0 5.6"/><path d="M18 14.2c2 .6 3.4 2.1 3.4 4.8"/>',
    swords: '<path d="M14.5 17.5 4 7V4h3l10.5 10.5"/><path d="M13 19l6-6"/><path d="M16 16l4 4"/><path d="M19 21l2-2"/><path d="M9.5 17.5 20 7V4h-3L6.5 14.5"/><path d="M11 19l-6-6"/><path d="M8 16l-4 4"/><path d="M5 21l-2-2"/>',
    plus: '<path d="M12 5v14M5 12h14"/>',
    x: '<path d="M6 6l12 12M18 6 6 18"/>',
    arrow: '<path d="M5 12h14M13 6l6 6-6 6"/>',
    back: '<path d="M19 12H5M11 6l-6 6 6 6"/>',
    search: '<circle cx="11" cy="11" r="7"/><path d="m20 20-3.5-3.5"/>',
    cauldron: '<path d="M4 10h16"/><path d="M5.2 10c-.9 3.4.2 7.3 4.2 8.8h5.2c4-1.5 5.1-5.4 4.2-8.8"/><path d="M9 18.8 8 21.5M15 18.8l1 2.7"/><circle cx="9.5" cy="6.6" r="1.2"/><circle cx="14.2" cy="5" r="1"/><circle cx="12" cy="7.9" r=".7"/>',
    crown: '<path d="M3 8l4.5 4L12 5l4.5 7L21 8l-2 11H5z"/>',
    edit: '<path d="M4 20h4L19 9l-4-4L4 16z"/>',
    trash: '<path d="M4 7h16"/><path d="M10 11v6M14 11v6"/><path d="M6 7l1 12a1 1 0 0 0 1 1h8a1 1 0 0 0 1-1l1-12"/><path d="M9 7V4h6v3"/>',
    book: '<path d="M4 5.5A2.5 2.5 0 0 1 6.5 3H20v15H6.5A2.5 2.5 0 0 0 4 20.5z"/><path d="M4 20.5A2.5 2.5 0 0 0 6.5 23H20v-5"/>',
    shield: '<path d="M12 3l8 3v6c0 4.5-3.2 8-8 9-4.8-1-8-4.5-8-9V6z"/>',
    heart: '<path d="M12 20.5s-8-5.2-8-10.8A4.4 4.4 0 0 1 12 7a4.4 4.4 0 0 1 8 2.7c0 5.6-8 10.8-8 10.8z"/>',
    scroll: '<path d="M7 4h11a2 2 0 0 1 2 2v1H9"/><path d="M7 4a2 2 0 0 0-2 2v11a2 2 0 0 0 4 0V7"/><path d="M9 17v1a2 2 0 0 0 2 2h7a2 2 0 0 0 2-2v-1z"/>',
    lock: '<rect x="5" y="11" width="14" height="9" rx="2"/><path d="M8 11V8a4 4 0 0 1 8 0v3"/>',
    wand: '<path d="M4 20 15 9"/><path d="m14 4 1 2 2 1-2 1-1 2-1-2-2-1 2-1z"/><path d="m19 11 .6 1.2L21 13l-1.4.8L19 15l-.6-1.2L17 13l1.4-.8z"/>',
    skull: '<path d="M12 3a8 8 0 0 0-8 8c0 2.6 1.3 4 3 5v3h10v-3c1.7-1 3-2.4 3-5a8 8 0 0 0-8-8z"/><circle cx="9" cy="11.5" r="1.4"/><circle cx="15" cy="11.5" r="1.4"/><path d="M10.5 19v-2M13.5 19v-2"/>',
    bag: '<path d="M6 8h12l1.5 12h-15z"/><path d="M9 8V6a3 3 0 0 1 6 0v2"/><path d="M9.5 13h5"/>',
    dice: '<path d="M12 2.5 20 7v10l-8 4.5L4 17V7z"/><path d="M12 2.5v19M4 7l8 5 8-5"/>',
    users: '<circle cx="9" cy="8" r="3.2"/><path d="M3 19c0-3.4 2.7-5.2 6-5.2s6 1.8 6 5.2"/><path d="M16 5.2a3.2 3.2 0 0 1 0 5.6"/><path d="M18 14.2c2 .6 3.4 2.1 3.4 4.8"/>',
    flag: '<path d="M5 21V4"/><path d="M5 4h12l-2 4 2 4H5"/>',
    filter: '<path d="M4 5h16l-6 8v6l-4-2v-4z"/>',
    sort: '<path d="M7 4v16M7 20l-3-3M7 20l3-3"/><path d="M17 20V4M17 4l-3 3M17 4l3 3"/>',
    check: '<path d="m5 12.5 4.5 4.5L19 7.5"/>',
    camera: '<path d="M4 8h3l1.5-2h7L17 8h3v11H4z"/><circle cx="12" cy="13" r="3.5"/>',
    sword: '<path d="M14.5 17.5 4 7V4h3l10.5 10.5"/><path d="M13 19l6-6"/><path d="M16 16l4 4"/>',
    home: '<path d="M4 11 12 4l8 7"/><path d="M6 10v10h12V10"/><path d="M10 20v-5h4v5"/>',
    star: '<path d="M12 3l2.6 5.6 6.1.7-4.5 4.2 1.2 6L12 16.5 6.6 19.5l1.2-6L3.3 9.3l6.1-.7z"/>',
    boot: '<path d="M7 4h6v8l5 2.5V19H5v-4l2-1z"/>',
    gear: '<circle cx="12" cy="12" r="3"/><path d="M12 3v3M12 18v3M3 12h3M18 12h3M5.6 5.6l2.1 2.1M16.3 16.3l2.1 2.1M18.4 5.6l-2.1 2.1M7.7 16.3l-2.1 2.1"/>',
    chevron: '<path d="m6 9 6 6 6-6"/>',
    external: '<path d="M14 4h6v6"/><path d="M20 4 10 14"/><path d="M18 14v5a1 1 0 0 1-1 1H5a1 1 0 0 1-1-1V7a1 1 0 0 1 1-1h5"/>',
};
</script>
