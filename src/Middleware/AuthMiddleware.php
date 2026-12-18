<?php

declare(strict_types=1);

namespace App\Middleware;

/**
 * Middleware de autenticación.
 *
 * Responsabilidades:
 * - Verificar si existe una sesión autenticada.
 * - Impedir el acceso a rutas privadas sin autenticación.
 * - Redirigir al usuario al formulario de inicio de sesión.
 *
 * La autenticación y gestión de tokens siguen siendo
 * responsabilidad de AuthService.
 */
final class AuthMiddleware
{
    /**
     * Verifica si el usuario tiene una sesión autenticada.
     *
     * Si no está autenticado, lo redirige al inicio de sesión.
     */
    public function handle(): bool
    {
        // AuthService conserva la responsabilidad de validar
        // la sesión y gestionar la autenticación.
        if (\AuthService::isAuthenticated()) {
            return true;
        }

        // Obtener la ruta base de la aplicación.
        $basePath = rtrim(
            (string) \config('app.base_path', ''),
            '/'
        );

        // Construir la dirección del inicio de sesión.
        $loginUrl = $basePath . '/login';

        // Redirigir al formulario de inicio de sesión.
        header('Location: ' . $loginUrl);

        return false;
    }
}
