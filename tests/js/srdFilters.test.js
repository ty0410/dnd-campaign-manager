import { describe, expect, it } from 'vitest';
import { SRD_FILTERS, applySrdFilters, formatCr } from '../../resources/js/services/srdFilters';

const spells = [
    { index: 'fireball', name: 'Fireball', level: 3, school: 'evocation', classes: ['wizard', 'sorcerer'], concentration: false },
    { index: 'bless', name: 'Bless', level: 1, school: 'enchantment', classes: ['cleric', 'paladin'], concentration: true },
    { index: 'acid-splash', name: 'Acid Splash', level: 0, school: 'conjuration', classes: ['wizard'], concentration: false },
];

const monsters = [
    { index: 'goblin', name: 'Goblin', cr: 0.25, type: 'humanoid', size: 'Small' },
    { index: 'adult-red-dragon', name: 'Adult Red Dragon', cr: 17, type: 'dragon', size: 'Huge' },
    { index: 'wolf', name: 'Wolf', cr: 0.25, type: 'beast', size: 'Medium' },
    { index: 'ogre', name: 'Ogre', cr: 2, type: 'giant', size: 'Large' },
];

const names = (list) => list.map((item) => item.name);

describe('applySrdFilters', () => {
    it('sorts alphabetically by default and in reverse', () => {
        expect(names(applySrdFilters('spells', spells, {}, 'name'))).toEqual(['Acid Splash', 'Bless', 'Fireball']);
        expect(names(applySrdFilters('spells', spells, {}, 'name-desc'))).toEqual(['Fireball', 'Bless', 'Acid Splash']);
    });

    it('sorts spells by level', () => {
        expect(names(applySrdFilters('spells', spells, {}, 'level'))).toEqual(['Acid Splash', 'Bless', 'Fireball']);
    });

    it('filters spells by school, level, class and flag', () => {
        expect(names(applySrdFilters('spells', spells, { school: 'evocation' }, 'name'))).toEqual(['Fireball']);
        expect(names(applySrdFilters('spells', spells, { level: '0' }, 'name'))).toEqual(['Acid Splash']);
        expect(names(applySrdFilters('spells', spells, { class: 'wizard' }, 'name'))).toEqual(['Acid Splash', 'Fireball']);
        expect(names(applySrdFilters('spells', spells, { flag: 'concentration' }, 'name'))).toEqual(['Bless']);
    });

    it('combines filters', () => {
        expect(names(applySrdFilters('spells', spells, { class: 'wizard', level: '3' }, 'name'))).toEqual(['Fireball']);
    });

    it('filters monsters by challenge range, type and size', () => {
        expect(names(applySrdFilters('monsters', monsters, { cr: '0-0.5' }, 'name'))).toEqual(['Goblin', 'Wolf']);
        expect(names(applySrdFilters('monsters', monsters, { cr: '17-30' }, 'name'))).toEqual(['Adult Red Dragon']);
        expect(names(applySrdFilters('monsters', monsters, { type: 'beast' }, 'name'))).toEqual(['Wolf']);
        expect(names(applySrdFilters('monsters', monsters, { size: 'Large' }, 'name'))).toEqual(['Ogre']);
    });

    it('sorts monsters by challenge both ways and by size', () => {
        expect(names(applySrdFilters('monsters', monsters, {}, 'cr-desc'))[0]).toBe('Adult Red Dragon');
        expect(names(applySrdFilters('monsters', monsters, {}, 'cr'))[3]).toBe('Adult Red Dragon');
        expect(names(applySrdFilters('monsters', monsters, {}, 'size'))[0]).toBe('Goblin');
    });

    it('filters equipment by group', () => {
        const equipment = [{ name: 'Longsword', group: 'weapon', sub: 'Martial', melee: 'Melee' }, { name: 'Shield', group: 'shield', sub: 'Shield' }, { name: 'Rope', group: 'adventuring-gear' }];
        expect(names(applySrdFilters('equipment', equipment, { group: 'weapon' }, 'name'))).toEqual(['Longsword']);
        expect(names(applySrdFilters('equipment', equipment, { sub: 'Melee' }, 'name'))).toEqual(['Longsword']);
    });

    it('does not mutate the original list and ignores unknown categories', () => {
        const copy = [...spells];
        applySrdFilters('spells', spells, {}, 'level');
        expect(spells).toEqual(copy);
        expect(applySrdFilters('races', spells, {}, 'name')).toBe(spells);
    });
});

describe('labels', () => {
    it('formats fractional challenge ratings', () => {
        expect(formatCr(0.125)).toBe('1/8');
        expect(formatCr(0.5)).toBe('1/2');
        expect(formatCr(7)).toBe('7');
    });

    it('describes each item with level and school', () => {
        expect(SRD_FILTERS.spells.meta(spells[0])).toBe('Nivel 3 · Evocación');
        expect(SRD_FILTERS.spells.meta(spells[2])).toBe('Truco · Conjuración');
        expect(SRD_FILTERS.monsters.meta(monsters[0])).toBe('CR 1/4 · Humanoide');
    });
});
