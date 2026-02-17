<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use OpenApi\Attributes as OA;

class EmailVerificationNotificationController extends Controller
{
    #[OA\Post(
        path: "/api/email/verification-notification",
        summary: "Reenviar enlace de verificación de email",
        description: "Envía un nuevo enlace de verificación al correo del usuario autenticado si aún no ha sido verificado.",
        tags: ["Autenticación"],
        security: [["bearerAuth" => []]],
        responses: [
            new OA\Response(
                response: 200,
                description: "Enlace enviado correctamente",
                content: new OA\JsonContent(
                    properties: [
                        new OA\Property(property: "status", type: "string", example: "verification-link-sent")
                    ]
                )
            ),
            new OA\Response(
                response: 302,
                description: "Redirección al Dashboard (si el usuario ya estaba verificado)"
            ),
            new OA\Response(
                response: 401,
                description: "No autenticado"
            )
        ]
    )]
    public function store(Request $request): JsonResponse|RedirectResponse
    {
        if ($request->user()->hasVerifiedEmail()) {
            return $this->successResponse(['status' => 'email-already-verified']);
        }

        $request->user()->sendEmailVerificationNotification();

        return $this->successResponse(['status' => 'verification-link-sent']);
    }
}
