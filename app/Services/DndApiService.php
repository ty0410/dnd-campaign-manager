<?php

namespace App\Services;

use Illuminate\Support\Facades\Http;

class DndApiService
{
    private string $baseUrl = 'https://www.dnd5eapi.co/api/2014';

    /** GET a la API y devuelve el JSON; lanza excepción si falla. */
    private function fetch(string $path, int $timeout = 15): array
    {
        return Http::timeout($timeout)->get($this->baseUrl . $path)->throw()->json();
    }

    /** Igual que fetch(), pero devuelve null si el recurso no existe (404). */
    private function fetchOrNull(string $path): ?array
    {
        $response = Http::timeout(15)->get($this->baseUrl . $path);

        if ($response->notFound()) {
            return null;
        }

        return $response->throw()->json();
    }

    /**
     * Obtiene la lista de monstruos.
     */
    public function getMonsters(): array
    {
        return $this->fetch('/monsters');
    }

    /**
     * Obtiene un monstruo por su identificador.
     */
    public function getMonster(string $index): ?array
    {
        return $this->fetchOrNull('/monsters/' . $index);
    }

    /**
     * Obtiene la lista de hechizos.
     */
    public function getSpells(): array
    {
        return $this->fetch('/spells');
    }

    /**
     * Obtiene un hechizo por su identificador.
     */
    public function getSpell(string $index): ?array
    {
        return $this->fetchOrNull('/spells/' . $index);
    }

    /**
     * Obtiene la lista de clases.
     */
    public function getClasses(): array
    {
        return $this->fetch('/classes');
    }

    /**
     * Obtiene una clase por su identificador, con las elecciones de competencias normalizadas.
     */
    public function getClass(string $index): ?array
    {
        $class = \Illuminate\Support\Facades\Cache::remember('dnd_class_' . $index, now()->addDay(), function () use ($index) {
            return $this->fetchOrNull('/classes/' . $index);
        });

        if (! $class) {
            return null;
        }

        $class['proficiency_choice_groups'] = $this->normalizeChoices($class['proficiency_choices'] ?? []);
        $class['multiclass_choice_groups'] = $this->normalizeChoices(data_get($class, 'multi_classing.proficiency_choices', []));

        return $class;
    }

    /**
     * Convierte las elecciones de la API (opciones directas, anidadas o categorías de equipo)
     * en grupos simples: {desc, choose, options:[{index,name}]}.
     */
    public function normalizeChoices(array $choices): array
    {
        $groups = [];
        foreach ($choices as $choice) {
            $choose = (int) ($choice['choose'] ?? 0);
            $options = $this->choiceOptions($choice['from'] ?? [], 0);
            if ($choose > 0 && $options) {
                $groups[] = [
                    'desc' => $choice['desc'] ?? '',
                    'choose' => $choose,
                    'options' => array_values($options),
                ];
            }
        }

        return $groups;
    }

    private function choiceOptions(array $from, int $depth): array
    {
        $found = [];
        if ($depth > 3) {
            return $found;
        }

        if (($from['option_set_type'] ?? null) === 'equipment_category' && ! empty($from['equipment_category']['index'])) {
            foreach ($this->getEquipmentCategoryItems($from['equipment_category']['index']) as $item) {
                $found[$item['index']] = $item;
            }
        }

        foreach (($from['options'] ?? []) as $option) {
            $item = $option['item'] ?? null;
            if (! $item && ! empty($option['index'])) {
                $item = $option;
            }
            if ($item && ! empty($item['index'])) {
                $found[$item['index']] = ['index' => $item['index'], 'name' => $item['name'] ?? $item['index']];
            }
            if (! empty($option['choice']['from'])) {
                $found += $this->choiceOptions($option['choice']['from'], $depth + 1);
            }
        }

        return $found;
    }

    /** Elementos de una categoría de equipo (p. ej. instrumentos musicales). */
    public function getEquipmentCategoryItems(string $category): array
    {
        return \Illuminate\Support\Facades\Cache::remember('dnd_equipment_category_' . $category, now()->addDay(), function () use ($category) {
            $response = Http::timeout(15)->get($this->baseUrl . '/equipment-categories/' . $category);
            if (! $response->successful()) {
                return [];
            }

            return collect($response->json('equipment', []))
                ->map(fn ($item) => ['index' => $item['index'], 'name' => $item['name'] ?? $item['index']])
                ->values()->all();
        }) ?: [];
    }

