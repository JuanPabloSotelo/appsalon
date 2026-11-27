<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\User;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\ValidationException;

class AuthApiController extends Controller
{
    /** POST /api/login — valida credenciales y entrega un token de acceso. */
    public function login(Request $request): JsonResponse
    {
        $credenciales = $request->validate([
            'email'    => 'required|email',
            'password' => 'required',
        ]);

        if (! Auth::validate($credenciales)) {
            throw ValidationException::withMessages([
                'email' => ['El correo o la contraseña son incorrectos.'],
            ]);
        }

        $usuario = User::where('email', $credenciales['email'])->first();

        if (! $usuario->activo) {
            throw ValidationException::withMessages([
                'email' => ['Tu cuenta ha sido desactivada.'],
            ]);
        }

        $token = $usuario->createToken('token-api')->plainTextToken;

        return response()->json([
            'token'   => $token,
            'usuario' => $usuario->only('id', 'nombre', 'apellido', 'email', 'admin'),
        ]);
    }
}