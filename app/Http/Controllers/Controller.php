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
    securityScheme: "bearerAuth",
    type: "http",
    name: "Authorization",
    in: "header",
    scheme: "bearer",
    bearerFormat: "JWT",
    description: "Usa un token Bearer para autenticarte"
)]
abstract class Controller
{
    use ApiResponse;
}
