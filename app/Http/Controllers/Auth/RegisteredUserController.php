<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Models\User;
use Illuminate\Auth\Events\Registered;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\Rules;
use OpenApi\Attributes as OA;

class RegisteredUserController extends Controller
{
    #[OA\Post(
<<<<<<< HEAD
        path: "/register",
        summary: "Registrar un nuevo usuario",
        description: "Crea una cuenta de usuario, dispara el evento de registro (para envío de emails) e inicia sesión automáticamente.",
=======
        path: "/api/register",
        summary: "Registrar un nuevo usuario",
        description: "Crea una cuenta de usuario y retorna token de acceso.",
>>>>>>> feature/authentication-authorization
        tags: ["Autenticación"],
        requestBody: new OA\RequestBody(
            required: true,
            content: new OA\JsonContent(
                required: ["name", "email", "password", "password_confirmation"],
                properties: [
                    new OA\Property(property: "name", type: "string", example: "Diego Acuña"),
                    new OA\Property(property: "email", type: "string", format: "email", example: "diegoj1612@gmail.com"),
                    new OA\Property(property: "password", type: "string", format: "password", example: "password123"),
                    new OA\Property(property: "password_confirmation", type: "string", format: "password", example: "password123"),
                ]
            )
        ),
        responses: [
            new OA\Response(response: 204, description: "Usuario registrado e inicio de sesión exitoso"),
            new OA\Response(response: 422, description: "Error de validación (email duplicado, contraseñas no coinciden, etc.)")
        ]
    )]
    public function store(Request $request): Response
    {
        $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'string', 'lowercase', 'email', 'max:255', 'unique:' . User::class],
            'password' => ['required', 'confirmed', Rules\Password::defaults()],
        ]);

        $user = User::create([
            'name' => $request->name,
            'email' => $request->email,
            'password' => Hash::make($request->string('password')),
        ]);

        event(new Registered($user));

        $token = $user->createToken('auth-token')->plainTextToken;

        return $this->createdResponse([
            'user' => $user,
            'token' => $token,
        ], 'Usuario registrado exitosamente');
    }
<<<<<<< HEAD
}
=======
}

>>>>>>> feature/authentication-authorization
