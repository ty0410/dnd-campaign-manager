<?php

namespace Tests\Feature;

use App\Models\Campaign;
use App\Models\Character;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class CharacterModelTest extends TestCase
{
    use RefreshDatabase;

    private function make(array $attributes = []): Character
    {
        $user = User::factory()->create();
        $campaign = Campaign::create(['name' => 'Test', 'master_id' => $user->id]);

        return Character::create(array_merge([
            'campaign_id' => $campaign->id, 'user_id' => $user->id, 'name' => 'Aria', 'level' => 1,
        ], $attributes));
    }

    public function test_speed_defaults_depend_on_race(): void
    {
        $this->assertSame(25, $this->make(['race_index' => 'dwarf'])->fresh()->speed);
        $this->assertSame(25, $this->make(['race_index' => 'gnome'])->fresh()->speed);
        $this->assertSame(30, $this->make(['race_index' => 'human'])->fresh()->speed);
        $this->assertSame(35, $this->make(['race_index' => 'elf', 'subrace_index' => 'wood-elf'])->fresh()->speed);
    }

    public function test_explicit_speed_is_kept(): void
    {
        $this->assertSame(40, $this->make(['race_index' => 'dwarf', 'speed' => 40])->fresh()->speed);
    }

    public function test_character_without_uploaded_image_is_not_marked_as_custom(): void
    {
        $character = $this->make(['race_index' => 'elf']);

        $this->assertFalse($character->custom_image);
    }

    public function test_default_speed_helper(): void
    {
        $this->assertSame(25, Character::defaultSpeed('halfling', null));
        $this->assertSame(30, Character::defaultSpeed(null, null));
    }
}
