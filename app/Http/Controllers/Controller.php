<?php

namespace App\Http\Controllers;

use OpenApi\Attributes as OA;

#[OA\Info(
    version: "1.0.0",
    description: "Documentation for hsopital management system api",
    title: "Hospital Management System API",
)]
#[OA\Server(
    url: "http://127.0.0.1:8000/api",
    description: "Local Development Server"
)]
#[OA\SecurityScheme(
    securityScheme: 'bearerAuth',
    type: 'http',
    name: 'Authorization',
    in: 'header',
    bearerFormat: 'JWT',
    scheme: 'bearer'
)]

abstract class Controller
{
    //
}
