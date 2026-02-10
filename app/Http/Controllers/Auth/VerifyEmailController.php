<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use Illuminate\Auth\Events\Verified;
use Illuminate\Foundation\Auth\EmailVerificationRequest;
use Illuminate\Http\JsonResponse;
use OpenApi\Attributes as OA;

class VerifyEmailController extends Controller
{
    #[OA\Get(
        path: "/api/verify-email/{id}/{hash}",
        summary: "Verificar dirección de correo electrónico",
        description: "Confirma el email del usuario mediante el enlace enviado por correo.",
        tags: ["Autenticación"],
        parameters: [
            new OA\Parameter(name: "id", in: "path", required: true, description: "ID del usuario", schema: new OA\Schema(type: "integer")),
            new OA\Parameter(name: "hash", in: "path", required: true, description: "Hash de verificación", schema: new OA\Schema(type: "string")),
            new OA\Parameter(name: "expires", in: "query", required: true, description: "Timestamp de expiración", schema: new OA\Schema(type: "string")),
            new OA\Parameter(name: "signature", in: "query", required: true, description: "Firma de seguridad", schema: new OA\Schema(type: "string")),
        ],
        responses: [
            new OA\Response(response: 200, description: "Email verificado correctamente"),
            new OA\Response(response: 401, description: "No autorizado")
        ]
    )]
    public function __invoke(EmailVerificationRequest $request): JsonResponse
    {
        if ($request->user()->hasVerifiedEmail()) {
            return response()->json([
                'message' => 'El email ya fue verificado anteriormente.',
            ]);
        }

        if ($request->user()->markEmailAsVerified()) {
            event(new Verified($request->user()));
        }

        return response()->json([
            'message' => 'Email verificado correctamente.',
        ]);
    }
}

