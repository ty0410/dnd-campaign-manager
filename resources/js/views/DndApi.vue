<template>
    <main class="srd-page">
        <header class="page-header">
            <h1>API</h1>
        </header>

        <div class="tab-bar" role="tablist" aria-label="Categorías">
            <button v-for="entry in categories" :key="entry.key" type="button" role="tab" class="tab" :class="{ 'is-active': category.key === entry.key }" :aria-selected="category.key === entry.key" @click="selectCategory(entry)"><AppIcon :name="entry.icon" /> {{ entry.label }}</button>
        </div>

        <div class="srd-layout">
            <section class="srd-list" :aria-label="`Listado de ${category.label}`">
                <div class="search-field">
                    <AppIcon name="search" />
                    <input v-model.trim="search" type="search" :placeholder="`Buscar en ${category.label.toLowerCase()}...`" aria-label="Buscar">
                </div>

                <div v-if="config" class="srd-filters" role="group" aria-label="Filtros">
                    <label class="filter-field"><span>Orden</span>
                        <select v-model="sortKey">
                            <option v-for="sort in config.sorts" :key="sort.value" :value="sort.value">{{ sort.label }}</option>
                        </select>
                    </label>
                    <template v-if="enriched">
                        <label v-for="filter in config.filters" :key="filter.key" class="filter-field" :class="{ 'is-set': active[filter.key] }"><span>{{ filter.label }}</span>
                            <select v-model="active[filter.key]">
                                <option value="">Todos</option>
                                <option v-for="option in filter.options" :key="option.value" :value="option.value">{{ option.label }}</option>
                            </select>
                        </label>
                    </template>
                    <span v-else-if="enriching" class="srd-filters-note">Cargando filtros...</span>
                    <button v-if="filtersActive" type="button" class="chip-button" @click="clearFilters"><AppIcon name="x" /> Limpiar</button>
                </div>

                <p class="list-count">{{ loadingList ? 'Cargando...' : `${filtered.length} de ${items.length}` }}</p>
                <p v-if="listError" class="error-message" role="alert">{{ listError }}</p>
                <ul ref="listEl" class="srd-items">
                    <li v-for="item in visible" :key="item.index">
                        <button type="button" class="srd-item" :class="{ 'is-selected': selected?.index === item.index }" :data-index="item.index" @click="openItem(item)">
                            <span>{{ item.name }}</span>
                            <small v-if="metaOf(item)">{{ metaOf(item) }}</small>
                        </button>
                    </li>
                </ul>
                <button v-if="filtered.length > limit" class="secondary-button" type="button" @click="limit += 60">Mostrar más ({{ filtered.length - limit }})</button>
            </section>

            <article class="srd-detail" aria-live="polite" @touchstart.passive="onTouchStart" @touchend.passive="onTouchEnd">
                <p v-if="!selected && !loadingDetail" class="empty-hint">Elige un elemento del listado.</p>

                <nav v-if="selected" class="srd-slider" aria-label="Navegar por el listado">
                    <button type="button" class="icon-button" :disabled="!canSlide(-1)" aria-label="Anterior" title="Anterior (↑ o ←)" @click="slide(-1)"><AppIcon name="chevron" class="icon-up" /></button>
                    <span>{{ position }} / {{ filtered.length }}</span>
                    <button type="button" class="icon-button" :disabled="!canSlide(1)" aria-label="Siguiente" title="Siguiente (↓ o →)" @click="slide(1)"><AppIcon name="chevron" /></button>
                </nav>

                <p v-if="loadingDetail" class="empty-hint">Cargando...</p>
                <p v-if="detailError" class="error-message" role="alert">{{ detailError }}</p>

                <Transition :name="direction > 0 ? 'srd-next' : 'srd-prev'" mode="out-in">
                    <div v-if="detail && !loadingDetail" :key="detail.index" class="srd-card">
                        <img v-if="imageUrl" class="srd-image" :src="imageUrl" :alt="detail.name" loading="lazy" @error="imageFailed = true">

                        <MonsterStatBlock v-if="category.key === 'monsters'" :monster="detail" />

                        <template v-else>
                            <h2>{{ detail.name || selected?.name }}</h2>
                            <dl v-if="facts.length" class="sheet-facts">
                                <div v-for="fact in facts" :key="fact.label"><dt>{{ fact.label }}</dt><dd>{{ fact.value }}</dd></div>
                            </dl>
                            <AttackRoller v-if="rollable" :key="detail.index" :name="detail.name" :attackable="rollable.attackable" :damage-options="rollable.options" :damage-type="rollable.type" :level-label="rollable.levelLabel" :save-text="rollable.saveText" />
                            <section v-for="block in blocks" :key="block.title" class="sheet-block">
                                <h3>{{ block.title }}</h3>
                                <p v-for="(line, index) in block.lines" :key="index" class="sheet-text"><RollText :text="line" :label="detail.name" /></p>
                            </section>
                        </template>
                    </div>
                </Transition>
            </article>
        </div>

        <RouterLink class="back-link" to="/dashboard"><AppIcon name="back" /> Volver al dashboard</RouterLink>
    </main>
