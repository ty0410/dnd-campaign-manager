<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Character;
use Illuminate\Http\Request;

/**
 * Monedas del personaje (cobre, plata, electro, oro y platino).
 * Solo el propietario puede modificarlas.
 */
class CharacterCurrencyController extends Controller
{
    private const COINS = ['copper', 'silver', 'electrum', 'gold', 'platinum'];

    public function update(Request $request, $characterId)
    {
        $character = Character::where('user_id', $request->user()->id)->find($characterId);

        if (! $character) {
            return response()->json(['message' => 'Personaje no encontrado.'], 404);
        }

        $rules = [];
        foreach (self::COINS as $coin) {
            $rules[$coin] = ['sometimes', 'integer', 'min:0', 'max:99999999'];
        }

        $validated = $request->validate($rules);

        $currency = $character->currency()->firstOrNew([]);
        $currency->fill($validated);
        $currency->character_id = $character->id;
        $currency->save();

        return response()->json([
            'message' => 'Monedas actualizadas.',
            'currency' => $currency->fresh(),
        ]);
    }
}
