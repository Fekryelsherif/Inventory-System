<?php

namespace App\Swagger\EndPoints;

/**
 * @OA\Info(
 *     title="Inventory Management API",
 *     version="1.0.0",
 *     description="API documentation for the Inventory Management System by Ahmed Fekry",
 *     @OA\Contact(
 *         name="Ahmed Fekry",
 *         url="https://github.com/Fekryelsherif"
 *     )
 * )
 *
 * @OA\SecurityScheme(
 *     securityScheme="sanctum",
 *     type="http",
 *     scheme="bearer",
 *     bearerFormat="JWT"
 * )
 */
class SwaggerInfo {}
