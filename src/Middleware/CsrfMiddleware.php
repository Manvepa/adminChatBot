<?php

declare(strict_types=1);

namespace App\Middleware;

/**
 * Middleware de protección CSRF.
 *
 * Responsabilidades:
 * - Validar el token CSRF en solicitudes POST.
 * - Impedir solicitudes con tokens inválidos.
 * - Utilizar el token almacenado en la sesión PHP.
 *
 * La generación y almacenamiento del token se centralizarán
 * en este middleware.
 */
final class CsrfMiddleware
{
    /**
     * Genera el token CSRF si todavía no existe.
     *
     * Devuelve el token asociado a la sesión actual.
     */
    public function getToken(): string
    {
        if (session_status() !== PHP_SESSION_ACTIVE) {
            throw new \RuntimeException(
                'La sesión debe estar iniciada antes de generar el token CSRF.'
            );
        }

        if (
            !isset($_SESSION['csrf_token'])
            || !is_string($_SESSION['csrf_token'])
        ) {
            $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
        }

        return $_SESSION['csrf_token'];
    }

    /**
     * Valida el token CSRF de una solicitud POST.
     *
     * Las solicitudes que no sean POST continúan sin validación CSRF.
     */
    public function handle(): bool
    {
        if (($_SERVER['REQUEST_METHOD'] ?? 'GET') !== 'POST') {
            return true;
        }

        if (session_status() !== PHP_SESSION_ACTIVE) {
            http_response_code(403);

            echo 'No fue posible validar la solicitud.';

            return false;
        }

        $sessionToken = $_SESSION['csrf_token'] ?? null;
        $submittedToken = $_POST['csrf_token'] ?? null;

        if (
            !is_string($sessionToken)
            || !is_string($submittedToken)
            || $sessionToken === ''
            || !hash_equals($sessionToken, $submittedToken)
        ) {
            http_response_code(403);

            echo 'La solicitud no pudo ser validada. Recarga la página e inténtalo nuevamente.';

            return false;
        }

        return true;
    }
}
