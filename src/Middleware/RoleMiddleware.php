<?php

declare(strict_types=1);

namespace App\Middleware;

/**
 * Middleware de autorización por roles.
 *
 * Responsabilidades:
 * - Consultar el usuario autenticado.
 * - Verificar si tiene el rol requerido.
 * - Redirigir al Dashboard cuando no tenga permisos.
 *
 * La identidad y los roles son administrados por AuthService.
 */
final class RoleMiddleware
{
    /**
     * Verifica si el usuario tiene uno de los roles permitidos.
     *
     * @param array $allowedRoles Roles autorizados para la ruta.
     */
    public function handle(array $allowedRoles): bool
    {
        // Consulta la identidad y el rol actual mediante FastAPI.
        $response = \AuthService::me();

        // Si no se pudo verificar la identidad, redirige al login.
        if (!$response['success']) {
            $basePath = rtrim(
                (string) \config('app.base_path', ''),
                '/'
            );

            header('Location: ' . $basePath . '/login', true, 302);

            return false;
        }

        // Obtiene el rol validado del usuario.
        $userRole = $response['user']['role'] ?? null;

        // Comprueba que el rol esté autorizado para la ruta.
        if (!in_array($userRole, $allowedRoles, true)) {

            // Obtener la ruta base de la aplicación.
            $basePath = rtrim(
                (string) \config('app.base_path', ''),
                '/'
            );

            // Redirigir al Dashboard.
            header('Location: ' . $basePath . '/', true, 302);

            return false;
        }

        return true;
    }
}