</template>

<script setup>
import { normalize } from '../services/format';
import { computed, nextTick, onBeforeUnmount, onMounted, reactive, ref, watch } from 'vue';
import { RouterLink } from 'vue-router';
import api from '../services/api';
import AppIcon from '../components/AppIcon.vue';
import MonsterStatBlock from '../components/MonsterStatBlock.vue';
import AttackRoller from '../components/AttackRoller.vue';
import RollText from '../components/RollText.vue';
import { spellDamageOptions } from '../services/spellRolls';
import { SRD_FILTERS, applySrdFilters } from '../services/srdFilters';

const categories = [
    { key: 'races', label: 'Razas', path: '/dnd/races', icon: 'npc' },
    { key: 'subraces', label: 'Subrazas', path: '/dnd/subraces', icon: 'users' },
    { key: 'classes', label: 'Clases', path: '/dnd/classes', icon: 'sword' },
    { key: 'backgrounds', label: 'Trasfondos', path: '/dnd/backgrounds', icon: 'scroll' },
    { key: 'spells', label: 'Conjuros', path: '/dnd/spells', catalog: '/dnd/spells-catalog', icon: 'wand' },
    { key: 'monsters', label: 'Monstruos', path: '/dnd/monsters', catalog: '/dnd/monsters-catalog', icon: 'skull' },
    { key: 'equipment', label: 'Equipo', path: '/dnd/equipment', catalog: '/dnd/equipment-catalog', icon: 'bag' },
];

const category = ref(categories[0]);
const items = ref([]);
const search = ref('');
const limit = ref(60);
const loadingList = ref(false);
const listError = ref('');

const selected = ref(null);
const detail = ref(null);
const loadingDetail = ref(false);
const detailError = ref('');

// Los listados se piden una vez por categoría.
const cache = {};
const enrichedCache = {};

const config = computed(() => SRD_FILTERS[category.value.key] || null);
const sortKey = ref('name');
const active = reactive({});
const enriched = ref(false);
const enriching = ref(false);
const filtersActive = computed(() => Object.values(active).some(Boolean));
const metaOf = (item) => (enriched.value ? config.value?.meta(item) : '');

const filtered = computed(() => {
    const term = normalize(search.value);
    const base = term ? items.value.filter((item) => normalize(item.name).includes(term)) : items.value;
    return config.value ? applySrdFilters(category.value.key, base, active, sortKey.value) : base;
});
const visible = computed(() => filtered.value.slice(0, limit.value));

function clearFilters() { Object.keys(active).forEach((key) => { active[key] = ''; }); }

// Al cambiar de filtro o de orden se vuelve al principio de la lista.
watch([sortKey, search, () => ({ ...active })], () => { limit.value = 60; });

async function selectCategory(entry) {
    category.value = entry;
    search.value = ''; limit.value = 60; sortKey.value = 'name'; clearFilters();
    selected.value = null; detail.value = null; detailError.value = '';
    await loadList();
}

async function loadList() {
    listError.value = '';
    const key = category.value.key;
    enriched.value = !!enrichedCache[key];
    if (cache[key]) { items.value = enrichedCache[key] || cache[key]; return; }

    loadingList.value = true; items.value = [];
    try {
        const { data } = await api.get(category.value.path);
        const list = Array.isArray(data) ? data : (data.results || []);
        cache[key] = list;
        if (category.value.key === key) items.value = list;
    } catch {
        listError.value = 'No se pudo cargar el listado. Inténtalo de nuevo en unos segundos.';
        return;
    } finally { loadingList.value = false; }

    enrich(category.value);
}

