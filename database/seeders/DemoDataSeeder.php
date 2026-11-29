<?php

namespace Database\Seeders;

use App\Models\Campaign;
use App\Models\Character;
use App\Models\Combatant;
use App\Models\Encounter;
use App\Models\Friendship;
use App\Models\GameSession;
use App\Models\Location;
use App\Models\Npc;
use App\Models\User;
use App\Services\SpellcastingCalculator;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

/**
 * Datos de ejemplo: usuarios, campañas y personajes completos a varios niveles.
 * Uso: php artisan db:seed --class=DemoDataSeeder
 * Es repetible: no duplica lo que ya existe. Contraseña de todos: "password123".
 */
class DemoDataSeeder extends Seeder
{
    private const SKILL_NAMES = [
        'skill-athletics' => 'Atletismo', 'skill-acrobatics' => 'Acrobacias', 'skill-stealth' => 'Sigilo',
        'skill-sleight-of-hand' => 'Juego de manos', 'skill-arcana' => 'Arcanos', 'skill-history' => 'Historia',
        'skill-investigation' => 'Investigación', 'skill-nature' => 'Naturaleza', 'skill-religion' => 'Religión',
        'skill-animal-handling' => 'Trato con animales', 'skill-insight' => 'Perspicacia', 'skill-medicine' => 'Medicina',
        'skill-perception' => 'Percepción', 'skill-survival' => 'Supervivencia', 'skill-deception' => 'Engaño',
        'skill-intimidation' => 'Intimidación', 'skill-performance' => 'Interpretación', 'skill-persuasion' => 'Persuasión',
    ];

    private const SAVE_NAMES = [
        'saving-throw-str' => 'FUE', 'saving-throw-dex' => 'DES', 'saving-throw-con' => 'CON',
        'saving-throw-int' => 'INT', 'saving-throw-wis' => 'SAB', 'saving-throw-cha' => 'CAR',
    ];

    public function run(): void
    {
        DB::transaction(function () {
            $marta = $this->user('Marta Directora', 'marta_dm', 'marta@demo.test');
            $ana = $this->user('Ana Torres', 'ana_t', 'ana@demo.test');
            $luis = $this->user('Luis Vega', 'luis_v', 'luis@demo.test');
            $eva = $this->user('Eva Ríos', 'eva_r', 'eva@demo.test');
            $admins = User::where('role', User::ROLE_ADMIN)->orderBy('id')->get();

            // Todas las cuentas tienen personajes (varios de ellos son copias renombradas de las fichas base).
            $chars = [
                'thorin' => $this->character($ana, $this->thorin()),
                'maren' => $this->character($ana, $this->maren()),
                'lyra' => $this->character($luis, $this->lyra()),
                'zephyr' => $this->character($luis, $this->zephyr()),
                'aldric' => $this->character($luis, $this->aldric()),
                'kael' => $this->character($eva, $this->kael()),
                'pip' => $this->character($eva, $this->pip()),
                'gorm' => $this->character($marta, array_replace($this->thorin(), ['name' => 'Gorm Rompecráneos'])),
                'nimue' => $this->character($marta, array_replace($this->kael(), ['name' => 'Nimue Hojarroja'])),
            ];
            foreach ($admins as $admin) {
                $chars["brenna{$admin->id}"] = $this->character($admin, array_replace($this->thorin(), ['name' => 'Brenna Yelmo de Hierro']));
                $chars["cassian{$admin->id}"] = $this->character($admin, array_replace($this->lyra(), ['name' => 'Cassian Lenguaplata']));
            }

            // Cada campaña: DM, personajes que juegan y su mundo (PNJ, lugares, sesiones y encuentros).
            $campaigns = [
                [
                    $this->campaign($marta, 'La Corona de Ceniza', 'Un reino en guerra civil, un artefacto perdido y un dragón que nadie ha visto en siglos.'),
                    array_merge(['thorin', 'lyra', 'kael', 'maren', 'zephyr'], $admins->map(fn ($a) => "brenna{$a->id}")->all()),
                    $this->worldCorona(),
                ],
                [
                    $this->campaign($marta, 'Catacumbas de Vael', 'Mazmorra de bajo nivel: ideal para estrenar fichas nuevas.'),
                    array_merge(['pip', 'aldric'], $admins->map(fn ($a) => "cassian{$a->id}")->all()),
                    $this->worldCatacumbas(),
                ],
            ];
            foreach ($admins as $admin) {
                $campaigns[] = [
                    $this->campaign($admin, 'Las Minas Olvidadas', 'Aventura de inicio para estrenar fichas: minas, bandidos y un secreto bajo la montaña.'),
                    ['gorm', 'nimue', 'thorin', 'kael'],
                    $this->worldMinas(),
                ];
            }

            foreach ($campaigns as [$campaign, $keys, $data]) {
                $members = array_map(fn ($key) => $chars[$key], $keys);
                foreach ($members as $character) {
                    $this->join($campaign, $character);
                }
                $this->world($campaign, $members, $data);
            }

            // Todos son amigos de todos (cada usuario acaba con al menos dos amigos).
            $this->befriend(collect([$marta, $ana, $luis, $eva])->merge($admins)->values()->all());
        });
    }

    /** Amistades aceptadas entre todas las parejas; repetible. */
    protected function befriend(array $users): void
    {
        foreach ($users as $i => $a) {
            foreach (array_slice($users, $i + 1) as $b) {
                if (! Friendship::between($a->id, $b->id)->exists()) {
                    Friendship::create(['requester_id' => $a->id, 'addressee_id' => $b->id, 'status' => Friendship::ACCEPTED]);
                }
            }
        }
    }

    protected function user(string $name, string $username, string $email): User
    {
        return User::firstOrCreate(['email' => $email], [
            'name' => $name,
            'username' => $username,
            'password' => 'password123',
        ]);
    }

    protected function campaign(User $dm, string $name, string $description): Campaign
    {
        $campaign = Campaign::firstOrCreate(['master_id' => $dm->id, 'name' => $name], ['description' => $description]);
        // Igual que al crear una campaña desde la app: el DM también es miembro.
        $campaign->users()->syncWithoutDetaching([$dm->id]);

        return $campaign;
    }

    protected function join(Campaign $campaign, Character $character): void
    {
        $campaign->characters()->syncWithoutDetaching([$character->id]);
        $campaign->users()->syncWithoutDetaching([$character->user_id]);
    }

