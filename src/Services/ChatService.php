<?php

/**
 * Servicio responsable de consultar las conversaciones
 * y sus mensajes mediante la API de FastAPI.
 *
 * La autenticación y renovación de tokens se delegan en AuthService.
 *
 * Este servicio es exclusivamente de lectura.
 */

final class ChatService
{
    /**
     * Consulta el listado de conversaciones.
     *
     * Permite aplicar paginación.
     */
    public static function getConversations(array $filters = []): array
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

        $endpoint = '/conversations?' . http_build_query($query);

        return AuthService::requestAuthenticated(
            'GET',
            $endpoint
        );
    }

    /**
     * Consulta los mensajes de una conversación específica.
     *
     * Permite aplicar paginación.
     */
    public static function getMessages(
        string $sessionId,
        array $filters = []
    ): array {
        $sessionId = trim($sessionId);

        if ($sessionId === '') {
            return self::errorResult(
                422,
                'El identificador de la conversación es obligatorio.'
            );
        }

        $limit = $filters['limit'] ?? 100;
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

        $endpoint = '/conversations/'
            . rawurlencode($sessionId)
            . '/messages?'
            . http_build_query($query);

        return AuthService::requestAuthenticated(
            'GET',
            $endpoint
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
