<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use Illuminate\Http\JsonResponse;

use Illuminate\Http\Request;
use OpenApi\Attributes as OA;

class EmailVerificationNotificationController extends Controller
{
    #[OA\Post(
        path: "/api/email/verification-notification",
        summary: "Reenviar enlace de verificación de email",
        description: "Envía un nuevo enlace de verificación al correo del usuario autenticado.",
        tags: ["Autenticación"],
        security: [["bearerAuth" => []]],
        responses: [
            new OA\Response(
                response: 200,
                description: "Enlace enviado correctamente o email ya verificado",
                content: new OA\JsonContent(
                    properties: [
                        new OA\Property(property: "status", type: "string", example: "verification-link-sent"),
                    ]
                )
            ),
            new OA\Response(response: 401, description: "No autenticado")
        ]
    )]
    public function store(Request $request): JsonResponse
    {
        if ($request->user()->hasVerifiedEmail()) {
            return $this->successResponse(['status' => 'email-already-verified']);
        }

        $request->user()->sendEmailVerificationNotification();

        return $this->successResponse(['status' => 'verification-link-sent']);
    }
}