    /** Crea un personaje completo; si ya existe uno con ese nombre y dueño, lo reutiliza. */
    protected function character(User $owner, array $d): Character
    {
        $existing = Character::where('user_id', $owner->id)->where('name', $d['name'])->first();
        if ($existing) {
            return $existing;
        }

        $level = array_sum(array_column($d['classes'], 'level'));
        $con = intdiv(($d['abilities']['constitution'] + ($d['bonus']['constitution'] ?? 0)) - 10, 2);

        $character = Character::create([
            'user_id' => $owner->id,
            'name' => $d['name'],
            'race' => $d['race'],
            'race_index' => $d['race_index'],
            'subrace_index' => $d['subrace_index'] ?? null,
            'background' => $d['background'],
            'background_index' => $d['background_index'],
            'level' => $level,
            'proficiency_bonus' => 2 + intdiv($level - 1, 4),
            'ability_score_method' => $d['method'] ?? 'standard_array',
            'strength' => $d['abilities']['strength'],
            'dexterity' => $d['abilities']['dexterity'],
            'constitution' => $d['abilities']['constitution'],
            'intelligence' => $d['abilities']['intelligence'],
            'wisdom' => $d['abilities']['wisdom'],
            'charisma' => $d['abilities']['charisma'],
            'strength_bonus' => $d['bonus']['strength'] ?? 0,
            'dexterity_bonus' => $d['bonus']['dexterity'] ?? 0,
            'constitution_bonus' => $d['bonus']['constitution'] ?? 0,
            'intelligence_bonus' => $d['bonus']['intelligence'] ?? 0,
            'wisdom_bonus' => $d['bonus']['wisdom'] ?? 0,
            'charisma_bonus' => $d['bonus']['charisma'] ?? 0,
            'experience_points' => [0, 0, 300, 900, 2700, 6500, 14000, 23000, 34000, 48000, 64000, 85000, 100000, 120000, 140000, 165000, 195000, 225000, 265000, 305000, 355000][$level] ?? 0,
            'inspiration' => $d['inspiration'] ?? false,
            'personality_trait' => $d['personality'],
            'ideal' => $d['ideal'],
            'bond' => $d['bond'],
            'flaw' => $d['flaw'],
            'description' => $d['description'],
            'notes' => $d['notes'] ?? null,
        ]);

        // Clases, puntos de golpe e historial de niveles.
        $maxHp = 0;
        $first = true;
        foreach ($d['classes'] as $position => $c) {
            $record = $character->characterClasses()->create([
                'class' => $c['name'],
                'class_index' => $c['index'],
                'subclass_index' => $c['subclass_index'] ?? null,
                'subclass_name' => $c['subclass_name'] ?? null,
                'level' => $c['level'],
                'is_primary' => $position === 0,
                'hit_die' => $c['die'],
            ]);

            for ($classLevel = 1; $classLevel <= $c['level']; $classLevel++) {
                if ($first) {
                    $gained = $c['die'] + max(0, $con);
                    $base = $c['die'];
                    $first = false;
                } else {
                    $base = max(1, intdiv($c['die'], 2));
                    $gained = $base + max(0, $con);
                }
                $maxHp += $gained;
                $character->levelUps()->create([
                    'character_class_id' => $record->id,
                    'class_level' => $classLevel,
                    'hit_die' => $c['die'],
                    'hp_method' => 'average',
                    'base_hp_gained' => $base,
                    'constitution_modifier_applied' => max(0, $con),
                    'total_hp_gained' => $gained,
                ]);
            }
        }
        $character->update([
            'maximum_hit_points' => $maxHp,
            'current_hit_points' => $d['current_hp'] ?? $maxHp,
            'temporary_hit_points' => 0,
        ]);

        // Competencias.
        foreach ($d['saves'] as $index) {
            $this->proficiency($character, 'saving_throw', $index, self::SAVE_NAMES[$index], $d['classes'][0]['index']);
        }
        foreach ($d['skills'] as $index => $rank) {
            $this->proficiency($character, 'skill', $index, self::SKILL_NAMES[$index], $d['classes'][0]['index'], $rank);
        }
        foreach ($d['gear_profs'] as $category => $items) {
            foreach ($items as $index => $name) {
                $this->proficiency($character, $category, $index, $name, $d['classes'][0]['index']);
            }
        }

        // Equipo y monedas.
        foreach ($d['inventory'] as $item) {
            $character->inventory()->create([
                'equipment_index' => $item[0],
                'item_name' => $item[1],
                'quantity' => $item[2] ?? 1,
                'weight' => $item[3] ?? null,
                'is_equipped' => $item[4] ?? false,
                'equipment_data' => $item[5] ?? null,
            ]);
        }
        $character->currency()->create($d['money']);

        // Ataques.
        foreach ($d['attacks'] as $order => $attack) {
            $character->attacks()->create($attack + ['sort_order' => $order]);
        }

        // Conjuros: [índice, nombre, nivel, clase, preparado].
        foreach ($d['spells'] ?? [] as $spell) {
            [$index, $name, $spellLevel, $class, $prepared] = $spell + [4 => true];
            $known = in_array($class, ['bard', 'ranger', 'sorcerer', 'warlock'], true);
            $character->spells()->create([
                'spell_index' => $index,
                'spell_name' => $name,
                'spell_level' => $spellLevel,
                'source_class_index' => $class,
                'spell_type' => $spellLevel === 0 || $known ? 'known' : 'prepared',
                'is_known' => true,
                'is_prepared' => $spellLevel === 0 ? false : ($known ? false : $prepared),
                'is_exception' => false,
            ]);
        }

        // Espacios de conjuro según la tabla de lanzamiento multiclase.
        $character->load('characterClasses');
        $summary = app(SpellcastingCalculator::class)->summary($character);
        foreach ($summary['normal_slots'] as $slot) {
            $character->spellSlots()->create($slot + ['used_slots' => 0, 'used_mask' => 0]);
        }
        if ($summary['pact_slots']) {
            $character->spellSlots()->create([
                'slot_type' => 'pact',
                'spell_level' => $summary['pact_slots']['slot_level'],
                'total_slots' => $summary['pact_slots']['total_slots'],
                'used_slots' => 0,
                'used_mask' => 0,
            ]);
        }

        return $character;
    }

