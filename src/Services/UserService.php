<?php

/**
 * Servicio responsable de gestionar las operaciones de usuarios
 * mediante la API de FastAPI.
 *
 * Las operaciones de creación y cambio de estado se delegan
 * en AuthService para reutilizar sus validaciones y autorización.
 */

final class UserService
{
    /**
     * Consulta el listado de usuarios con paginación.
     *
     * FastAPI restringe esta operación al rol administrador.
     */
    public static function getUsers(array $filters = []): array
    {
        $limit = $filters['limit'] ?? 20;
        $offset = $filters['offset'] ?? 0;

        if (
            filter_var($limit, FILTER_VALIDATE_INT) === false ||
            $limit < 1 ||
            $limit > 100
        ) {
            return self::errorResult(
                422,
                'El límite debe estar entre 1 y 100.'
            );
        }

        if (
            filter_var($offset, FILTER_VALIDATE_INT) === false ||
            $offset < 0
        ) {
            return self::errorResult(
                422,
                'El desplazamiento no puede ser negativo.'
            );
        }

        $query = [
            'limit' => $limit,
            'offset' => $offset,
        ];

        return AuthService::requestAuthenticated(
            'GET',
            '/auth/users?' . http_build_query($query)
        );
    }

    /**
     * Crea un usuario delegando las validaciones
     * y autorización en AuthService.
     */
    public static function createUser(
        string $username,
        string $password,
        string $role = 'uploader'
    ): array {
        return AuthService::createUser(
            $username,
            $password,
            $role
        );
    }

    /**
     * Activa o desactiva una cuenta delegando
     * las validaciones y autorización en AuthService.
     */
    public static function updateUserStatus(
        int $userId,
        bool $isActive
    ): array {
        return AuthService::setUserActive(
            $userId,
            $isActive
        );
    }

    /**
     * Genera respuestas de error locales.
     */
    private static function errorResult(
        int $status,
        string $message
    ): array {
        return [
            'success' => false,
            'status' => $status,
            'message' => $message,
        ];
    }
}
