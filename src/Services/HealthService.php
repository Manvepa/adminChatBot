<?php

/**
 * Servicio responsable de consultar el estado
 * y los componentes del sistema mediante FastAPI.
 *
 * La autenticación y renovación de tokens
 * se delegan en AuthService.
 *
 * Este servicio es exclusivamente de lectura.
 */

final class HealthService
{
    /**
     * Consulta el estado general del sistema.
     *
     * Verifica FastAPI, PostgreSQL, Ollama,
     * el modelo de embeddings y el chatbot.
     */
    public static function getHealth(): array
    {
        return AuthService::requestAuthenticated(
            'GET',
            '/health'
        );
    }

    /**
     * Consulta la información del modelo de embeddings.
     *
     * Devuelve el nombre del modelo y su dimensión vectorial.
     */
    public static function getEmbeddingHealth(): array
    {
        return AuthService::requestAuthenticated(
            'GET',
            '/health/embedding'
        );
    }
}