<?php

declare(strict_types=1);

require_once __DIR__ . '/../config/bootstrap.php';

use App\Core\Router;

// Inicializa el Router.
$router = new Router();

// Ruta GET de prueba.
$router->get('/test-router', function (): void {
    http_response_code(200);
    echo 'Ruta GET ejecutada correctamente.';
});

// Ruta POST de prueba.
$router->post('/test-router', function (): void {
    http_response_code(200);
    echo 'Ruta POST ejecutada correctamente.';
});

// Ruta protegida con middleware.
$router->get('/test-protected', function (): void {
    echo 'ERROR: El controlador no debería ejecutarse.';
}, [
    static function (): bool {
        http_response_code(403);
        echo 'Acceso bloqueado correctamente por middleware.';
        return false;
    }
]);

// Obtiene el método y la URI de la solicitud HTTP.
$method = $_SERVER['REQUEST_METHOD'] ?? 'GET';
// Obtiene únicamente la ruta solicitada después del archivo PHP.
$uri = $_SERVER['PATH_INFO'] ?? '/';

// Ejecuta el Router.
$router->dispatch($method, $uri);
