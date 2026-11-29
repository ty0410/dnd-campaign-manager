import { afterEach, describe, expect, it, vi } from 'vitest';
import { closeDice, diceState, reroll, rollD20, rollDice, signed } from '../../resources/js/services/dice';

afterEach(() => { vi.restoreAllMocks(); closeDice(); });

describe('dice', () => {
    it('formats signed modifiers', () => {
        expect(signed(3)).toBe('+3');
        expect(signed(0)).toBe('+0');
        expect(signed(-2)).toBe('-2');
    });

    it('rolls a d20 and adds the modifier', () => {
        vi.spyOn(Math, 'random').mockReturnValue(0.5); // 11
        const result = rollD20({ label: 'Ataque', modifier: 11 });
        expect(result.natural).toBe(11);
        expect(result.total).toBe(22);
        expect(result.critical).toBeNull();
        expect(diceState.open).toBe(true);
    });

    it('flags natural 20 and natural 1', () => {
        vi.spyOn(Math, 'random').mockReturnValue(0.99);
        expect(rollD20().critical).toBe('success');
        vi.spyOn(Math, 'random').mockReturnValue(0);
        expect(rollD20().critical).toBe('failure');
    });

    it('takes the best/worst die with advantage/disadvantage', () => {
        const values = [0.0, 0.99]; // 1 y 20
        let i = 0;
        vi.spyOn(Math, 'random').mockImplementation(() => values[i++ % 2]);
        expect(rollD20({ mode: 'advantage' }).natural).toBe(20);
        expect(rollD20({ mode: 'disadvantage' }).natural).toBe(1);
    });

    it('rolls several dice with a modifier', () => {
        vi.spyOn(Math, 'random').mockReturnValue(0.99); // 6 en d6
        const result = rollDice({ count: 2, sides: 6, modifier: 3 });
        expect(result.dice).toEqual([6, 6]);
        expect(result.total).toBe(15);
    });

    it('rerolls the last request', () => {
        vi.spyOn(Math, 'random').mockReturnValue(0);
        rollD20({ modifier: 2 });
        reroll('advantage');
        expect(diceState.result.mode).toBe('advantage');
        expect(diceState.result.modifier).toBe(2);
    });
});
