<?php

namespace Tests\Unit;

use App\Services\TurnOrder;
use PHPUnit\Framework\TestCase;

class TurnOrderTest extends TestCase
{
    private function combatants(): array
    {
        return [
            ['id' => 1, 'initiative' => 10, 'is_defeated' => false],
            ['id' => 2, 'initiative' => 18, 'is_defeated' => false],
            ['id' => 3, 'initiative' => null, 'is_defeated' => false],
            ['id' => 4, 'initiative' => 10, 'is_defeated' => false],
        ];
    }

    public function test_sort_puts_highest_initiative_first_ties_by_id_and_no_initiative_last(): void
    {
        $ids = TurnOrder::sort($this->combatants())->pluck('id')->all();

        $this->assertSame([2, 1, 4, 3], $ids);
    }

    public function test_first_skips_defeated_combatants(): void
    {
        $combatants = $this->combatants();
        $combatants[1]['is_defeated'] = true;

        $this->assertSame(1, TurnOrder::first($combatants)['id']);
    }

    public function test_first_is_null_when_everyone_is_defeated(): void
    {
        $combatants = array_map(fn ($c) => ['is_defeated' => true] + $c, $this->combatants());

        $this->assertNull(TurnOrder::first($combatants));
    }

    public function test_next_moves_down_the_order_without_a_new_round(): void
    {
        [$next, $newRound] = TurnOrder::next($this->combatants(), 2);

        $this->assertSame(1, $next['id']);
        $this->assertFalse($newRound);
    }

    public function test_next_wraps_to_the_top_and_starts_a_new_round(): void
    {
        [$next, $newRound] = TurnOrder::next($this->combatants(), 3);

        $this->assertSame(2, $next['id']);
        $this->assertTrue($newRound);
    }

    public function test_next_skips_defeated_combatants(): void
    {
        $combatants = $this->combatants();
        $combatants[0]['is_defeated'] = true; // id 1

        [$next] = TurnOrder::next($combatants, 2);

        $this->assertSame(4, $next['id']);
    }

    public function test_next_with_a_single_survivor_returns_it_again_in_a_new_round(): void
    {
        $combatants = [
            ['id' => 1, 'initiative' => 12, 'is_defeated' => false],
            ['id' => 2, 'initiative' => 8, 'is_defeated' => true],
        ];

        [$next, $newRound] = TurnOrder::next($combatants, 1);

        $this->assertSame(1, $next['id']);
        $this->assertTrue($newRound);
    }

    public function test_next_without_a_current_combatant_starts_at_the_top(): void
    {
        [$next, $newRound] = TurnOrder::next($this->combatants(), null);

        $this->assertSame(2, $next['id']);
        $this->assertFalse($newRound);
    }

    public function test_next_is_null_without_combatants_or_when_all_are_defeated(): void
    {
        $this->assertSame([null, false], TurnOrder::next([], null));

        $defeated = [['id' => 1, 'initiative' => 5, 'is_defeated' => true]];
        $this->assertSame([null, false], TurnOrder::next($defeated, 1));
    }
}