    /** Lista los conjuros disponibles para una clase en la API 2014. */
    public function getClassSpells(string $classIndex): array
    {
        return Http::timeout(20)->get($this->baseUrl . '/classes/' . $classIndex . '/spells')->throw()->json();
    }

    /** Consulta en paralelo los detalles de una lista de conjuros para evitar una petición secuencial por elemento. */
    public function getSpellDetailsForIndexes(array $indexes): array
    {
        $indexes = array_values(array_unique(array_filter($indexes)));
        if (!$indexes) return [];
        $missing = [];
        $cached = [];
        foreach ($indexes as $index) {
            $value = \Illuminate\Support\Facades\Cache::get('dnd_spell_' . $index);
            if ($value) $cached[$index] = $value;
            else $missing[] = $index;
        }
        foreach (array_chunk($missing, 25) as $batch) {
            $responses = \Illuminate\Support\Facades\Http::pool(function (\Illuminate\Http\Client\Pool $pool) use ($batch) {
                return array_map(fn ($index) => $pool->as($index)->timeout(15)->get($this->baseUrl . '/spells/' . $index), $batch);
            });
            foreach ($batch as $index) {
                $response = $responses[$index] ?? null;
                if ($response && $response->successful()) {
                    $cached[$index] = $response->json();
                    \Illuminate\Support\Facades\Cache::put('dnd_spell_' . $index, $cached[$index], now()->addDay());
                }
            }
        }
        return array_values($cached);
    }

    /** Lista de conjuros propia de una subclase lanzadora de conjuros. */
    public function getSubclassSpells(string $subclassIndex): array
    {
        return Http::timeout(20)->get($this->baseUrl . '/subclasses/' . $subclassIndex . '/spells')->throw()->json();
    }

    /** Detalle de una subclase. */
    public function getSubclass(string $index): ?array
    {
        $response = Http::timeout(15)->get($this->baseUrl . '/subclasses/' . $index);
        if ($response->notFound()) return null;
        $response->throw();
        return $response->json();
    }

    /** Progresión de una subclase por nivel. */
    public function getSubclassLevel(string $index, int $level): ?array
    {
        $response = Http::timeout(15)->get($this->baseUrl . '/subclasses/' . $index . '/levels/' . $level);
        if ($response->notFound()) return null;
        $response->throw();
        return $response->json();
    }

    /** Obtiene la descripción de un rasgo de clase. */
    public function getFeature(string $index): ?array
    {
        $response = Http::timeout(15)->get($this->baseUrl . '/features/' . $index);
        if ($response->notFound()) return null;
        $response->throw();
        return $response->json();
    }

    /** Lista las dotes disponibles en el catálogo 2014. */
    public function getFeats(): array
    {
        return \Illuminate\Support\Facades\Cache::remember('dnd_2014_feats', now()->addDay(), function () {
            return Http::timeout(20)->get($this->baseUrl . '/feats')->throw()->json();
        });
    }

    /** Obtiene el detalle de una dote. */
    public function getFeat(string $index): ?array
    {
        $response = Http::timeout(15)->get($this->baseUrl . '/feats/' . $index);
        if ($response->notFound()) return null;
        $response->throw();
        return $response->json();
    }

    /** Obtiene las características desbloqueadas por una clase en un nivel concreto. */
    public function getClassLevel(string $classIndex, int $level): ?array
    {
        $response = Http::timeout(15)->get($this->baseUrl . '/classes/' . $classIndex . '/levels/' . $level);
        if ($response->notFound()) return null;
        $response->throw();
        return $response->json();
    }

    /** Obtiene el detalle de una competencia del catálogo. */
    public function getProficiency(string $index): ?array
    {
        $response = Http::timeout(15)->get($this->baseUrl . '/proficiencies/' . $index);
        if ($response->notFound()) return null;
        $response->throw();
        return $response->json();
    }

    /**
     * Obtiene la lista de equipo.
     */
    public function getEquipment(): array
    {
        return $this->fetch('/equipment');
    }