    protected function proficiency(Character $character, string $category, string $index, string $name, string $source, int $rank = 1): void
    {
        $character->proficiencies()->firstOrCreate(
            ['category' => $category, 'proficiency_index' => $index],
            [
                'proficiency_name' => $name,
                'source_type' => 'class',
                'source_index' => $source,
                'proficiency_level' => $rank,
                'is_active' => true,
            ]
        );
    }

    /**
     * Crea el mundo de una campaña: PNJ, lugares (con jerarquía), sesiones y encuentros con combatientes.
     * Si la campaña ya tiene PNJ se deja como está.
     *
     * @param Character[] $members Personajes que juegan la campaña.
     */
    private function world(Campaign $campaign, array $members, array $data): void
    {
        if ($campaign->npcs()->exists()) {
            return;
        }

        foreach ($data['npcs'] as [$name, $race, $role, $description, $location]) {
            Npc::create(['campaign_id' => $campaign->id, 'name' => $name, 'race' => $race, 'role' => $role, 'description' => $description, 'location' => $location]);
        }

        $places = [];
        foreach ($data['locations'] as [$name, $type, $description, $parent]) {
            $places[$name] = Location::create([
                'campaign_id' => $campaign->id,
                'parent_id' => $parent ? $places[$parent]->id : null,
                'name' => $name,
                'type' => $type,
                'description' => $description,
            ]);
        }

        $sessions = [];
        foreach ($data['sessions'] as [$title, $daysAgo, $summary, $notes]) {
            $sessions[] = GameSession::create([
                'campaign_id' => $campaign->id,
                'title' => $title,
                'session_date' => now()->subDays($daysAgo)->toDateString(),
                'summary' => $summary,
                'notes' => $notes,
            ]);
        }

        foreach ($data['encounters'] as [$name, $description, $status, $sessionIndex, $monsters]) {
            $encounter = Encounter::create([
                'campaign_id' => $campaign->id,
                'game_session_id' => $sessions[$sessionIndex]->id ?? null,
                'name' => $name,
                'description' => $description,
                'type' => 'combat',
                'status' => $status,
            ]);

            foreach (array_slice($members, 0, 5) as $i => $character) {
                Combatant::create([
                    'encounter_id' => $encounter->id,
                    'character_id' => $character->id,
                    'name' => $character->name,
                    'initiative' => 10 + $i,
                    'hit_points' => $character->current_hit_points,
                    'max_hit_points' => $character->maximum_hit_points,
                    'is_player' => true,
                    'is_defeated' => false,
                ]);
            }
            foreach ($monsters as $i => [$index, $monsterName, $hp]) {
                Combatant::create([
                    'encounter_id' => $encounter->id,
                    'monster_index' => $index,
                    'name' => $monsterName,
                    'initiative' => 8 + $i,
                    'hit_points' => $status === 'completed' ? 0 : $hp,
                    'max_hit_points' => $hp,
                    'is_player' => false,
                    'is_defeated' => $status === 'completed',
                ]);
            }
        }
    }

    private function worldCorona(): array
    {
        return [
            'npcs' => [
                ['Capitana Isolde Varn', 'Humana', 'Líder de la guardia de Puerto Brasa', 'Veterana cansada de la guerra; guarda una carta sellada que nadie debe leer.', 'Puerto Brasa'],
                ['Orrin el Cartógrafo', 'Gnomo', 'Vendedor de mapas', 'Sabe dónde cayó la Corona, pero cobra en secretos, no en oro.', 'Mercado de las Tres Lunas'],
                ['Sorcha Ojo de Cuervo', 'Semielfa', 'Espía del consejo', 'Doble agente. Su lealtad cambia con el precio.', 'Torre del Cuervo'],
            ],
            'locations' => [
                ['Puerto Brasa', 'Ciudad', 'Ciudad portuaria, última en pie del bando leal.', null],
                ['Mercado de las Tres Lunas', 'Distrito', 'Bullicio, contrabando y muchos oídos atentos.', 'Puerto Brasa'],
                ['Torre del Cuervo', 'Fortaleza', 'Atalaya del consejo, llena de pasillos que nadie recuerda haber construido.', null],
            ],
            'sessions' => [
                ['Sesión 1: Llegada a Puerto Brasa', 14, 'El grupo llega al puerto, conoce a la capitana Isolde y acepta la misión de recuperar la Corona.', 'Pendiente: la carta sellada.'],
                ['Sesión 2: Los tres lunares', 7, 'Orrin vende un mapa incompleto y Sorcha ofrece ayuda a cambio de un favor.', 'Decidir si el grupo confía en Sorcha.'],
            ],
            'encounters' => [
                ['Emboscada en el muelle', 'Bandidos del bando rebelde atacan al caer la noche.', 'completed', 0, [['bandit-captain', 'Capitán bandido', 65], ['bandit', 'Bandido 1', 11], ['bandit', 'Bandido 2', 11]]],
                ['Asalto a la Torre del Cuervo', 'Guardias rebeldes y un ogro de asedio custodian el piso superior.', 'planned', 1, [['ogre', 'Ogro de asedio', 59], ['veteran', 'Veterano rebelde', 58], ['guard', 'Guardia', 11]]],
            ],
        ];
    }

    private function worldCatacumbas(): array
    {
        return [
            'npcs' => [
                ['Abad Corvin', 'Humano', 'Sacerdote de la aldea', 'Pide ayuda para sellar las catacumbas, pero evita explicar qué hay abajo.', 'Aldea de Vael'],
                ['Tilda la Cantinera', 'Mediana', 'Posadera', 'Escucha todos los rumores y los vende al mejor postor.', 'Posada del Gallo Ciego'],
                ['El Sin Nombre', 'No muerto', 'Señor de las catacumbas', 'Antiguo sacerdote que se niega a descansar.', 'Cripta Inferior'],
            ],
            'locations' => [
                ['Aldea de Vael', 'Aldea', 'Pueblo humilde construido sobre un viejo cementerio.', null],
                ['Posada del Gallo Ciego', 'Taberna', 'Punto de encuentro de aventureros y chismosos.', 'Aldea de Vael'],
                ['Catacumbas de Vael', 'Mazmorra', 'Túneles húmedos bajo la capilla abandonada.', null],
                ['Cripta Inferior', 'Sala', 'Última sala, sellada con runas que brillan al acercarse.', 'Catacumbas de Vael'],
            ],
            'sessions' => [
                ['Sesión 1: Rumores en la posada', 21, 'El grupo se conoce en la posada y acepta el encargo del abad.', 'Entregar la llave de hierro al grupo.'],
                ['Sesión 2: Primer descenso', 7, 'Exploran el primer piso y encuentran el diario de un cazatesoros.', 'El diario menciona una segunda llave.'],
            ],
            'encounters' => [
                ['Esqueletos en el vestíbulo', 'Los huesos del antiguo cementerio se levantan al cruzar el umbral.', 'completed', 1, [['skeleton', 'Esqueleto 1', 13], ['skeleton', 'Esqueleto 2', 13], ['zombie', 'Zombi', 22]]],
                ['Guardián de la cripta', 'Una armadura animada protege la puerta rúnica.', 'planned', 1, [['animated-armor', 'Armadura animada', 33], ['ghoul', 'Necrófago', 22]]],
            ],
        ];
    }

