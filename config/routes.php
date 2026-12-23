<?php

declare(strict_types=1);

use App\Core\Router;
use App\Controllers\AuthController;
use App\Controllers\DashboardController;
use App\Middleware\AuthMiddleware;
use App\Middleware\RoleMiddleware;
use App\Middleware\CsrfMiddleware;
use App\Controllers\DocumentController;
use App\Controllers\UserController;
use App\Controllers\ChatController;
use App\Controllers\HealthController;
use App\Controllers\AuditController;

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
$userController = new UserController();
$chatController = new ChatController();
$healthController = new HealthController();
$auditController = new AuditController();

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
$router->post('/documents/upload', function () use ($documentController): void {
    $documentController->upload();
}, [$requireAuth, $validateCsrf]);

// Consultar el detalle de un documento.
$router->get('/documents/view', function (): void {
    // Pendiente: DocumentController::view()
}, [$requireAuth]);


// Eliminar un documento: exclusivamente administradores.
$router->post('/documents/delete', function () use ($documentController): void {
    $documentController->delete();
}, [$requireAuth, $requireAdmin, $validateCsrf]);


/*
|--------------------------------------------------------------------------
| Gestión de usuarios
|--------------------------------------------------------------------------
*/

// Listar usuarios: exclusivamente administradores.
$router->get('/users', function () use ($userController): void {
    $userController->index();
}, [$requireAuth, $requireAdmin]);

// Crear usuarios: exclusivamente administradores.
$router->post('/users/create', function () use ($userController): void {
    $userController->store();
}, [$requireAuth, $requireAdmin, $validateCsrf]);

// Activar o desactivar usuarios: exclusivamente administradores.
$router->post('/users/toggle-active', function () use ($userController): void {
    $userController->toggleActive();
}, [$requireAuth, $requireAdmin, $validateCsrf]);

/*
|--------------------------------------------------------------------------
| Consulta de conversaciones (Chat)
|--------------------------------------------------------------------------
*/

// Listar conversaciones: administradores y usuarios uploader.
$router->get('/chat', function () use ($chatController): void {
    $chatController->index();
}, [$requireAuth]);

// Consultar mensajes de una conversación específica.
$router->get('/chat/messages', function () use ($chatController): void {
    $chatController->messages();
}, [$requireAuth]);

/*
|--------------------------------------------------------------------------
| Estado del sistema
|--------------------------------------------------------------------------
*/

// Consultar el estado de los componentes del sistema:
// administradores y usuarios uploader.
$router->get('/health', function () use ($healthController): void {
    $healthController->index();
}, [$requireAuth]);

/*
|--------------------------------------------------------------------------
| Auditoría del sistema
|--------------------------------------------------------------------------
*/

// Consultar eventos de auditoría: exclusivamente administradores.
$router->get('/audit', function () use ($auditController): void {
    $auditController->index();
}, [$requireAuth, $requireAdmin]);

return $router;
