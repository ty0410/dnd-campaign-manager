import { describe, expect, it, vi } from 'vitest';

vi.mock('../../resources/js/services/api', () => ({ default: { get: vi.fn() } }));

import { groupMonsters } from '../../resources/js/services/monsters';

describe('groupMonsters', () => {
    it('groups numbered combatants of the same monster', () => {
        const groups = groupMonsters([
            { id: 1, name: 'Goblin 1', monster_index: 'goblin' },
            { id: 2, name: 'Goblin 2', monster_index: 'goblin' },
            { id: 3, name: 'Bugbear', monster_index: 'bugbear' },
        ]);

        expect(groups).toHaveLength(2);
        // Los grupos salen ordenados alfabéticamente.
        expect(groups[0]).toMatchObject({ name: 'Bugbear', count: 1 });
        expect(groups[1]).toMatchObject({ name: 'Goblin', count: 2 });
    });

    it('groups custom monsters (without index) by name and handles empty input', () => {
        const custom = groupMonsters([{ id: 1, name: 'Sombra 1' }, { id: 2, name: 'Sombra 1' }]);
        expect(custom).toHaveLength(1);
        expect(custom[0]).toMatchObject({ name: 'Sombra', count: 2 });
        expect(groupMonsters()).toEqual([]);
    });
});
