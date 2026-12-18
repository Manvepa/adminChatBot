<?php

declare(strict_types=1);

use App\Core\Router;
use App\Controllers\AuthController;
use App\Controllers\DashboardController;
use App\Middleware\AuthMiddleware;
use App\Middleware\RoleMiddleware;
use App\Middleware\CsrfMiddleware;
use App\Controllers\DocumentController;

/*
|--------------------------------------------------------------------------
| Registro de rutas de la aplicación
|--------------------------------------------------------------------------
| Centraliza las direcciones disponibles y las relaciona
| con sus respectivos controladores y middleware.
*/

$router = new Router();

/*
|--------------------------------------------------------------------------
| Controladores y middleware
|--------------------------------------------------------------------------
*/

// Instanciar los controladores disponibles.
$authController = new AuthController();
$dashboardController = new DashboardController();
$documentController = new DocumentController();

// Instanciar los middleware de seguridad.
$authMiddleware = new AuthMiddleware();
$roleMiddleware = new RoleMiddleware();
$csrfMiddleware = new CsrfMiddleware();

/*
|--------------------------------------------------------------------------
| Middleware de autenticación
|--------------------------------------------------------------------------
*/

// Verificar que exista una sesión autenticada.
$requireAuth = static function () use ($authMiddleware): bool {
    return $authMiddleware->handle();
};

/*
|--------------------------------------------------------------------------
| Middleware de autorización
|--------------------------------------------------------------------------
*/

// Permitir el acceso exclusivamente a administradores.
$requireAdmin = static function () use ($roleMiddleware): bool {
    return $roleMiddleware->handle(['admin']);
};

/*
|--------------------------------------------------------------------------
| Middleware CSRF
|--------------------------------------------------------------------------
*/

// Iniciar la sesión antes de validar el token CSRF.
$validateCsrf = static function () use ($csrfMiddleware): bool {
    \AuthService::isAuthenticated();

    return $csrfMiddleware->handle();
};

/*
|--------------------------------------------------------------------------
| Rutas de autenticación
|--------------------------------------------------------------------------
*/

// Mostrar el formulario de inicio de sesión.
$router->get('/login', function () use ($authController): void {
    $authController->showLogin();
});

// Procesar el inicio de sesión.
$router->post('/login', function () use ($authController): void {
    $authController->login();
}, [$validateCsrf]);

// Cerrar la sesión del usuario autenticado.
$router->post('/logout', function () use ($authController): void {
    $authController->logout();
}, [$requireAuth, $validateCsrf]);

/*
|--------------------------------------------------------------------------
| Dashboard
|--------------------------------------------------------------------------
*/

// Mostrar el panel principal.
$router->get('/', function () use ($dashboardController): void {
    $dashboardController->index();
}, [$requireAuth]);

/*
|--------------------------------------------------------------------------
| Gestión de documentos
|--------------------------------------------------------------------------
*/

// Listar documentos.
$router->get('/documents', function () use ($documentController): void {
    $documentController->index();
}, [$requireAuth]);

// Subir un documento.
$router->post('/documents/upload', function (): void {
    // Pendiente: DocumentController::upload()
}, [$requireAuth, $validateCsrf]);

// Consultar el detalle de un documento.
$router->get('/documents/view', function (): void {
    // Pendiente: DocumentController::view()
}, [$requireAuth]);

// Eliminar un documento.
$router->post('/documents/delete', function (): void {
    // Pendiente: DocumentController::delete()
}, [$requireAuth, $validateCsrf]);

/*
|--------------------------------------------------------------------------
| Gestión de usuarios
|--------------------------------------------------------------------------
*/

// Listar usuarios: exclusivamente administradores.
$router->get('/users', function (): void {
    // Pendiente: UserController::index()
}, [$requireAuth, $requireAdmin]);

/*
|--------------------------------------------------------------------------
| Administración
|--------------------------------------------------------------------------
*/

// Mostrar configuración administrativa.
$router->get('/administration', function (): void {
    // Pendiente: AdministrationController::index()
}, [$requireAuth, $requireAdmin]);

return $router;