    private function worldMinas(): array
    {
        return [
            'npcs' => [
                ['Durnan Picahierro', 'Enano', 'Capataz de la mina', 'Quiere reabrir la mina, aunque los obreros desaparecen.', 'Campamento Base'],
                ['Lady Mirela', 'Elfa', 'Benefactora del proyecto', 'Paga bien y pregunta poco. Demasiado poco.', 'Campamento Base'],
                ['Grik el Soplón', 'Goblin', 'Informante', 'Vende pistas sobre los túneles a cambio de comida.', 'Mina Vieja'],
            ],
            'locations' => [
                ['Monte Hierro', 'Montaña', 'Cumbre rica en mineral y en leyendas.', null],
                ['Campamento Base', 'Campamento', 'Tiendas, carretas y mucha desconfianza.', 'Monte Hierro'],
                ['Mina Vieja', 'Mina', 'Galerías selladas hace cincuenta años.', 'Monte Hierro'],
            ],
            'sessions' => [
                ['Sesión 1: El contrato', 12, 'Durnan contrata al grupo para escoltar a los mineros hasta la boca de la mina.', 'Preguntar a Mirela por el contrato.'],
                ['Sesión 2: Túneles húmedos', 4, 'El grupo entra en la Mina Vieja y descubre rastros de goblins.', 'Grik conoce una entrada secreta.'],
            ],
            'encounters' => [
                ['Goblins en el túnel', 'Una patrulla goblin protege la galería principal.', 'completed', 1, [['goblin', 'Goblin 1', 7], ['goblin', 'Goblin 2', 7], ['goblin', 'Goblin 3', 7]]],
                ['Derrumbe y araña gigante', 'Al fondo, una araña gigante ha tejido su nido sobre el filón.', 'planned', 1, [['giant-spider', 'Araña gigante', 26]]],
            ],
        ];
    }

    // ------------------------------------------------------------------
    // Fichas
    // ------------------------------------------------------------------

    private function thorin(): array
    {
        return [
            'name' => 'Thorin Forjapiedra', 'race' => 'Enano de las montañas', 'race_index' => 'dwarf', 'subrace_index' => 'mountain-dwarf',
            'background' => 'Artesano gremial', 'background_index' => 'guild-artisan',
            'abilities' => ['strength' => 15, 'dexterity' => 12, 'constitution' => 14, 'intelligence' => 10, 'wisdom' => 13, 'charisma' => 8],
            'bonus' => ['strength' => 2, 'constitution' => 2],
            'classes' => [['name' => 'Guerrero', 'index' => 'fighter', 'level' => 5, 'die' => 10, 'subclass_index' => 'champion', 'subclass_name' => 'Campeón']],
            'saves' => ['saving-throw-str', 'saving-throw-con'],
            'skills' => ['skill-athletics' => 1, 'skill-perception' => 1, 'skill-intimidation' => 1, 'skill-history' => 1],
            'gear_profs' => [
                'armor' => ['light-armor' => 'Armadura ligera', 'medium-armor' => 'Armadura intermedia', 'heavy-armor' => 'Armadura pesada', 'shields' => 'Escudos'],
                'weapon' => ['simple-weapons' => 'Armas sencillas', 'martial-weapons' => 'Armas marciales'],
                'tool' => ['smiths-tools' => 'Herramientas de herrero'],
                'language' => ['common' => 'Común', 'dwarvish' => 'Enano'],
            ],
            'inventory' => [
                ['chain-mail', 'Cota de mallas', 1, 55, true, ['armor_category' => 'Heavy', 'armor_class' => ['base' => 16, 'dex_bonus' => false]]],
                ['shield', 'Escudo', 1, 6, true, ['armor_category' => 'Shield', 'armor_class' => ['base' => 2, 'dex_bonus' => false]]],
                ['longsword', 'Espada larga', 1, 3, true],
                ['handaxe', 'Hacha de mano', 2, 2],
                ['light-crossbow', 'Ballesta ligera', 1, 5],
                ['crossbow-bolt', 'Virotes de ballesta', 20, 1.5],
                ['explorers-pack', 'Equipo de explorador', 1, 59],
                ['potion-of-healing', 'Poción de curación', 2, 0.5],
            ],
            'money' => ['copper' => 12, 'silver' => 8, 'electrum' => 0, 'gold' => 135, 'platinum' => 0],
            'attacks' => [
                ['name' => 'Espada larga', 'kind' => 'attack', 'ability' => 'strength', 'add_proficiency' => true, 'bonus' => 0, 'damage_dice' => '1d8', 'damage_bonus' => 0, 'damage_add_ability' => true, 'damage_type' => 'cortante'],
                ['name' => 'Hacha de mano', 'kind' => 'attack', 'ability' => 'strength', 'add_proficiency' => true, 'bonus' => 0, 'damage_dice' => '1d6', 'damage_bonus' => 0, 'damage_add_ability' => true, 'damage_type' => 'cortante'],
                ['name' => 'Ballesta ligera', 'kind' => 'attack', 'ability' => 'dexterity', 'add_proficiency' => true, 'bonus' => 0, 'damage_dice' => '1d8', 'damage_bonus' => 0, 'damage_add_ability' => true, 'damage_type' => 'perforante'],
            ],
            'personality' => 'Hablo poco y golpeo fuerte.', 'ideal' => 'Artesanía: una obra bien hecha dura siglos.',
            'bond' => 'Su martillo de forja es lo único que conserva de su clan.', 'flaw' => 'Nunca perdona una deuda.',
            'description' => 'Enano de barba trenzada con cenizas de forja en las manos.', 'notes' => 'Busca a quien destruyó su forja.',
        ];
    }

