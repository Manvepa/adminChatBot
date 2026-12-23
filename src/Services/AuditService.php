<?php

/**
 * Servicio responsable de consultar los eventos de auditoría
 * mediante la API de FastAPI.
 *
 * La autenticación y renovación de tokens se delegan en AuthService.
 *
 * Este servicio es exclusivamente de lectura.
 */

final class AuditService
{
    /**
     * Consulta los eventos de auditoría aplicando filtros
     * y paginación.
     *
     * FastAPI restringe esta operación al rol administrador.
     */
    public static function getEvents(array $filters = []): array
    {
        // Obtener los parámetros de paginación.
        $limit = $filters['limit'] ?? 50;
        $offset = $filters['offset'] ?? 0;

        // Validar el límite de resultados.
        if (
            filter_var($limit, FILTER_VALIDATE_INT) === false ||
            $limit < 1 ||
            $limit > 200
        ) {
            return self::errorResult(
                422,
                'El límite debe estar entre 1 y 200.'
            );
        }

        // Validar el desplazamiento.
        if (
            filter_var($offset, FILTER_VALIDATE_INT) === false ||
            $offset < 0
        ) {
            return self::errorResult(
                422,
                'El desplazamiento no puede ser negativo.'
            );
        }

        // Construir los parámetros de consulta.
        $query = [
            'limit' => (int) $limit,
            'offset' => (int) $offset,
        ];

        // Filtros opcionales permitidos por FastAPI.
        $optionalFilters = [
            'actor_user_id',
            'actor_username',
            'event_type',
            'module',
            'result',
            'date_from',
            'date_to',
        ];

        foreach ($optionalFilters as $filter) {
            if (
                !array_key_exists($filter, $filters) ||
                $filters[$filter] === null ||
                $filters[$filter] === ''
            ) {
                continue;
            }

            $query[$filter] = is_string($filters[$filter])
                ? trim($filters[$filter])
                : $filters[$filter];
        }

        // Validar el identificador del usuario.
        if (isset($query['actor_user_id'])) {
            if (
                filter_var(
                    $query['actor_user_id'],
                    FILTER_VALIDATE_INT
                ) === false ||
                (int) $query['actor_user_id'] < 1
            ) {
                return self::errorResult(
                    422,
                    'El identificador del usuario no es válido.'
                );
            }

            $query['actor_user_id'] = (int) $query['actor_user_id'];
        }

        // Validar el nombre del usuario.
        if (isset($query['actor_username'])) {
            if (
                !is_string($query['actor_username']) ||
                strlen($query['actor_username']) < 3 ||
                strlen($query['actor_username']) > 64
            ) {
                return self::errorResult(
                    422,
                    'El nombre de usuario debe tener entre 3 y 64 caracteres.'
                );
            }
        }

        // Consultar los eventos en FastAPI.
        return AuthService::requestAuthenticated(
            'GET',
            '/audit/events?' . http_build_query($query)
        );
    }

    /**
     * Genera respuestas de error locales manteniendo
     * la estructura utilizada por ApiClient.
     */
    private static function errorResult(
        int $status,
        string $message
    ): array {
        return [
            'status' => $status,
            'success' => false,
            'data' => [
                'detail' => $message,
            ],
        ];
    }
}
