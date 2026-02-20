<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Http\Requests\Auth\LoginRequest;
use App\Models\User;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Http;
use OpenApi\Attributes as OA;

#[OA\Tag(name: "Autenticación", description: "Endpoints para manejar la sesión del usuario")]
class AuthenticatedSessionController extends Controller
{
    #[OA\Post(
        path: "/api/login",
        summary: "Iniciar sesión",
        description: "Autentica al usuario y devuelve un token Bearer OAuth2 para usar en peticiones protegidas.",
        tags: ["Autenticación"],
        requestBody: new OA\RequestBody(
            required: true,
            content: new OA\JsonContent(
                required: ["email", "password"],
                properties: [
                    new OA\Property(property: "email", type: "string", format: "email", example: "admin@test.com"),
                    new OA\Property(property: "password", type: "string", format: "password", example: "password")
                ]
            )
        ),
        responses: [
            new OA\Response(
                response: 200,
                description: "Sesión iniciada correctamente",
                content: new OA\JsonContent(
                    properties: [
                        new OA\Property(property: "success", type: "boolean", example: true),
                        new OA\Property(property: "message", type: "string", example: "Inicio de sesión exitoso"),
                        new OA\Property(
                            property: "data",
                            type: "object",
                            properties: [
                                new OA\Property(property: "token_type", type: "string", example: "Bearer"),
                                new OA\Property(property: "access_token", type: "string"),
                                new OA\Property(property: "expires_in", type: "integer", example: 1296000),
                                new OA\Property(property: "user", type: "object"),
                            ]
                        ),
                    ]
                )
            ),
            new OA\Response(response: 422, description: "Credenciales incorrectas o formato inválido")
        ]
    )]
    public function store(LoginRequest $request): JsonResponse
    {
        $request->authenticate();

        $user = User::where('email', $request->email)->first();

        // Generate a Personal Access Token via Passport
        $tokenResult = $user->createToken('login-token', ['profile', 'admin']);

        return $this->successResponse([
            'token_type' => 'Bearer',
            'access_token' => $tokenResult->accessToken,
            'expires_in' => config('passport.tokens_expire_in', 1296000),
            'user' => $user->load('roles'),
        ], 'Inicio de sesión exitoso');
    }

    #[OA\Post(
        path: "/api/logout",
        summary: "Cerrar sesión",
        description: "Revoca el token OAuth2 actual del usuario.",
        tags: ["Autenticación"],
        security: [["oauth2" => []]],
        responses: [
            new OA\Response(response: 200, description: "Sesión cerrada correctamente"),
            new OA\Response(response: 401, description: "No autenticado")
        ]
    )]
    public function destroy(Request $request): JsonResponse
    {
        // Revoke the current Passport token
        $request->user()->token()->revoke();

        return $this->successResponse(message: 'Sesión cerrada exitosamente');
    }
}
