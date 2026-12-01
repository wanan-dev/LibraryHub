<?php

namespace App\Http\Controllers;

use Illuminate\Foundation\Auth\Access\AuthorizesRequests;
use OpenApi\Attributes as OA;

#[OA\Info(title: 'LibraryHub API', version: '1.0.0', description: 'REST API бібліотеки')]
#[OA\Server(url: 'http://127.0.0.1:8000/api/v1', description: 'Локальний сервер')]
#[OA\SecurityScheme(securityScheme: 'bearerAuth', type: 'http', scheme: 'bearer', bearerFormat: 'Sanctum')]
abstract class Controller
{
    use AuthorizesRequests;
}