    private function lyra(): array
    {
        return [
            'name' => 'Lyra Voz de Plata', 'race' => 'Semielfo', 'race_index' => 'half-elf', 'background' => 'Artista', 'background_index' => 'entertainer',
            'abilities' => ['strength' => 8, 'dexterity' => 14, 'constitution' => 13, 'intelligence' => 10, 'wisdom' => 12, 'charisma' => 15],
            'bonus' => ['charisma' => 2, 'dexterity' => 1, 'constitution' => 1],
            'inspiration' => true,
            'classes' => [['name' => 'Bardo', 'index' => 'bard', 'level' => 8, 'die' => 8, 'subclass_index' => 'lore', 'subclass_name' => 'Colegio del Conocimiento']],
            'saves' => ['saving-throw-dex', 'saving-throw-cha'],
            'skills' => ['skill-performance' => 2, 'skill-persuasion' => 2, 'skill-deception' => 1, 'skill-insight' => 1, 'skill-arcana' => 1, 'skill-history' => 1, 'skill-acrobatics' => 1, 'skill-perception' => 1],
            'gear_profs' => [
                'armor' => ['light-armor' => 'Armadura ligera'],
                'weapon' => ['simple-weapons' => 'Armas sencillas', 'hand-crossbows' => 'Ballestas de mano', 'longswords' => 'Espadas largas', 'rapiers' => 'Estoques', 'shortswords' => 'Espadas cortas'],
                'tool' => ['lute' => 'Laúd', 'flute' => 'Flauta', 'viol' => 'Viola'],
                'language' => ['common' => 'Común', 'elvish' => 'Élfico', 'halfling' => 'Mediano'],
            ],
            'inventory' => [
                ['studded-leather-armor', 'Armadura de cuero tachonado', 1, 13, true, ['armor_category' => 'Light', 'armor_class' => ['base' => 12, 'dex_bonus' => true]]],
                ['rapier', 'Estoque', 1, 2, true],
                ['dagger', 'Daga', 2, 1],
                ['lute', 'Laúd', 1, 2],
                ['diplomats-pack', 'Equipo de diplomático', 1, 36],
                ['potion-of-healing', 'Poción de curación', 1, 0.5],
            ],
            'money' => ['copper' => 40, 'silver' => 15, 'electrum' => 2, 'gold' => 260, 'platinum' => 3],
            'attacks' => [
                ['name' => 'Estoque', 'kind' => 'attack', 'ability' => 'dexterity', 'add_proficiency' => true, 'bonus' => 0, 'damage_dice' => '1d8', 'damage_bonus' => 0, 'damage_add_ability' => true, 'damage_type' => 'perforante'],
                ['name' => 'Burla cruel', 'kind' => 'save', 'ability' => 'charisma', 'add_proficiency' => true, 'save_ability' => 'wisdom', 'bonus' => 0, 'damage_dice' => '2d4', 'damage_bonus' => 0, 'damage_add_ability' => false, 'damage_type' => 'psíquico'],
            ],
            'spells' => [
                ['vicious-mockery', 'Vicious Mockery', 0, 'bard'], ['minor-illusion', 'Minor Illusion', 0, 'bard'], ['mage-hand', 'Mage Hand', 0, 'bard'],
                ['healing-word', 'Healing Word', 1, 'bard'], ['dissonant-whispers', 'Dissonant Whispers', 1, 'bard'], ['faerie-fire', 'Faerie Fire', 1, 'bard'], ['thunderwave', 'Thunderwave', 1, 'bard'],
                ['hold-person', 'Hold Person', 2, 'bard'], ['invisibility', 'Invisibility', 2, 'bard'], ['shatter', 'Shatter', 2, 'bard'],
                ['hypnotic-pattern', 'Hypnotic Pattern', 3, 'bard'], ['dispel-magic', 'Dispel Magic', 3, 'bard'], ['major-image', 'Major Image', 3, 'bard'],
                ['greater-invisibility', 'Greater Invisibility', 4, 'bard'], ['polymorph', 'Polymorph', 4, 'bard'],
            ],
            'personality' => 'Convierto cada desgracia en una canción.', 'ideal' => 'Belleza: el arte hace el mundo soportable.',
            'bond' => 'Busca la balada perdida de su madre.', 'flaw' => 'No sabe guardar un secreto.',
            'description' => 'Voz que calla tabernas enteras. Viste de azul y plata.',
        ];
    }

