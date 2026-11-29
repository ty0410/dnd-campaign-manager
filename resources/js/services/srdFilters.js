// Filtros y ordenación de la consulta de reglas (conjuros, monstruos y equipo).
// Los datos salen de /dnd/*-catalog (nivel, escuela, CR, tipo...).

export const SCHOOLS = {
    abjuration: 'Abjuración', conjuration: 'Conjuración', divination: 'Adivinación', enchantment: 'Encantamiento',
    evocation: 'Evocación', illusion: 'Ilusión', necromancy: 'Nigromancia', transmutation: 'Transmutación',
};
export const SIZES = { Tiny: 'Diminuto', Small: 'Pequeño', Medium: 'Mediano', Large: 'Grande', Huge: 'Enorme', Gargantuan: 'Gigantesco' };
const SIZE_ORDER = Object.keys(SIZES);
export const MONSTER_TYPES = {
    aberration: 'Aberración', beast: 'Bestia', celestial: 'Celestial', construct: 'Constructo', dragon: 'Dragón', elemental: 'Elemental',
    fey: 'Feérico', fiend: 'Infernal', giant: 'Gigante', humanoid: 'Humanoide', monstrosity: 'Monstruosidad', ooze: 'Cieno', plant: 'Planta', undead: 'No muerto',
};
export const EQUIPMENT_GROUPS = {
    weapon: 'Armas', armor: 'Armaduras', shield: 'Escudos', tools: 'Herramientas', 'adventuring-gear': 'Equipo de aventura', 'mounts-and-vehicles': 'Monturas y vehículos',
};
const SUBTYPES = {
    Simple: 'Simple', Martial: 'Marcial', Light: 'Ligera', Medium: 'Media', Heavy: 'Pesada', Shield: 'Escudo',
};
export const CLASSES = {
    bard: 'Bardo', cleric: 'Clérigo', druid: 'Druida', paladin: 'Paladín', ranger: 'Explorador', sorcerer: 'Hechicero', warlock: 'Brujo', wizard: 'Mago',
};
const SAVES = { str: 'FUE', dex: 'DES', con: 'CON', int: 'INT', wis: 'SAB', cha: 'CAR' };

export function formatCr(value) {
    if (value === undefined || value === null) return '';
    return { 0.125: '1/8', 0.25: '1/4', 0.5: '1/2' }[value] ?? String(value);
}
const levelLabel = (level) => (level === 0 ? 'Truco' : `Nivel ${level}`);
const byName = (a, b) => a.name.localeCompare(b.name, 'es');
const options = (map) => Object.entries(map).map(([value, label]) => ({ value, label }));

const CR_RANGES = [
    { value: '0-0.5', label: 'CR 0 a 1/2', min: 0, max: 0.5 },
    { value: '1-4', label: 'CR 1 a 4', min: 1, max: 4 },
    { value: '5-10', label: 'CR 5 a 10', min: 5, max: 10 },
    { value: '11-16', label: 'CR 11 a 16', min: 11, max: 16 },
    { value: '17-30', label: 'CR 17 o más', min: 17, max: 30 },
];

const spells = {
    sorts: [
        { value: 'name', label: 'A-Z', fn: byName },
        { value: 'name-desc', label: 'Z-A', fn: (a, b) => byName(b, a) },
        { value: 'level', label: 'Nivel', fn: (a, b) => (a.level - b.level) || byName(a, b) },
        { value: 'school', label: 'Escuela', fn: (a, b) => String(a.school).localeCompare(String(b.school)) || byName(a, b) },
    ],
    filters: [
        { key: 'level', label: 'Nivel', options: Array.from({ length: 10 }, (_, level) => ({ value: String(level), label: levelLabel(level) })), test: (i, v) => String(i.level) === v },
        { key: 'school', label: 'Escuela', options: options(SCHOOLS), test: (i, v) => i.school === v },
        { key: 'class', label: 'Clase', options: options(CLASSES), test: (i, v) => i.classes?.includes(v) },
        { key: 'flag', label: 'Características', options: [{ value: 'concentration', label: 'Concentración' }, { value: 'ritual', label: 'Ritual' }, { value: 'attack', label: 'Tirada de ataque' }, { value: 'save', label: 'Salvación' }], test: (i, v) => !!i[v] },
    ],
    meta: (i) => [levelLabel(i.level), SCHOOLS[i.school]].filter(Boolean).join(' · '),
};

const monsters = {
    sorts: [
        { value: 'name', label: 'A-Z', fn: byName },
        { value: 'name-desc', label: 'Z-A', fn: (a, b) => byName(b, a) },
        { value: 'cr', label: 'CR (menor a mayor)', fn: (a, b) => (a.cr - b.cr) || byName(a, b) },
        { value: 'cr-desc', label: 'CR (mayor a menor)', fn: (a, b) => (b.cr - a.cr) || byName(a, b) },
        { value: 'size', label: 'Tamaño', fn: (a, b) => (SIZE_ORDER.indexOf(a.size) - SIZE_ORDER.indexOf(b.size)) || byName(a, b) },
    ],
    filters: [
        { key: 'cr', label: 'Desafío', options: CR_RANGES.map(({ value, label }) => ({ value, label })), test: (i, v) => { const r = CR_RANGES.find((x) => x.value === v); return i.cr >= r.min && i.cr <= r.max; } },
        { key: 'type', label: 'Tipo', options: options(MONSTER_TYPES), test: (i, v) => String(i.type).toLowerCase().startsWith(v) },
        { key: 'size', label: 'Tamaño', options: options(SIZES), test: (i, v) => i.size === v },
    ],
    meta: (i) => [i.cr !== undefined ? `CR ${formatCr(i.cr)}` : '', MONSTER_TYPES[String(i.type).toLowerCase().split(' ')[0]] || i.type].filter(Boolean).join(' · '),
};

const equipment = {
    sorts: [
        { value: 'name', label: 'A-Z', fn: byName },
        { value: 'name-desc', label: 'Z-A', fn: (a, b) => byName(b, a) },
        { value: 'group', label: 'Categoría', fn: (a, b) => String(a.group).localeCompare(String(b.group)) || byName(a, b) },
    ],
    filters: [
        { key: 'group', label: 'Categoría', options: options(EQUIPMENT_GROUPS), test: (i, v) => i.group === v },
        { key: 'sub', label: 'Subtipo', options: [...options(SUBTYPES).filter((o) => o.value !== 'Shield'), { value: 'Ranged', label: 'A distancia' }, { value: 'Melee', label: 'Cuerpo a cuerpo' }], test: (i, v) => i.sub === v || i.melee === v },
    ],
    meta: (i) => [EQUIPMENT_GROUPS[i.group], SUBTYPES[i.sub] || i.sub].filter(Boolean).join(' · '),
};

export const SRD_FILTERS = { spells, monsters, equipment };

/** Aplica filtros activos {clave: valor} y orden; devuelve una lista nueva. */
export function applySrdFilters(kind, items, active, sortKey) {
    const config = SRD_FILTERS[kind];
    if (!config) return items;

    let list = items;
    for (const filter of config.filters) {
        const value = active[filter.key];
        if (value) list = list.filter((item) => filter.test(item, value));
    }

    const sort = config.sorts.find((entry) => entry.value === sortKey) || config.sorts[0];
    return [...list].sort(sort.fn);
}

export const saveLabel = (key) => SAVES[key] || key;