// Segunda carga, más lenta la primera vez: añade nivel, escuela, CR, tipo... para poder filtrar.
async function enrich(entry) {
    if (!entry.catalog || enrichedCache[entry.key]) return;
    enriching.value = true;
    try {
        const { data } = await api.get(entry.catalog, { timeout: 120000 });
        if (!data.results?.some((row) => Object.keys(row).length > 2)) return;
        enrichedCache[entry.key] = data.results;
        if (category.value.key === entry.key) { items.value = data.results; enriched.value = true; }
    } catch { /* sin filtros: el listado sigue funcionando */ } finally { enriching.value = false; }
}

async function openItem(item, step = 0) {
    direction.value = step || 1;
    imageFailed.value = false;
    selected.value = item; detail.value = null; detailError.value = ''; loadingDetail.value = true;
    try {
        const { data } = await api.get(`${category.value.path}/${item.index}`);
        detail.value = data;
    } catch {
        detailError.value = 'No se pudo cargar este elemento.';
    } finally { loadingDetail.value = false; }
}

// ---- Presentación genérica del JSON de la API ------------------------------
const LABELS = {
    hit_die: 'Dado de golpe', size: 'Tamaño', speed: 'Velocidad', type: 'Tipo',
    level: 'Nivel', school: 'Escuela', range: 'Alcance', duration: 'Duración', casting_time: 'Tiempo de lanzamiento',
    components: 'Componentes', ritual: 'Ritual', concentration: 'Concentración', armor_class: 'Clase de armadura',
    hit_points: 'Puntos de golpe', challenge_rating: 'Desafío', cost: 'Coste', weight: 'Peso',
    equipment_category: 'Categoría', gear_category: 'Tipo de equipo', weapon_category: 'Categoría de arma',
    weapon_range: 'Alcance del arma', category_range: 'Alcance', ability_score_bonuses: 'Bonos de característica',
    language_desc: 'Idiomas', age: 'Edad', size_description: 'Tamaño', speed_walk: 'Velocidad',
};

const label = (key) => LABELS[key] || key.replaceAll('_', ' ').replace(/^./, (c) => c.toUpperCase());

const nameOf = (value) => (value && typeof value === 'object' ? (value.name ?? value.desc ?? '') : value);

function scalar(value) {
    if (value === null || value === undefined || value === '') return '';
    if (typeof value === 'boolean') return value ? 'Sí' : 'No';
    if (Array.isArray(value)) {
        const parts = value.map((entry) => (typeof entry === 'object' ? nameOf(entry) : entry)).filter((entry) => entry !== '' && entry !== undefined);
        return parts.length && parts.every((part) => typeof part !== 'object') ? parts.join(', ') : '';
    }
    if (typeof value === 'object') {
        if (value.name) return value.name;
        if ('quantity' in value && 'unit' in value) return `${value.quantity} ${value.unit}`;
        return '';
    }
    return String(value);
}

const SKIP = new Set(['image', 'attack_type', 'dc', 'damage', 'heal_at_slot_level', 'two_handed_damage', 'alignment', 'index', 'name', 'url', 'updated_at', 'desc', 'higher_level', 'special_abilities', 'actions', 'legendary_actions', 'reactions', 'proficiencies', 'starting_equipment', 'class_levels', 'spellcasting', 'multi_classing', 'subclasses', 'starting_proficiencies', 'starting_proficiency_options', 'traits', 'language_options', 'ability_bonus_options', 'feature', 'feature_name']);

const facts = computed(() => {
    const data = detail.value || {};
    return Object.entries(data)
        .filter(([key]) => !SKIP.has(key))
        .map(([key, value]) => ({ label: label(key), value: scalar(value) }))
        .filter((fact) => fact.value !== '' && String(fact.value).length <= 140);
});

const toLines = (value) => {
    if (Array.isArray(value)) return value.flatMap((entry) => (typeof entry === 'string' ? [entry] : entry?.desc ? [`${entry.name ? `${entry.name}. ` : ''}${Array.isArray(entry.desc) ? entry.desc.join(' ') : entry.desc}`] : entry?.name ? [entry.name] : []));
    return typeof value === 'string' ? [value] : [];
};