    private function kael(): array
    {
        return [
            'name' => 'Kael Sombraviva', 'race' => 'Elfo de los bosques', 'race_index' => 'elf', 'subrace_index' => 'wood-elf', 'background' => 'Criminal', 'background_index' => 'criminal',
            'method' => 'point_buy',
            'abilities' => ['strength' => 8, 'dexterity' => 15, 'constitution' => 12, 'intelligence' => 14, 'wisdom' => 13, 'charisma' => 10],
            'bonus' => ['dexterity' => 2, 'wisdom' => 1],
            'classes' => [
                ['name' => 'Pícaro', 'index' => 'rogue', 'level' => 5, 'die' => 8, 'subclass_index' => 'thief', 'subclass_name' => 'Ladrón'],
                ['name' => 'Mago', 'index' => 'wizard', 'level' => 2, 'die' => 6],
            ],
            'saves' => ['saving-throw-dex', 'saving-throw-int'],
            'skills' => ['skill-stealth' => 2, 'skill-sleight-of-hand' => 2, 'skill-acrobatics' => 1, 'skill-perception' => 1, 'skill-investigation' => 1, 'skill-deception' => 1],
            'gear_profs' => [
                'armor' => ['light-armor' => 'Armadura ligera'],
                'weapon' => ['simple-weapons' => 'Armas sencillas', 'hand-crossbows' => 'Ballestas de mano', 'longswords' => 'Espadas largas', 'rapiers' => 'Estoques', 'shortswords' => 'Espadas cortas'],
                'tool' => ['thieves-tools' => 'Herramientas de ladrón'],
                'language' => ['common' => 'Común', 'elvish' => 'Élfico', 'thieves-cant' => 'Jerga de ladrones'],
            ],
            'inventory' => [
                ['leather-armor', 'Armadura de cuero', 1, 10, true, ['armor_category' => 'Light', 'armor_class' => ['base' => 11, 'dex_bonus' => true]]],
                ['shortsword', 'Espada corta', 1, 2, true],
                ['dagger', 'Daga', 2, 1],
                ['shortbow', 'Arco corto', 1, 2],
                ['thieves-tools', 'Herramientas de ladrón', 1, 1],
                ['burglars-pack', 'Equipo de ladrón', 1, 44],
            ],
            'money' => ['copper' => 5, 'silver' => 30, 'electrum' => 0, 'gold' => 88, 'platinum' => 0],
            'attacks' => [
                ['name' => 'Espada corta', 'kind' => 'attack', 'ability' => 'dexterity', 'add_proficiency' => true, 'bonus' => 0, 'damage_dice' => '1d6', 'damage_bonus' => 0, 'damage_add_ability' => true, 'damage_type' => 'perforante', 'notes' => 'Ataque furtivo 3d6'],
                ['name' => 'Arco corto', 'kind' => 'attack', 'ability' => 'dexterity', 'add_proficiency' => true, 'bonus' => 0, 'damage_dice' => '1d6', 'damage_bonus' => 0, 'damage_add_ability' => true, 'damage_type' => 'perforante'],
            ],
            'spells' => [
                ['fire-bolt', 'Fire Bolt', 0, 'wizard'], ['mage-hand', 'Mage Hand', 0, 'wizard'], ['minor-illusion', 'Minor Illusion', 0, 'wizard'],
                ['magic-missile', 'Magic Missile', 1, 'wizard'], ['shield', 'Shield', 1, 'wizard'], ['sleep', 'Sleep', 1, 'wizard'], ['detect-magic', 'Detect Magic', 1, 'wizard', false],
                ['find-familiar', 'Find Familiar', 1, 'wizard', false], ['mage-armor', 'Mage Armor', 1, 'wizard', false],
            ],
            'personality' => 'Siempre calculo la salida más rápida.', 'ideal' => 'Libertad: las cadenas existen para romperse.',
            'bond' => 'Debe un favor a un gremio de ladrones.', 'flaw' => 'No resisto un cerrojo difícil.',
            'description' => 'Delgado, de ojos verdes y capa con capucha.', 'notes' => 'Personaje multiclase: pícaro 5 / mago 2.',
        ];
    }

    private function maren(): array
    {
        return [
            'name' => 'Hermano Maren', 'race' => 'Humano', 'race_index' => 'human', 'background' => 'Acólito', 'background_index' => 'acolyte',
            'abilities' => ['strength' => 13, 'dexterity' => 10, 'constitution' => 14, 'intelligence' => 10, 'wisdom' => 15, 'charisma' => 12],
            'bonus' => ['strength' => 1, 'dexterity' => 1, 'constitution' => 1, 'intelligence' => 1, 'wisdom' => 1, 'charisma' => 1],
            'classes' => [['name' => 'Clérigo', 'index' => 'cleric', 'level' => 12, 'die' => 8, 'subclass_index' => 'life', 'subclass_name' => 'Dominio de la Vida']],
            'saves' => ['saving-throw-wis', 'saving-throw-cha'],
            'skills' => ['skill-medicine' => 1, 'skill-religion' => 1, 'skill-insight' => 1, 'skill-persuasion' => 1],
            'gear_profs' => [
                'armor' => ['light-armor' => 'Armadura ligera', 'medium-armor' => 'Armadura intermedia', 'heavy-armor' => 'Armadura pesada', 'shields' => 'Escudos'],
                'weapon' => ['simple-weapons' => 'Armas sencillas'],
                'language' => ['common' => 'Común', 'celestial' => 'Celestial', 'dwarvish' => 'Enano'],
            ],
            'inventory' => [
                ['plate-armor', 'Armadura de placas', 1, 65, true, ['armor_category' => 'Heavy', 'armor_class' => ['base' => 18, 'dex_bonus' => false]]],
                ['shield', 'Escudo', 1, 6, true, ['armor_category' => 'Shield', 'armor_class' => ['base' => 2, 'dex_bonus' => false]]],
                ['mace', 'Maza', 1, 4, true],
                ['holy-symbol', 'Símbolo sagrado', 1, 1],
                ['priests-pack', 'Equipo de sacerdote', 1, 24],
                ['potion-of-healing-greater', 'Poción de curación superior', 1, 0.5],
            ],
            'money' => ['copper' => 0, 'silver' => 22, 'electrum' => 0, 'gold' => 740, 'platinum' => 12],
            'attacks' => [
                ['name' => 'Maza', 'kind' => 'attack', 'ability' => 'strength', 'add_proficiency' => true, 'bonus' => 0, 'damage_dice' => '1d6', 'damage_bonus' => 0, 'damage_add_ability' => true, 'damage_type' => 'contundente'],
                ['name' => 'Llama sagrada', 'kind' => 'save', 'ability' => 'wisdom', 'add_proficiency' => true, 'save_ability' => 'dexterity', 'bonus' => 0, 'damage_dice' => '3d8', 'damage_bonus' => 0, 'damage_add_ability' => false, 'damage_type' => 'radiante'],
            ],
            'spells' => [
                ['sacred-flame', 'Sacred Flame', 0, 'cleric'], ['guidance', 'Guidance', 0, 'cleric'], ['spare-the-dying', 'Spare the Dying', 0, 'cleric'], ['thaumaturgy', 'Thaumaturgy', 0, 'cleric'],
                ['bless', 'Bless', 1, 'cleric'], ['cure-wounds', 'Cure Wounds', 1, 'cleric'], ['healing-word', 'Healing Word', 1, 'cleric'], ['shield-of-faith', 'Shield of Faith', 1, 'cleric'],
                ['lesser-restoration', 'Lesser Restoration', 2, 'cleric'], ['spiritual-weapon', 'Spiritual Weapon', 2, 'cleric'], ['prayer-of-healing', 'Prayer of Healing', 2, 'cleric'],
                ['revivify', 'Revivify', 3, 'cleric'], ['spirit-guardians', 'Spirit Guardians', 3, 'cleric'], ['dispel-magic', 'Dispel Magic', 3, 'cleric'], ['beacon-of-hope', 'Beacon of Hope', 3, 'cleric', false],
                ['death-ward', 'Death Ward', 4, 'cleric'], ['freedom-of-movement', 'Freedom of Movement', 4, 'cleric'],
                ['mass-cure-wounds', 'Mass Cure Wounds', 5, 'cleric'], ['raise-dead', 'Raise Dead', 5, 'cleric'], ['flame-strike', 'Flame Strike', 5, 'cleric', false],
                ['heal', 'Heal', 6, 'cleric'],
            ],
            'personality' => 'Veo la mano divina en cada pequeño gesto.', 'ideal' => 'Caridad: ayudar a quien lo necesita sin esperar nada.',
            'bond' => 'Su templo fue arrasado y lo reconstruirá.', 'flaw' => 'Juzga con demasiada dureza a los incrédulos.',
            'description' => 'Sacerdote de mirada serena y túnica blanca manchada de ceniza.',
        ];
    }

