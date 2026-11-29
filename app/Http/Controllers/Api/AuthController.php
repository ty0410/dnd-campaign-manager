<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;

class AuthController extends Controller
{
    public function register(Request $request)
{
    $validated = $request->validate([
        'name' => ['required', 'string', 'max:255'],
        'username' => ['required', 'string', 'min:3', 'max:30', 'regex:/^[A-Za-z0-9_]+$/', 'unique:users,username'],
        'email' => ['required', 'string', 'email', 'max:255', 'unique:users,email'],
        'password' => ['required', 'string', 'min:8', 'confirmed'],
    ]);

    // El registro público solo crea usuarios normales: el rol no es asignable
    // en masa y la base de datos lo fija a «user» por defecto.
    $user = \App\Models\User::create([
        'name' => $validated['name'],
        'username' => $validated['username'],
        'email' => $validated['email'],
        'password' => $validated['password'],
    ])->fresh();

    $token = $user->createToken('api-token')->plainTextToken;

    return response()->json([
        'message' => 'Usuario registrado correctamente.',
        'user' => $user,
        'token' => $token,
    ], 201);
}
public function login(Request $request)
{
    $validated = $request->validate([
        'email' => ['required', 'email'],
        'password' => ['required', 'string'],
    ]);

    if (!\Illuminate\Support\Facades\Auth::attempt([
        'email' => $validated['email'],
        'password' => $validated['password'],
    ])) {
        return response()->json([
            'message' => 'Las credenciales no son correctas.',
        ], 401);
    }

    $user = \App\Models\User::where('email', $validated['email'])->first();

    if ($user->isDeactivated()) {
        return response()->json([
            'message' => 'Esta cuenta ha sido dada de baja. Contacta con un administrador.',
        ], 403);
    }

    $token = $user->createToken('api-token')->plainTextToken;

    return response()->json([
        'message' => 'Inicio de sesión correcto.',
        'user' => $user,
        'token' => $token,
    ]);
}
public function logout(Request $request)
{
    $request->user()->currentAccessToken()->delete();

    return response()->json([
        'message' => 'Sesión cerrada correctamente.',
    ]);
}

    /**
     * Envía el enlace de recuperación. La respuesta es siempre la misma para
     * no revelar si un correo está registrado.
     */
    public function forgotPassword(Request $request)
    {
        $data = $request->validate(['email' => ['required', 'email']]);

        try {
            \Illuminate\Support\Facades\Password::sendResetLink($data);
        } catch (\Throwable $e) {
            report($e);
        }

        return response()->json([
            'message' => 'Si el correo está registrado, recibirás un enlace para restablecer la contraseña.',
        ]);
    }

    public function resetPassword(Request $request)
    {
        $data = $request->validate([
            'token' => ['required', 'string'],
            'email' => ['required', 'email'],
            'password' => ['required', 'string', 'min:8', 'confirmed'],
        ]);

        $status = \Illuminate\Support\Facades\Password::reset(
            $data,
            function (\App\Models\User $user, string $password) {
                $user->forceFill(['password' => \Illuminate\Support\Facades\Hash::make($password)])->save();
                $user->tokens()->delete();
            }
        );

        if ($status !== \Illuminate\Support\Facades\Password::PASSWORD_RESET) {
            return response()->json(['message' => 'El enlace no es válido o ha caducado.'], 422);
        }

        return response()->json(['message' => 'Contraseña actualizada. Ya puedes iniciar sesión.']);
    }
}
