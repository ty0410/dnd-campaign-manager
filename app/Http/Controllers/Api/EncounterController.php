<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Encounter;
use App\Models\GameSession;
use App\Services\TurnOrder;
use Illuminate\Http\Request;

class EncounterController extends Controller
{
    public function index(Request $request, $campaignId)
    {
        $campaign = $request->user()
            ->masteredCampaigns()
            ->find($campaignId);

        if (!$campaign) {
            return response()->json([
                'message' => 'Campaña no encontrada o no tienes acceso a ella.',
            ], 404);
        }

        $encounters = $campaign->encounters()
            ->with('gameSession')
            ->with('combatants')
            ->get();

        return response()->json($encounters);
    }

    public function store(Request $request, $campaignId)
    {
        $campaign = $request->user()
            ->masteredCampaigns()
            ->find($campaignId);

        if (!$campaign) {
            return response()->json([
                'message' => 'Campaña no encontrada o no tienes acceso a ella.',
            ], 404);
        }

        $validated = $request->validate([
            'game_session_id' => ['nullable', 'integer', 'exists:game_sessions,id'],
            'name' => ['required', 'string', 'max:255'],
            'description' => ['nullable', 'string', 'max:3000'],
            // Por ahora solo existen encuentros de combate (el gestor de otros tipos no está diseñado).
            'type' => ['nullable', 'string', 'in:combat'],
            'status' => ['nullable', 'string', 'in:planned,active,completed'],
        ]);

        if (!empty($validated['game_session_id'])) {
            $session = GameSession::where('id', $validated['game_session_id'])
                ->where('campaign_id', $campaign->id)
                ->first();

            if (!$session) {
                return response()->json([
                    'message' => 'La sesión de juego no pertenece a esta campaña.',
                ], 422);
            }
        }

        $encounter = $campaign->encounters()->create([
            'game_session_id' => $validated['game_session_id'] ?? null,
            'name' => $validated['name'],
            'description' => $validated['description'] ?? null,
            'type' => 'combat',
            'status' => $validated['status'] ?? 'planned',
        ]);

        return response()->json([
            'message' => 'Encuentro creado correctamente.',
            'encounter' => $encounter,
        ], 201);
    }

    public function show(Request $request, $id)
    {
        $encounter = Encounter::with([
            'campaign',
            'gameSession',
            'combatants',
        ])->find($id);

        if (!$encounter) {
            return response()->json([
                'message' => 'Encuentro no encontrado.',
            ], 404);
        }

        $hasAccess = $request->user()
            ->masteredCampaigns()
            ->where('campaigns.id', $encounter->campaign_id)
            ->exists();

        if (!$hasAccess) {
            return response()->json([
                'message' => 'No tienes acceso a este encuentro.',
            ], 404);
        }

        return response()->json($encounter);
    }

    public function update(Request $request, $id)
    {
        $encounter = Encounter::find($id);

        if (!$encounter) {
            return response()->json([
                'message' => 'Encuentro no encontrado.',
            ], 404);
        }

        $hasAccess = $request->user()
            ->masteredCampaigns()
            ->where('campaigns.id', $encounter->campaign_id)
            ->exists();

        if (!$hasAccess) {
            return response()->json([
                'message' => 'No tienes acceso a este encuentro.',
            ], 404);
        }

        $validated = $request->validate([
            'game_session_id' => ['nullable', 'integer', 'exists:game_sessions,id'],
            'name' => ['required', 'string', 'max:255'],
            'description' => ['nullable', 'string', 'max:3000'],
            // Por ahora solo existen encuentros de combate (el gestor de otros tipos no está diseñado).
            'type' => ['nullable', 'string', 'in:combat'],
            'status' => ['nullable', 'string', 'in:planned,active,completed'],
        ]);

        if (!empty($validated['game_session_id'])) {
            $session = GameSession::where('id', $validated['game_session_id'])
                ->where('campaign_id', $encounter->campaign_id)
                ->first();

            if (!$session) {
                return response()->json([
                    'message' => 'La sesión de juego no pertenece a esta campaña.',
                ], 422);
            }
        }

        $encounter->update([
            'game_session_id' => $validated['game_session_id'] ?? null,
            'name' => $validated['name'],
            'description' => $validated['description'] ?? null,
            'type' => 'combat',
            'status' => $validated['status'] ?? $encounter->status,
        ]);

        return response()->json([
            'message' => 'Encuentro actualizado correctamente.',
            'encounter' => $encounter,
        ]);
    }