    private function zephyr(): array
    {
        return [
            'name' => 'Zephyr Cuernoscuro', 'race' => 'Tiefling', 'race_index' => 'tiefling', 'background' => 'Charlatán', 'background_index' => 'charlatan',
            'abilities' => ['strength' => 8, 'dexterity' => 14, 'constitution' => 14, 'intelligence' => 12, 'wisdom' => 10, 'charisma' => 15],
            'bonus' => ['charisma' => 2, 'intelligence' => 1],
            'classes' => [['name' => 'Brujo', 'index' => 'warlock', 'level' => 15, 'die' => 8, 'subclass_index' => 'fiend', 'subclass_name' => 'El Infernal']],
            'saves' => ['saving-throw-wis', 'saving-throw-cha'],
            'skills' => ['skill-deception' => 1, 'skill-intimidation' => 1, 'skill-arcana' => 1, 'skill-investigation' => 1],
            'gear_profs' => [
                'armor' => ['light-armor' => 'Armadura ligera'],
                'weapon' => ['simple-weapons' => 'Armas sencillas'],
                'language' => ['common' => 'Común', 'infernal' => 'Infernal'],
            ],
            'inventory' => [
                ['leather-armor', 'Armadura de cuero', 1, 10, true, ['armor_category' => 'Light', 'armor_class' => ['base' => 11, 'dex_bonus' => true]]],
                ['dagger', 'Daga', 2, 1, true],
                ['arcane-focus-crystal', 'Foco arcano (cristal)', 1, 1],
                ['scholars-pack', 'Equipo de erudito', 1, 10],
                ['ring-of-protection', 'Anillo de protección', 1, 0, true],
            ],
            'money' => ['copper' => 3, 'silver' => 0, 'electrum' => 0, 'gold' => 1520, 'platinum' => 40],
            'attacks' => [
                ['name' => 'Explosión de brujo', 'kind' => 'attack', 'ability' => 'charisma', 'add_proficiency' => true, 'bonus' => 0, 'damage_dice' => '3d10', 'damage_bonus' => 0, 'damage_add_ability' => true, 'damage_type' => 'fuerza', 'notes' => '3 rayos; Agonizante: +mod CAR a cada uno'],
                ['name' => 'Daga', 'kind' => 'attack', 'ability' => 'dexterity', 'add_proficiency' => true, 'bonus' => 0, 'damage_dice' => '1d4', 'damage_bonus' => 0, 'damage_add_ability' => true, 'damage_type' => 'perforante'],
            ],
            'spells' => [
                ['eldritch-blast', 'Eldritch Blast', 0, 'warlock'], ['minor-illusion', 'Minor Illusion', 0, 'warlock'], ['prestidigitation', 'Prestidigitation', 0, 'warlock'],
                ['hex', 'Hex', 1, 'warlock'], ['armor-of-agathys', 'Armor of Agathys', 1, 'warlock'],
                ['darkness', 'Darkness', 2, 'warlock'], ['misty-step', 'Misty Step', 2, 'warlock'],
                ['fear', 'Fear', 3, 'warlock'], ['counterspell', 'Counterspell', 3, 'warlock'],
                ['banishment', 'Banishment', 4, 'warlock'], ['dimension-door', 'Dimension Door', 4, 'warlock'],
                ['hold-monster', 'Hold Monster', 5, 'warlock'], ['dominate-person', 'Dominate Person', 5, 'warlock'],
                ['circle-of-death', 'Circle of Death', 6, 'warlock'], ['true-seeing', 'True Seeing', 6, 'warlock'],
            ],
            'personality' => 'Sonrío más cuanto más miento.', 'ideal' => 'Ambición: el poder se toma, no se espera.',
            'bond' => 'Su pacto con un archidiablo tiene letra pequeña.', 'flaw' => 'Cree que todo tiene un precio, también la amistad.',
            'description' => 'Piel rojiza, cuernos curvados y una sonrisa que incomoda.',
        ];
    }

    private function pip(): array
    {
        return [
            'name' => 'Pip Pasoligero', 'race' => 'Mediano piesligeros', 'race_index' => 'halfling', 'subrace_index' => 'lightfoot-halfling', 'background' => 'Ermitaño', 'background_index' => 'hermit',
            'abilities' => ['strength' => 10, 'dexterity' => 15, 'constitution' => 13, 'intelligence' => 8, 'wisdom' => 14, 'charisma' => 12],
            'bonus' => ['dexterity' => 2, 'charisma' => 1],
            'classes' => [['name' => 'Monje', 'index' => 'monk', 'level' => 1, 'die' => 8]],
            'saves' => ['saving-throw-str', 'saving-throw-dex'],
            'skills' => ['skill-acrobatics' => 1, 'skill-insight' => 1, 'skill-medicine' => 1, 'skill-religion' => 1],
            'gear_profs' => [
                'weapon' => ['simple-weapons' => 'Armas sencillas', 'shortswords' => 'Espadas cortas'],
                'tool' => ['flute' => 'Flauta'],
                'language' => ['common' => 'Común', 'halfling' => 'Mediano', 'celestial' => 'Celestial'],
            ],
            'inventory' => [
                ['shortsword', 'Espada corta', 1, 2, true],
                ['dart', 'Dardos', 10, 0.25],
                ['flute', 'Flauta', 1, 1],
                ['dungeoneers-pack', 'Equipo de explorador de mazmorras', 1, 61.5],
            ],
            'money' => ['copper' => 0, 'silver' => 5, 'electrum' => 0, 'gold' => 8, 'platinum' => 0],
            'attacks' => [
                ['name' => 'Golpe sin armas', 'kind' => 'attack', 'ability' => 'dexterity', 'add_proficiency' => true, 'bonus' => 0, 'damage_dice' => '1d4', 'damage_bonus' => 0, 'damage_add_ability' => true, 'damage_type' => 'contundente'],
                ['name' => 'Espada corta', 'kind' => 'attack', 'ability' => 'dexterity', 'add_proficiency' => true, 'bonus' => 0, 'damage_dice' => '1d6', 'damage_bonus' => 0, 'damage_add_ability' => true, 'damage_type' => 'perforante'],
            ],
            'personality' => 'Curioso, aprende de todo lo que ve.', 'ideal' => 'Descubrimiento: la verdad está ahí fuera.',
            'bond' => 'Salió del monasterio para buscar a su maestro.', 'flaw' => 'Se obsesiona con los enigmas.',
            'description' => 'Pequeño, descalzo y siempre con una flauta a la espalda.',
        ];
    }

