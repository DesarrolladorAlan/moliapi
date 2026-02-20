<?php

namespace App\Http\Controllers;

use App\Traits\ApiResponse;
use OpenApi\Attributes as OA;

#[OA\Info(
    version: "1.0.0",
    title: "MoliAPI Documentation",
    description: "API para el sistema MoliAPI",
    contact: new OA\Contact(email: "diegoj1612@gmail.com")
)]
#[OA\Server(url: "http://moliapi.test", description: "Servidor Local Herd")]
#[OA\SecurityScheme(
    securityScheme: "oauth2",
    type: "oauth2",
    flows: [
        new OA\Flow(
            flow: "password",
            tokenUrl: "http://moliapi.test/oauth/token",
            refreshUrl: "http://moliapi.test/oauth/token",
            scopes: [
                "profile" => "Acceso a información básica del perfil",
                "admin" => "Acceso a funciones administrativas"
            ]
        ),
        new OA\Flow(
            flow: "clientCredentials",
            tokenUrl: "http://moliapi.test/oauth/token",
            scopes: [
                "service" => "Acceso para comunicación servicio-a-servicio"
            ]
        )
    ],
    description: "OAuth 2.0 - Password: client_id=019c7bf2-f387-73e5-a12a-1ea67090b148 | secret=TEFymphD40qUsUmnOA2uNzqNjrdIjvpa83gAwyuq"
)]
abstract class Controller
{
    use ApiResponse;
}
