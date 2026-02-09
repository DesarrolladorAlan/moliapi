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
        path: "/verify-email/{id}/{hash}",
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
            new OA\Response(response: 302, description: "Redirección al Dashboard"),
            new OA\Response(response: 401, description: "No autorizado")
        ]
    )]
    public function __invoke(EmailVerificationRequest $request): RedirectResponse
    {
        if ($request->user()->hasVerifiedEmail()) {
            return redirect()->intended(
                config('app.frontend_url').'/dashboard?verified=1'
            );
        }

        if ($request->user()->markEmailAsVerified()) {
            event(new Verified($request->user()));
        }

        return redirect()->intended(
            config('app.frontend_url').'/dashboard?verified=1'
        );
    }
}