    private function aldric(): array
    {
        return [
            'name' => 'Aldric el Archimago', 'race' => 'Humano', 'race_index' => 'human', 'background' => 'Sabio', 'background_index' => 'sage',
            'abilities' => ['strength' => 8, 'dexterity' => 14, 'constitution' => 14, 'intelligence' => 18, 'wisdom' => 13, 'charisma' => 10],
            'bonus' => ['strength' => 1, 'dexterity' => 1, 'constitution' => 1, 'intelligence' => 2, 'wisdom' => 1, 'charisma' => 1],
            'classes' => [['name' => 'Mago', 'index' => 'wizard', 'level' => 20, 'die' => 6, 'subclass_index' => 'evocation', 'subclass_name' => 'Escuela de Evocación']],
            'saves' => ['saving-throw-int', 'saving-throw-wis'],
            'skills' => ['skill-arcana' => 2, 'skill-history' => 2, 'skill-investigation' => 1, 'skill-insight' => 1],
            'gear_profs' => [
                'weapon' => ['daggers' => 'Dagas', 'darts' => 'Dardos', 'slings' => 'Hondas', 'quarterstaffs' => 'Bastones', 'light-crossbows' => 'Ballestas ligeras'],
                'language' => ['common' => 'Común', 'draconic' => 'Dracónico', 'elvish' => 'Élfico', 'abyssal' => 'Abisal'],
            ],
            'inventory' => [
                ['quarterstaff', 'Bastón', 1, 4, true],
                ['dagger', 'Daga', 1, 1],
                ['spellbook', 'Libro de conjuros', 1, 3],
                ['component-pouch', 'Bolsa de componentes', 1, 2],
                ['cloak-of-protection', 'Capa de protección', 1, 1, true],
                ['potion-of-healing-supreme', 'Poción de curación suprema', 2, 0.5],
            ],
            'money' => ['copper' => 0, 'silver' => 0, 'electrum' => 0, 'gold' => 12000, 'platinum' => 500],
            'attacks' => [
                ['name' => 'Rayo de fuego', 'kind' => 'attack', 'ability' => 'intelligence', 'add_proficiency' => true, 'bonus' => 0, 'damage_dice' => '4d10', 'damage_bonus' => 0, 'damage_add_ability' => false, 'damage_type' => 'fuego'],
                ['name' => 'Bola de fuego', 'kind' => 'save', 'ability' => 'intelligence', 'add_proficiency' => true, 'save_ability' => 'dexterity', 'bonus' => 0, 'damage_dice' => '8d6', 'damage_bonus' => 0, 'damage_add_ability' => false, 'damage_type' => 'fuego'],
            ],
            'spells' => [
                ['fire-bolt', 'Fire Bolt', 0, 'wizard'], ['mage-hand', 'Mage Hand', 0, 'wizard'], ['prestidigitation', 'Prestidigitation', 0, 'wizard'], ['light', 'Light', 0, 'wizard'], ['ray-of-frost', 'Ray of Frost', 0, 'wizard'],
                ['magic-missile', 'Magic Missile', 1, 'wizard'], ['shield', 'Shield', 1, 'wizard'], ['mage-armor', 'Mage Armor', 1, 'wizard'], ['detect-magic', 'Detect Magic', 1, 'wizard', false],
                ['misty-step', 'Misty Step', 2, 'wizard'], ['web', 'Web', 2, 'wizard', false], ['scorching-ray', 'Scorching Ray', 2, 'wizard'],
                ['fireball', 'Fireball', 3, 'wizard'], ['counterspell', 'Counterspell', 3, 'wizard'], ['fly', 'Fly', 3, 'wizard'], ['haste', 'Haste', 3, 'wizard', false],
                ['banishment', 'Banishment', 4, 'wizard'], ['polymorph', 'Polymorph', 4, 'wizard'], ['greater-invisibility', 'Greater Invisibility', 4, 'wizard', false],
                ['wall-of-force', 'Wall of Force', 5, 'wizard'], ['cone-of-cold', 'Cone of Cold', 5, 'wizard'],
                ['disintegrate', 'Disintegrate', 6, 'wizard'], ['chain-lightning', 'Chain Lightning', 6, 'wizard'],
                ['teleport', 'Teleport', 7, 'wizard'], ['finger-of-death', 'Finger of Death', 7, 'wizard', false],
                ['power-word-stun', 'Power Word Stun', 8, 'wizard'], ['mind-blank', 'Mind Blank', 8, 'wizard'],
                ['wish', 'Wish', 9, 'wizard'], ['time-stop', 'Time Stop', 9, 'wizard'], ['meteor-swarm', 'Meteor Swarm', 9, 'wizard', false],
            ],
            'personality' => 'Respondo a cada pregunta con otra pregunta.', 'ideal' => 'Conocimiento: el camino al poder y a la mejora.',
            'bond' => 'Protege una biblioteca que contiene un secreto peligroso.', 'flaw' => 'Subestima a quienes no saben magia.',
            'description' => 'Anciano de barba plateada y ojos que brillan con luz arcana.', 'notes' => 'Ficha de nivel máximo para probar la interfaz.',
        ];
    }
}
