import { afterEach, describe, expect, it, vi } from 'vitest';

vi.mock('../../resources/js/services/api', () => ({ default: { get: vi.fn() } }));

import api from '../../resources/js/services/api';
import { closeDice, diceState } from '../../resources/js/services/dice';
import { fetchSpell, parseDice, pickEntry, rollSpellAttack, rollSpellDamage, spellDamageOptions } from '../../resources/js/services/spellRolls';

afterEach(() => { vi.restoreAllMocks(); closeDice(); });

describe('parseDice', () => {
    it('parses plain, positive and negative modifiers', () => {
        expect(parseDice('2d6')).toEqual({ count: 2, sides: 6, modifier: 0 });
        expect(parseDice('1d8 + 3')).toEqual({ count: 1, sides: 8, modifier: 3 });
        expect(parseDice('3d4-1')).toEqual({ count: 3, sides: 4, modifier: -1 });
    });

    it('returns null when there is no dice expression', () => {
        expect(parseDice('')).toBeNull();
        expect(parseDice('sin dados')).toBeNull();
        expect(parseDice(null)).toBeNull();
    });
});

describe('spellDamageOptions / pickEntry', () => {
    const fireball = { damage: { damage_type: { name: 'Fire' }, damage_at_slot_level: { 3: '8d6', 4: '9d6', 5: '10d6' } } };
    const firebolt = { damage: { damage_type: { name: 'Fire' }, damage_at_character_level: { 1: '1d10', 5: '2d10', 11: '3d10', 17: '4d10' } } };

    it('reads damage by slot level', () => {
        const { kind, type, entries } = spellDamageOptions(fireball);
        expect(kind).toBe('slot');
        expect(type).toBe('Fire');
        expect(entries.map((e) => e.dice)).toEqual(['8d6', '9d6', '10d6']);
    });

    it('reads damage by character level and sorts it', () => {
        const { kind, entries } = spellDamageOptions(firebolt);
        expect(kind).toBe('character');
        expect(pickEntry(entries, 1).dice).toBe('1d10');
        expect(pickEntry(entries, 10).dice).toBe('2d10');
        expect(pickEntry(entries, 20).dice).toBe('4d10');
    });

    it('treats healing as curación', () => {
        const { type, entries } = spellDamageOptions({ heal_at_slot_level: { 1: '1d8', 2: '2d8' } });
        expect(type).toBe('curación');
        expect(entries).toHaveLength(2);
    });

    it('returns no entries for spells without damage', () => {
        expect(spellDamageOptions({})).toEqual({ kind: null, type: '', entries: [] });
        expect(pickEntry([], 5)).toBeNull();
    });

    it('uses the first entry when the level is below the minimum', () => {
        expect(pickEntry([{ key: 3, dice: '8d6' }], 1).dice).toBe('8d6');
    });
});

describe('rolls', () => {
    it('spell attack adds the bonus', () => {
        vi.spyOn(Math, 'random').mockReturnValue(0.5);
        const result = rollSpellAttack({ name: 'Rayo de fuego', modifier: 7 });
        expect(result.total).toBe(18);
        expect(diceState.result.label).toContain('Rayo de fuego');
    });

    it('spell damage rolls the dice', () => {
        vi.spyOn(Math, 'random').mockReturnValue(0.99);
        expect(rollSpellDamage({ name: 'Bola de fuego', dice: '8d6', type: 'fuego' }).total).toBe(48);
    });

    it('spell damage ignores invalid expressions', () => {
        expect(rollSpellDamage({ name: 'X', dice: 'nada' })).toBeNull();
    });
});

describe('fetchSpell', () => {
    it('requests each spell only once', async () => {
        api.get.mockResolvedValue({ data: { index: 'fireball' } });
        await fetchSpell('fireball');
        await fetchSpell('fireball');
        expect(api.get).toHaveBeenCalledTimes(1);
        expect(api.get).toHaveBeenCalledWith('/dnd/spells/fireball');
    });
});
