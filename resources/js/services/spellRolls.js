import api from './api';
import { rollD20, rollDice } from './dice';

const spells = new Map();

/** Ficha de un conjuro de la API 2014 (se pide una sola vez por sesión). */
export async function fetchSpell(index) {
    if (!spells.has(index)) {
        const { data } = await api.get(`/dnd/spells/${index}`);
        spells.set(index, data);
    }

    return spells.get(index);
}

/** Convierte «2d6+3» en {count, sides, modifier}; devuelve null si no es una expresión de dados. */
export function parseDice(expression) {
    const match = String(expression || '').match(/(\d+)d(\d+)(?:\s*([+-])\s*(\d+))?/i);
    if (!match) return null;

    return {
        count: Number(match[1]),
        sides: Number(match[2]),
        modifier: match[4] ? (match[3] === '-' ? -1 : 1) * Number(match[4]) : 0,
    };
}

/**
 * Opciones de daño o curación de un conjuro: [{ key, dice, label }].
 * `key` es el nivel de espacio o el nivel de personaje al que corresponde.
 */
export function spellDamageOptions(spell) {
    const damage = spell?.damage;
    const heal = spell?.heal_at_slot_level;
    const source = damage?.damage_at_slot_level || damage?.damage_at_character_level || heal || null;
    if (!source) return { kind: null, type: '', entries: [] };

    const kind = damage?.damage_at_character_level ? 'character' : 'slot';
    const entries = Object.entries(source)
        .map(([key, dice]) => ({ key: Number(key), dice }))
        .sort((a, b) => a.key - b.key);

    return { kind, type: heal ? 'curación' : (damage?.damage_type?.name || 'daño'), entries };
}

/** Entrada que corresponde a un nivel dado (el mayor que no lo supere). */
export function pickEntry(entries, level) {
    return [...entries].reverse().find((entry) => entry.key <= level) || entries[0] || null;
}

export function rollSpellAttack({ name, modifier = 0 }) {
    return rollD20({ label: `${name} · ataque de conjuro`, modifier });
}

// En un crítico se duplican los dados (no el modificador).
export function rollSpellDamage({ name, dice, type = 'daño', critical = false }) {
    const parsed = parseDice(dice);
    if (!parsed) return null;

    return rollDice({ label: `${name} · ${type}${critical ? ' (crítico)' : ''}`, ...parsed, count: parsed.count * (critical ? 2 : 1) });
}
