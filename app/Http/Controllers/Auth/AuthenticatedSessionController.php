<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Http\Requests\Auth\LoginRequest;
use App\Models\User;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
<<<<<<< HEAD
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Auth;
=======
>>>>>>> feature/authentication-authorization
use OpenApi\Attributes as OA;

#[OA\Tag(name: "Autenticación", description: "Endpoints para manejar la sesión del usuario")]
class AuthenticatedSessionController extends Controller
{
    #[OA\Post(
<<<<<<< HEAD
        path: "/login",
=======
        path: "/api/login",
>>>>>>> feature/authentication-authorization
        summary: "Iniciar sesión",
        tags: ["Autenticación"],
        requestBody: new OA\RequestBody(
            required: true,
            content: new OA\JsonContent(
                required: ["email", "password"],
                properties: [
                    new OA\Property(property: "email", type: "string", format: "email", example: "diegoj1612@gmail.com"),
                    new OA\Property(property: "password", type: "string", format: "password", example: "password123")
                ]
            )
        ),
        responses: [
            new OA\Response(response: 204, description: "Sesión iniciada correctamente"),
            new OA\Response(response: 422, description: "Error de validación (credenciales incorrectas o formato inválido)")
        ]
    )]
    public function store(LoginRequest $request): Response
    {
        $request->authenticate();

        $user = User::where('email', $request->email)->first();
        $token = $user->createToken('auth-token')->plainTextToken;

        return $this->successResponse([
            'user' => $user,
            'token' => $token,
        ], 'Inicio de sesión exitoso');
    }

    #[OA\Post(
        path: "/logout",
        summary: "Cerrar sesión",
        tags: ["Autenticación"],
        security: [["bearerAuth" => []]],
        responses: [
            new OA\Response(response: 204, description: "Sesión cerrada correctamente")
        ]
    )]
    public function destroy(Request $request): Response
    {
        $request->user()->currentAccessToken()->delete();

        return $this->successResponse(message: 'Sesión cerrada exitosamente');
    }
}
