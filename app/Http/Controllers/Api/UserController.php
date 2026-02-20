<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use OpenApi\Attributes as OA;

#[OA\Tag(name: "Usuario", description: "Información del usuario autenticado")]
class UserController extends Controller
{
    #[OA\Get(
        path: "/api/user",
        summary: "Obtener perfil del usuario autenticado",
        description: "Retorna los datos del usuario actual con sus roles y permisos.",
        tags: ["Usuario"],
        security: [["oauth2" => ["profile"]]],
        responses: [
            new OA\Response(
                response: 200,
                description: "Datos del usuario",
                content: new OA\JsonContent(
                    properties: [
                        new OA\Property(property: "success", type: "boolean", example: true),
                        new OA\Property(
                            property: "data",
                            type: "object",
                            properties: [
                                new OA\Property(property: "id", type: "integer", example: 1),
                                new OA\Property(property: "name", type: "string", example: "Admin Tester"),
                                new OA\Property(property: "email", type: "string", example: "admin@test.com"),
                                new OA\Property(
                                    property: "roles",
                                    type: "array",
                                    items: new OA\Items(type: "object", properties: [
                                        new OA\Property(property: "id", type: "integer"),
                                        new OA\Property(property: "name", type: "string", example: "admin"),
                                    ])
                                ),
                            ]
                        ),
                        new OA\Property(property: "message", type: "string", example: "Perfil obtenido exitosamente"),
                    ]
                )
            ),
            new OA\Response(response: 401, description: "No autenticado"),
        ]
    )]
    public function show(Request $request): JsonResponse
    {
        return $this->successResponse(
            $request->user()->load('roles', 'permissions'),
            'Perfil obtenido exitosamente'
        );
    }
}