const blocks = computed(() => {
    const data = detail.value || {};
    const list = [];
    const add = (title, value) => { const lines = toLines(value); if (lines.length) list.push({ title, lines }); };

    add('Descripción', data.desc);
    add('A niveles superiores', data.higher_level);
    add('Rasgos', data.traits);
    add('Capacidades especiales', data.special_abilities);
    add('Acciones', data.actions);
    add('Acciones legendarias', data.legendary_actions);
    add('Reacciones', data.reactions);
    add('Competencias', (data.proficiencies || []).map((entry) => entry.name || entry.proficiency?.name).filter(Boolean));
    add('Equipo inicial', (data.starting_equipment || []).map((entry) => `${entry.quantity ?? 1}× ${entry.equipment?.name || ''}`));
    add('Subclases', (data.subclasses || []).map((entry) => entry.name));
    add('Rasgo de trasfondo', data.feature ? [{ name: data.feature.name, desc: data.feature.desc }] : []);
    add('Idiomas', data.language_desc);
    add('Edad', data.age);
    add('Tamaño', data.size_description);

    return list;
});

// ---- Deslizar por el listado (botones, flechas del teclado o gesto táctil) -----
const direction = ref(1);
const imageFailed = ref(false);
const IMAGE_HOST = 'https://www.dnd5eapi.co';

const position = computed(() => filtered.value.findIndex((item) => item.index === selected.value?.index) + 1);
const canSlide = (step) => {
    const target = position.value - 1 + step;
    return position.value > 0 && target >= 0 && target < filtered.value.length;
};

const listEl = ref(null);

function slide(step) {
    if (!canSlide(step)) return;
    const target = position.value - 1 + step;
    if (target >= limit.value) limit.value = target + 30;
    openItem(filtered.value[target], step);
    nextTick(() => listEl.value?.querySelector('.is-selected')?.scrollIntoView({ block: 'nearest', behavior: 'smooth' }));
}

function onKey(event) {
    if (!selected.value || ['INPUT', 'TEXTAREA', 'SELECT'].includes(event.target?.tagName)) return;
    const step = { ArrowRight: 1, ArrowDown: 1, ArrowLeft: -1, ArrowUp: -1 }[event.key];
    if (!step) return;
    event.preventDefault();
    slide(step);
}

let touchX = null;
const onTouchStart = (event) => { touchX = event.changedTouches[0].clientX; };
const onTouchEnd = (event) => {
    if (touchX === null) return;
    const delta = event.changedTouches[0].clientX - touchX;
    touchX = null;
    if (Math.abs(delta) > 70) slide(delta < 0 ? 1 : -1);
};

// Imagen que incluya la API (los monstruos la traen en `image`).
const imageUrl = computed(() => {
    const image = detail.value?.image;
    if (!image || imageFailed.value) return '';
    return /^https?:/.test(image) ? image : `${IMAGE_HOST}${image}`;
});

// Tiradas de conjuros y armas del catálogo.
const rollable = computed(() => {
    const data = detail.value;
    if (!data) return null;

    if (category.value.key === 'spells') {
        const { kind, type, entries } = spellDamageOptions(data);
        const attackable = !!data.attack_type;
        const saveText = data.dc ? `Salvación de ${nameOf(data.dc.dc_type)}${data.dc.dc_success ? ` (si se supera: ${{ half: 'mitad de daño', none: 'sin efecto' }[data.dc.dc_success] || data.dc.dc_success})` : ''}. CD = 8 + competencia + característica de lanzamiento.` : '';
        return attackable || entries.length || saveText
            ? { attackable, options: entries, type, levelLabel: kind === 'character' ? 'Nivel de personaje' : 'Nivel de espacio', saveText }
            : null;
    }

    if (category.value.key === 'equipment' && data.weapon_category) {
        const options = [];
        if (data.damage?.damage_dice) options.push({ key: 1, dice: data.damage.damage_dice });
        if (data.two_handed_damage?.damage_dice) options.push({ key: 2, dice: data.two_handed_damage.damage_dice });
        return { attackable: true, options, type: nameOf(data.damage?.damage_type) || 'daño', levelLabel: 'Manos (1 = una, 2 = dos)', saveText: '' };
    }

    return null;
});

onMounted(() => { loadList(); window.addEventListener('keydown', onKey); });
onBeforeUnmount(() => window.removeEventListener('keydown', onKey));
</script>
