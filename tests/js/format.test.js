import { describe, expect, it } from 'vitest';
import { defaultSpeed } from '../../resources/js/services/characterRules';
import { errorText, normalize, pluralize, signed } from '../../resources/js/services/format';

describe('format', () => {
    it('signs numbers', () => {
        expect(signed(3)).toBe('+3');
        expect(signed(0)).toBe('+0');
        expect(signed(-2)).toBe('-2');
        expect(signed(null)).toBe('—');
    });

    it('normalizes text without accents or case', () => {
        expect(normalize('Árbol Ñandú')).toBe('arbol nandu');
        expect(normalize(null)).toBe('');
    });

    it('extracts API errors', () => {
        expect(errorText({ response: { data: { errors: { a: ['Uno'], b: ['Dos'] } } } }, 'x')).toBe('Uno Dos');
        expect(errorText({ response: { data: { message: 'Mensaje' } } }, 'x')).toBe('Mensaje');
        expect(errorText({}, 'Por defecto')).toBe('Por defecto');
    });

    it('pluralizes', () => {
        expect(pluralize(1, 'campaña', 'campañas')).toBe('1 campaña');
        expect(pluralize(3, 'campaña', 'campañas')).toBe('3 campañas');
    });
});

describe('defaultSpeed', () => {
    it('matches the server rules', () => {
        expect(defaultSpeed('dwarf', '')).toBe(25);
        expect(defaultSpeed('halfling', '')).toBe(25);
        expect(defaultSpeed('gnome', 'rock-gnome')).toBe(25);
        expect(defaultSpeed('elf', 'wood-elf')).toBe(35);
        expect(defaultSpeed('human', '')).toBe(30);
        expect(defaultSpeed('', '')).toBe(30);
    });
});
