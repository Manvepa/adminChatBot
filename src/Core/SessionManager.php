<?php

declare(strict_types=1);

namespace App\Core;

final class SessionManager
{
    /**
     * Inicia una sesión PHP con configuración de seguridad.
     *
     * Evita iniciar nuevamente una sesión que ya esté activa.
     */
    public static function start(): void
    {
        if (session_status() === PHP_SESSION_ACTIVE) {
            return;
        }

        if (headers_sent()) {
            throw new \RuntimeException(
                'No es posible iniciar la sesión porque las cabeceras ya fueron enviadas.'
            );
        }

        // Determina si la conexión actual utiliza HTTPS.
        $isSecure = (
            isset($_SERVER['HTTPS'])
            && $_SERVER['HTTPS'] !== ''
            && $_SERVER['HTTPS'] !== 'off'
        );

        // Configura las opciones de seguridad de las sesiones.
        ini_set('session.use_strict_mode', '1');
        ini_set('session.use_only_cookies', '1');
        ini_set('session.use_trans_sid', '0');
        ini_set('session.cookie_httponly', '1');

        // Configura las propiedades de la cookie de sesión.
        session_set_cookie_params([
            'lifetime' => 0,
            'path' => '/',
            'domain' => '',
            'secure' => $isSecure,
            'httponly' => true,
            'samesite' => 'Lax',
        ]);

        // Inicia la sesión con la configuración establecida.
        if (!session_start()) {
            throw new \RuntimeException(
                'No fue posible iniciar la sesión.'
            );
        }
    }

    /**
     * Regenera el identificador de sesión.
     *
     * Se utiliza después de una autenticación exitosa
     * para reducir el riesgo de fijación de sesión.
     */
    public static function regenerate(): void
    {
        self::start();

        if (!session_regenerate_id(true)) {
            throw new \RuntimeException(
                'No fue posible regenerar el identificador de sesión.'
            );
        }
    }

    /**
     * Destruye completamente la sesión actual.
     *
     * Elimina los datos almacenados y la cookie del navegador.
     */
    public static function destroy(): void
    {
        if (session_status() !== PHP_SESSION_ACTIVE) {
            return;
        }

        // Elimina todos los datos asociados a la sesión.
        $_SESSION = [];

        // Obtiene la configuración actual de la cookie.
        $cookieParameters = session_get_cookie_params();

        // Expira la cookie de sesión en el navegador.
        if (ini_get('session.use_cookies')) {
            setcookie(session_name(), '', [
                'expires' => time() - 42000,
                'path' => $cookieParameters['path'],
                'domain' => $cookieParameters['domain'],
                'secure' => $cookieParameters['secure'],
                'httponly' => $cookieParameters['httponly'],
                'samesite' => $cookieParameters['samesite'] ?? 'Lax',
            ]);
        }

        // Destruye los datos de la sesión en el servidor.
        session_destroy();
    }
}
