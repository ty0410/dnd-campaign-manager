<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Friendship;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;

/**
 * Perfil propio y perfil público (nombre de usuario y foto).
 * El correo y el nombre real no se muestran a otros usuarios.
 */
class ProfileController extends Controller
{
    /** Perfil propio con sus estadísticas y la disponibilidad del cambio de usuario. */
    public function me(Request $request)
    {
        return response()->json($this->ownPayload($request->user()));
    }

    public function update(Request $request)
    {
        $user = $request->user();

        $validated = $request->validate([
            'name' => ['sometimes', 'required', 'string', 'max:255'],
            'username' => [
                'sometimes', 'required', 'string', 'min:3', 'max:30',
                'regex:/^[A-Za-z0-9_]+$/',
                Rule::unique('users', 'username')->ignore($user->id),
            ],
            'bio' => ['sometimes', 'nullable', 'string', 'max:300'],
            'play_style' => ['sometimes', 'nullable', Rule::in(User::PLAY_STYLES)],
            'favorite_class' => ['sometimes', 'nullable', Rule::in(User::CLASSES)],
            'show_characters' => ['sometimes', 'boolean'],
        ]);

        // El usuario público solo puede cambiarse una vez cada 30 días.
        if (isset($validated['username']) && $validated['username'] !== $user->username) {
            $next = $user->usernameNextChangeAt();

            if ($next) {
                return response()->json([
                    'message' => 'Podrás cambiar tu usuario a partir del '.$next->locale('es')->isoFormat('D [de] MMMM [de] YYYY').'.',
                    'errors' => ['username' => ['Cambio de usuario no disponible todavía.']],
                ], 422);
            }

            $user->username_changed_at = now();
        } else {
            unset($validated['username']);
        }

        $user->fill($validated)->save();

        return response()->json([
            'message' => 'Perfil actualizado.',
            ...$this->ownPayload($user->fresh()),
        ]);
    }

    public function changePassword(Request $request)
    {
        $data = $request->validate([
            'current_password' => ['required', 'current_password'],
            'password' => ['required', 'string', 'min:8', 'confirmed', 'different:current_password'],
        ]);

        $user = $request->user();
        $user->update(['password' => $data['password']]);

        // Cierra el resto de sesiones y conserva la actual.
        $user->tokens()->where('id', '!=', $user->currentAccessToken()?->id)->delete();

        return response()->json(['message' => 'Contraseña actualizada. Se han cerrado tus otras sesiones.']);
    }

    public function uploadAvatar(Request $request)
    {
        $request->validate([
            'avatar' => ['required', 'image', 'mimes:jpg,jpeg,png,webp', 'max:2048'],
        ]);

        $user = $request->user();

        if ($user->avatar_path) {
            Storage::disk('public')->delete($user->avatar_path);
        }

        $user->avatar_path = $request->file('avatar')->store('avatars', 'public');
        $user->save();

        return response()->json([
            'message' => 'Foto de perfil actualizada.',
            'user' => $user->fresh(),
        ]);
    }

    public function deleteAvatar(Request $request)
    {
        $user = $request->user();

        if ($user->avatar_path) {
            Storage::disk('public')->delete($user->avatar_path);
            $user->avatar_path = null;
            $user->save();
        }

        return response()->json([
            'message' => 'Foto de perfil eliminada.',
            'user' => $user->fresh(),
        ]);
    }

    /**
     * Perfil público de un usuario, con la relación que tiene con quien mira.
     */
    public function show(Request $request, string $username)
    {
        $viewer = $request->user();

        $user = User::where('username', $username)->whereNull('deactivated_at')->first();

        if (! $user) {
            return response()->json(['message' => 'Usuario no encontrado.'], 404);
        }

        $friendship = $viewer->id === $user->id
            ? null
            : Friendship::between($viewer->id, $user->id)->first();

        $relation = 'none';
        if ($viewer->id === $user->id) {
            $relation = 'self';
        } elseif ($friendship?->status === Friendship::ACCEPTED) {
            $relation = 'friends';
        } elseif ($friendship) {
            $relation = (int) $friendship->requester_id === (int) $viewer->id ? 'pending_sent' : 'pending_received';
        }

        return response()->json([
            'id' => $user->id,
            'username' => $user->username,
            'avatar_url' => $user->avatar_url,
            'is_admin' => $user->isAdmin(),
            'member_since' => $user->created_at,
            'bio' => $user->bio,
            'play_style' => $user->play_style,
            'favorite_class' => $user->favorite_class,
            'stats' => $this->stats($user),
            'characters' => $user->show_characters || $viewer->id === $user->id
                ? $user->characters()->with('characterClasses')->latest('id')->limit(12)->get()->map(fn ($c) => [
                    'id' => $c->id,
                    'name' => $c->name,
                    'race' => $c->race,
                    'level' => $c->level,
                    'image_url' => $c->image_url,
                    'classes' => $c->characterClasses->map(fn ($k) => $k->class ?: $k->class_index)->filter()->implode(' / '),
                ])->values()
                : null,
            'relation' => $relation,
            'friendship_id' => $friendship?->id,
            // Un usuario normal no puede enviar solicitudes a un administrador.
            'can_request' => $relation === 'none' && ($viewer->isAdmin() || ! $user->isAdmin()),
        ]);
    }

    private function ownPayload(User $user): array
    {
        $next = $user->usernameNextChangeAt();

        return [
            'user' => $user,
            'username_next_change_at' => $next?->toIso8601String(),
            'stats' => $this->stats($user),
        ];
    }

    /** Cifras de actividad: personajes, campañas dirigidas, campañas jugadas y amigos. */
    private function stats(User $user): array
    {
        return [
            'characters' => $user->characters()->count(),
            'campaigns_mastered' => $user->masteredCampaigns()->count(),
            'campaigns_played' => $user->campaigns()->where('campaigns.master_id', '!=', $user->id)->count(),
            'friends' => Friendship::where('status', Friendship::ACCEPTED)
                ->where(fn ($q) => $q->where('requester_id', $user->id)->orWhere('addressee_id', $user->id))
                ->count(),
            'highest_level' => (int) $user->characters()->max('level'),
        ];
    }
}
