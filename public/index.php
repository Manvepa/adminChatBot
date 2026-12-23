<?php

declare(strict_types=1);

/*
|--------------------------------------------------------------------------
| Inicialización de la aplicación
|--------------------------------------------------------------------------
| Carga la configuración, el autoloader y los servicios necesarios.
*/

require_once __DIR__ . '/../config/bootstrap.php';

require_once __DIR__ . '/../src/Services/ApiClient.php';
require_once __DIR__ . '/../src/Services/AuthService.php';
require_once __DIR__ . '/../src/Services/DocumentService.php';
require_once __DIR__ . '/../src/Services/UserService.php';
require_once __DIR__ . '/../src/Services/ChatService.php';
require_once __DIR__ . '/../src/Services/HealthService.php';
require_once __DIR__ . '/../src/Services/AuditService.php';

/*
|--------------------------------------------------------------------------
| Cargar y registrar las rutas
|--------------------------------------------------------------------------
| Todas las rutas disponibles se encuentran centralizadas
| en config/routes.php.
*/

$router = require __DIR__ . '/../config/routes.php';

/*
|--------------------------------------------------------------------------
| Obtener la ruta base de la aplicación
|--------------------------------------------------------------------------
| Permite ejecutar el proyecto desde un subdirectorio,
| sin depender de la raíz del dominio.
*/

$basePath = rtrim((string) config('app.base_path', ''), '/');

/*
|--------------------------------------------------------------------------
| Obtener la URI solicitada
|--------------------------------------------------------------------------
| Se extrae únicamente el path, descartando los parámetros
| de consulta antes de enviarlo al Router.
*/

$requestUri = $_SERVER['REQUEST_URI'] ?? '/';

$requestPath = parse_url($requestUri, PHP_URL_PATH);

if (!is_string($requestPath) || $requestPath === '') {
    $requestPath = '/';
}

/*
|--------------------------------------------------------------------------
| Eliminar el prefijo de la aplicación
|--------------------------------------------------------------------------
| Apache recibe direcciones como:
| /adminChatBot/public/login
|
| Nuestro Router trabaja con:
| /login
*/

if ($basePath !== '') {

    if ($requestPath === $basePath) {

        $requestPath = '/';

    } elseif (str_starts_with($requestPath, $basePath . '/')) {

        $requestPath = substr(
            $requestPath,
            strlen($basePath)
        );

    } else {

        http_response_code(404);
        echo 'Página no encontrada.';
        exit;
    }
}

/*
|--------------------------------------------------------------------------
| Despachar la solicitud
|--------------------------------------------------------------------------
| El Router identifica el método HTTP y la ruta correspondiente,
| ejecuta los middleware y finalmente llama al controlador.
*/

$requestMethod = $_SERVER['REQUEST_METHOD'] ?? 'GET';

$router->dispatch(
    $requestMethod,
    $requestPath
);
