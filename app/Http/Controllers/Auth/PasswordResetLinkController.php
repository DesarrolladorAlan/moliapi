<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Password;
use Illuminate\Validation\ValidationException;
use OpenApi\Attributes as OA;

class PasswordResetLinkController extends Controller
{
    #[OA\Post(
        path: "/forgot-password",
        summary: "Solicitar enlace de restablecimiento de contraseña",
        description: "Envía un correo electrónico con el link para recuperar la cuenta.",
        tags: ["Autenticación"],
        requestBody: new OA\RequestBody(
            required: true,
            content: new OA\JsonContent(
                required: ["email"],
                properties: [
                    new OA\Property(property: "email", type: "string", format: "email", example: "diegoj1612@gmail.com")
                ]
            )
        ),
        responses: [
            new OA\Response(
                response: 200,
                description: "Enlace enviado exitosamente",
                content: new OA\JsonContent(
                    properties: [
                        new OA\Property(property: "status", type: "string", example: "Hemos enviado por correo el enlace para restablecer tu contraseña.")
                    ]
                )
            ),
            new OA\Response(
                response: 422,
                description: "Error de validación (email no encontrado o formato inválido)"
            )
        ]
    )]
    public function store(Request $request): JsonResponse
    {
        $request->validate([
            'email' => ['required', 'email'],
        ]);

        // We will send the password reset link to this user. Once we have attempted
        // to send the link, we will examine the response then see the message we
        // need to show to the user. Finally, we'll send out a proper response.
        $status = Password::sendResetLink(
            $request->only('email')
        );

        if ($status != Password::RESET_LINK_SENT) {
            throw ValidationException::withMessages([
                'email' => [__($status)],
            ]);
        }

        return response()->json(['status' => __($status)]);
    }
}
