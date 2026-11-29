import { describe, expect, it } from 'vitest';
import { multiclassWarnings } from '../../resources/js/services/multiclass';

const scores = (map) => (key) => map[key] ?? 10;

describe('multiclassWarnings', () => {
    it('does not warn for a single class', () => {
        expect(multiclassWarnings(['wizard'], scores({}))).toEqual([]);
    });

    it('warns when a requirement is not met', () => {
        const warnings = multiclassWarnings(['wizard', 'paladin'], scores({ intelligence: 16, strength: 10, charisma: 10 }));
        expect(warnings.length).toBeGreaterThan(0);
    });

    it('does not warn when every requirement is met', () => {
        expect(multiclassWarnings(['wizard', 'paladin'], scores({ intelligence: 14, strength: 14, charisma: 14 }))).toEqual([]);
    });

    it('fighter only needs strength or dexterity', () => {
        expect(multiclassWarnings(['fighter', 'wizard'], scores({ dexterity: 14, intelligence: 14 }))).toEqual([]);
    });
});