    public function destroy(Request $request, $id)
    {
        $encounter = Encounter::find($id);

        if (!$encounter) {
            return response()->json([
                'message' => 'Encuentro no encontrado.',
            ], 404);
        }

        $hasAccess = $request->user()
            ->masteredCampaigns()
            ->where('campaigns.id', $encounter->campaign_id)
            ->exists();

        if (!$hasAccess) {
            return response()->json([
                'message' => 'No tienes acceso a este encuentro.',
            ], 404);
        }

        $encounter->delete();

        return response()->json([
            'message' => 'Encuentro eliminado correctamente.',
        ]);
    }

    /**
     * Encuentro del que el usuario es Dungeon Master, con sus combatientes (o la respuesta de error).
     */
    private function ownedEncounter(Request $request, $id): Encounter|\Illuminate\Http\JsonResponse
    {
        $encounter = Encounter::with('combatants')->find($id);

        if (!$encounter) {
            return response()->json(['message' => 'Encuentro no encontrado.'], 404);
        }

        $hasAccess = $request->user()
            ->masteredCampaigns()
            ->where('campaigns.id', $encounter->campaign_id)
            ->exists();

        if (!$hasAccess) {
            return response()->json(['message' => 'No tienes acceso a este encuentro.'], 404);
        }

        return $encounter;
    }

    private function turnResponse(Encounter $encounter, string $message)
    {
        return response()->json([
            'message' => $message,
            'encounter' => $encounter->fresh()->load('combatants'),
        ]);
    }

    /**
     * Empieza (o reinicia) el combate: ronda 1 y turno del combatiente con más iniciativa.
     */
    public function start(Request $request, $id)
    {
        $encounter = $this->ownedEncounter($request, $id);

        if ($encounter instanceof \Illuminate\Http\JsonResponse) {
            return $encounter;
        }

        if ($encounter->combatants->isEmpty()) {
            return response()->json(['message' => 'Añade al menos un combatiente antes de empezar.'], 422);
        }

        $first = TurnOrder::first($encounter->combatants);

        if (!$first) {
            return response()->json(['message' => 'Todos los combatientes están derrotados.'], 422);
        }

        $encounter->update([
            'status' => 'active',
            'round' => 1,
            'current_combatant_id' => $first->id,
        ]);

        return $this->turnResponse($encounter, 'Combate iniciado.');
    }

    /**
     * Pasa el turno al siguiente combatiente en pie; al dar la vuelta empieza una nueva ronda.
     */
    public function nextTurn(Request $request, $id)
    {
        $encounter = $this->ownedEncounter($request, $id);

        if ($encounter instanceof \Illuminate\Http\JsonResponse) {
            return $encounter;
        }

        if ($encounter->status !== 'active') {
            return response()->json(['message' => 'El combate no está en curso.'], 422);
        }

        [$next, $newRound] = TurnOrder::next($encounter->combatants, $encounter->current_combatant_id);

        if (!$next) {
            return response()->json(['message' => 'Todos los combatientes están derrotados.'], 422);
        }

        $encounter->update([
            'round' => max(1, $encounter->round) + ($newRound ? 1 : 0),
            'current_combatant_id' => $next->id,
        ]);

        return $this->turnResponse($encounter, 'Turno actualizado.');
    }

    /**
     * Termina el combate: queda completado y sin turno activo (la ronda alcanzada se conserva).
     */
    public function end(Request $request, $id)
    {
        $encounter = $this->ownedEncounter($request, $id);

        if ($encounter instanceof \Illuminate\Http\JsonResponse) {
            return $encounter;
        }

        $encounter->update([
            'status' => 'completed',
            'current_combatant_id' => null,
        ]);

        return $this->turnResponse($encounter, 'Combate terminado.');
    }
}