    /**
     * Obtiene un objeto de equipo por su identificador.
     */
    public function getEquipmentItem(string $index): ?array
    {
        return $this->fetchOrNull('/equipment/' . $index);
    }

    /**
     * Obtiene la lista de razas.
     */
    public function getRaces(): array
    {
        return $this->fetch('/races');
    }

    /**
     * Obtiene una raza por su identificador.
     */
    public function getRace(string $index): ?array
    {
        return $this->fetchOrNull('/races/' . $index);
    }

    /**
     * Obtiene la lista de subrazas.
     */
    public function getSubraces(): array
    {
        return $this->fetch('/subraces');
    }

    /**
     * Obtiene una subraza por su identificador.
     */
    public function getSubrace(string $index): ?array
    {
        return $this->fetchOrNull('/subraces/' . $index);
    }

    /**
     * Obtiene la lista de trasfondos.
     */
    public function getBackgrounds(): array
    {
        return $this->fetch('/backgrounds');
    }

    /**
     * Obtiene un trasfondo por su identificador.
     */
    public function getBackground(string $index): ?array
    {
        return $this->fetchOrNull('/backgrounds/' . $index);
    }

    // ---- Índices enriquecidos para filtrar en la consulta de reglas -----------------
    // La API solo lista nombres; para filtrar por nivel, escuela, CR, tipo, etc. hay que
    // leer cada ficha. Se hace una vez en paralelo y se guarda una semana.

    public function getMonsterIndex(): array
    {
        return $this->enrichedIndex('monsters', fn ($d) => [
            'cr' => $d['challenge_rating'] ?? 0,
            'type' => $d['type'] ?? '',
            'size' => $d['size'] ?? '',
        ]);
    }

    public function getSpellIndex(): array
    {
        return $this->enrichedIndex('spells', fn ($d) => [
            'level' => $d['level'] ?? 0,
            'school' => $d['school']['index'] ?? '',
            'concentration' => (bool) ($d['concentration'] ?? false),
            'ritual' => (bool) ($d['ritual'] ?? false),
            'classes' => array_column($d['classes'] ?? [], 'index'),
            'attack' => ! empty($d['attack_type']),
            'save' => $d['dc']['dc_type']['index'] ?? null,
        ]);
    }

    public function getEquipmentIndex(): array
    {
        return $this->enrichedIndex('equipment', function ($d) {
            $category = $d['equipment_category']['index'] ?? '';
            $armor = $d['armor_category'] ?? null;

            return [
                'group' => $armor === 'Shield' ? 'shield' : $category,
                'sub' => $d['weapon_category'] ?? $armor ?? $d['gear_category']['name'] ?? $d['tool_category'] ?? $d['vehicle_category'] ?? '',
                'melee' => ($d['weapon_range'] ?? null),
            ];
        });
    }

    /**
     * Lista de un recurso con campos extra sacados de cada ficha.
     *
     * @param  callable(array): array  $pick
     */
    private function enrichedIndex(string $resource, callable $pick): array
    {
        $key = 'dnd_index_'.$resource;

        if ($cached = \Illuminate\Support\Facades\Cache::get($key)) {
            return $cached;
        }

        @set_time_limit(180);

        $list = Http::timeout(20)->get($this->baseUrl.'/'.$resource)->throw()->json('results', []);
        $rows = [];
        $complete = true;

        foreach (array_chunk($list, 30) as $batch) {
            $responses = Http::pool(fn (\Illuminate\Http\Client\Pool $pool) => array_map(
                fn ($item) => $pool->as($item['index'])->timeout(20)->get($this->baseUrl.'/'.$resource.'/'.$item['index']),
                $batch
            ));

            foreach ($batch as $item) {
                $response = $responses[$item['index']] ?? null;
                $detail = $response instanceof \Illuminate\Http\Client\Response && $response->successful() ? $response->json() : null;

                if ($detail === null) {
                    $complete = false;
                }

                $rows[] = ['index' => $item['index'], 'name' => $item['name']] + ($detail ? $pick($detail) : []);
            }
        }

        // Si alguna ficha falló, se guarda poco tiempo para reintentarlo pronto.
        \Illuminate\Support\Facades\Cache::put($key, $rows, $complete ? now()->addWeek() : now()->addMinutes(5));

        return $rows;
    }
}
