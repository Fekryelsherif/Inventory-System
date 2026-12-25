<?php

namespace App\Swagger\EndPoints;

use OpenApi\Attributes as OA;

#[OA\Info(
    version: '1.0.0',
    description: 'API documentation for the Inventory Management System by Ahmed Fekry',
    title: 'Inventory Management API',
    contact: new OA\Contact(
        name: 'Ahmed Fekry',
        url: 'https://github.com/Fekryelsherif'
    )
)]
#[OA\Server(url: '/')]
#[OA\SecurityScheme(
    securityScheme: 'sanctum',
    type: 'http',
    bearerFormat: 'JWT',
    scheme: 'bearer'
)]
class SwaggerInfo {}
