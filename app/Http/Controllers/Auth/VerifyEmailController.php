<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use Illuminate\Auth\Events\Verified;
use Illuminate\Foundation\Auth\EmailVerificationRequest;
use Illuminate\Http\RedirectResponse;
use OpenApi\Attributes as OA;

class VerifyEmailController extends Controller
{
    #[OA\Get(
        path: "/api/verify-email/{id}/{hash}",
        summary: "Verificar dirección de correo electrónico",
        description: "Confirma el email del usuario mediante el enlace enviado por correo. Redirige al frontend tras finalizar.",
        tags: ["Autenticación"],
        parameters: [
            new OA\Parameter(
                name: "id",
                in: "path",
                description: "ID del usuario",
                required: true,
                schema: new OA\Schema(type: "integer")
            ),
            new OA\Parameter(
                name: "hash",
                in: "path",
                description: "Hash de verificación",
                required: true,
                schema: new OA\Schema(type: "string")
            ),
            new OA\Parameter(
                name: "expires",
                in: "query",
                description: "Timestamp de expiración de la firma",
                required: true,
                schema: new OA\Schema(type: "string")
            ),
            new OA\Parameter(
                name: "signature",
                in: "query",
                description: "Firma de seguridad de Laravel",
                required: true,
                schema: new OA\Schema(type: "string")
            )
        ],
        responses: [
            new OA\Response(
                response: 302,
                description: "Redirección al Dashboard del frontend con parámetro verified=1"
            ),
            new OA\Response(
                response: 401,
                description: "No autorizado o firma inválida"
            )
        ]
    )]
    public function __invoke(EmailVerificationRequest $request): RedirectResponse
    {
        if ($request->user()->hasVerifiedEmail()) {
            return redirect()->intended(
                config('app.frontend_url') . '/dashboard?verified=1'
            );
        }

        if ($request->user()->markEmailAsVerified()) {
            event(new Verified($request->user()));
        }

        return redirect()->intended(
            config('app.frontend_url') . '/dashboard?verified=1'
        );
    }
}
