<?php

namespace App\Services;

use Illuminate\Support\Collection;

/**
 * Orden de turnos de un encuentro: mayor iniciativa primero, sin iniciativa al final y,
 * a igualdad, por orden de alta. Los combatientes derrotados no tienen turno.
 */
class TurnOrder
{
    /**
     * @param  iterable<object|array>  $combatants
     */
    public static function sort(iterable $combatants): Collection
    {
        return collect($combatants)
            ->sort(function ($a, $b) {
                $left = data_get($a, 'initiative') ?? -1;
                $right = data_get($b, 'initiative') ?? -1;

                return ($right <=> $left) ?: (data_get($a, 'id') <=> data_get($b, 'id'));
            })
            ->values();
    }

    /** Primer combatiente en pie, o null si no queda ninguno. */
    public static function first(iterable $combatants): mixed
    {
        return self::sort($combatants)->first(fn ($combatant) => ! data_get($combatant, 'is_defeated'));
    }

    /**
     * Siguiente turno a partir del combatiente actual.
     *
     * @return array{0: mixed, 1: bool} Combatiente que tiene el turno (null si todos están
     *                                  derrotados) y si se ha dado la vuelta a la lista (nueva ronda).
     */
    public static function next(iterable $combatants, ?int $currentId): array
    {
        $ordered = self::sort($combatants);
        $count = $ordered->count();

        if ($count === 0) {
            return [null, false];
        }

        $position = $currentId === null
            ? -1
            : $ordered->search(fn ($combatant) => (int) data_get($combatant, 'id') === $currentId);

        if ($position === false) {
            $position = -1;
        }

        for ($step = 1; $step <= $count; $step++) {
            $candidate = $ordered[($position + $step) % $count];

            if (! data_get($candidate, 'is_defeated')) {
                return [$candidate, ($position + $step) >= $count];
            }
        }

        return [null, false];
    }
}
