<?php

namespace Tests\Unit;

use PHPUnit\Framework\TestCase;

/** La tabla de respaldo de armaduras debe cubrir las armaduras y el escudo del SRD. */
class ArmorClassTest extends TestCase
{
    public function test_fallback_table_covers_srd_armor(): void
    {
        $constant = new \ReflectionClassConstant(\App\Services\CharacterSheetCalculator::class, 'SRD_ARMOR');
        $table = $constant->getValue();

        foreach (['leather-armor', 'chain-mail', 'plate-armor', 'shield'] as $index) {
            $this->assertArrayHasKey($index, $table, "Falta {$index} en SRD_ARMOR");
        }
    }
}
