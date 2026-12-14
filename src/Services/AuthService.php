<?php

declare(strict_types=1);

/**
 * Servicio central de autenticación y autorización.
 *
 * Responsabilidades:
 * - Iniciar y cerrar sesiones.
 * - Autenticar usuarios mediante FastAPI.
 * - Consultar identidad y roles.
 * - Renovar access_token y refresh_token.
 * - Crear usuarios administrativos.
 * - Activar y desactivar cuentas.
 *
 * Los tokens se almacenan exclusivamente en la sesión
 * del servidor PHP.
 */

require_once __DIR__ . '/ApiClient.php';

final class AuthService
{
    /**
     * Tiempo de anticipación para renovar el access token.
     */
    private const TOKEN_RENEWAL_MARGIN = 30;

    /**
     * Roles permitidos en el panel.
     */
    private const ALLOWED_ROLES = ['admin', 'uploader'];

    /**
     * Inicializa una sesión PHP con parámetros de seguridad.
     *
     * PHP mantiene bloqueada la sesión durante su utilización.
     * Esto permite coordinar las renovaciones simultáneas
     * realizadas desde una misma sesión.
     */
    private static function startSession(): void
    {
        if (session_status() === PHP_SESSION_ACTIVE) {
            return;
        }

        if (session_status() !== PHP_SESSION_NONE || headers_sent()) {
            throw new RuntimeException(
                'No fue posible iniciar la sesión.'
            );
        }

        // Impide utilizar identificadores de sesión proporcionados por URL.
        ini_set('session.use_only_cookies', '1');
        ini_set('session.use_strict_mode', '1');
        ini_set('session.use_trans_sid', '0');

        $isHttps = isset($_SERVER['HTTPS'])
            && $_SERVER['HTTPS'] !== ''
            && strtolower((string) $_SERVER['HTTPS']) !== 'off';

        session_set_cookie_params([
            'lifetime' => 0,
            'path' => '/',
            'secure' => $isHttps,
            'httponly' => true,
            'samesite' => 'Lax',
        ]);

        if (!session_start()) {
            throw new RuntimeException(
                'No fue posible iniciar la sesión.'
            );
        }
    }

    /**
     * Comprueba si existen tokens en la sesión actual.
     */
    public static function isAuthenticated(): bool
    {
        self::startSession();

        return isset(
            $_SESSION['auth']['access_token'],
            $_SESSION['auth']['refresh_token'],
            $_SESSION['auth']['expires_at']
        );
    }

    /**
     * Inicia sesión mediante FastAPI.
     *
     * @return array Resultado de autenticación.
     */
    public static function login(
        string $username,
        string $password
    ): array {

        self::startSession();

        if (trim($username) === '' || $password === '') {
            return self::failure(
                'Ingresa tu usuario y contraseña.'
            );
        }

        try {
            $response = ApiClient::post('/auth/login', [
                'username' => $username,
                'password' => $password,
            ]);

            if (!$response['success']) {
                return self::errorResult($response);
            }

            $tokens = $response['data'];

            if (!self::validTokenResponse($tokens)) {
                return self::failure(
                    'El backend devolvió una respuesta de autenticación inválida.'
                );
            }

            // Evita la fijación del identificador de sesión.
            if (!session_regenerate_id(true)) {
                self::revokeRefreshToken(
                    $tokens['refresh_token']
                );

                return self::failure(
                    'No fue posible establecer la sesión.'
                );
            }

            // Almacena ambos tokens exclusivamente en el servidor.
            $_SESSION['auth'] = [
                'access_token' => $tokens['access_token'],
                'refresh_token' => $tokens['refresh_token'],
                'expires_at' => time() + (int) $tokens['expires_in'],
                'user' => null,
            ];

            // Verifica la identidad y el rol mediante FastAPI.
            $userResponse = self::me();

            if (!$userResponse['success']) {
                self::revokeRefreshToken(
                    $_SESSION['auth']['refresh_token'] ?? null
                );

                self::destroyLocalSession();

                return self::failure(
                    'No fue posible verificar la identidad del usuario.'
                );
            }

            return [
                'success' => true,
                'message' => 'Autenticación exitosa.',
                'user' => $userResponse['user'],
            ];

        } catch (Throwable $exception) {
            return self::failure(
                'No fue posible comunicarse con el servicio de autenticación.'
            );
        }
    }

    /**
     * Consulta la identidad del usuario autenticado.
     *
     * El rol siempre se obtiene desde /auth/me.
     * Nunca se interpreta el contenido del token.
     */
    public static function me(): array
    {
        self::startSession();

        if (!self::hasSessionTokens()) {
            return self::failure(
                'No existe una sesión autenticada.'
            );
        }

        $response = self::authenticatedRequest(
            'GET',
            '/auth/me'
        );

        if (!$response['success']) {
            return $response;
        }

        $user = $response['data'];

        if (
            !is_array($user)
            || !isset(
            $user['id'],
            $user['username'],
            $user['role']
        )
            || !in_array(
                $user['role'],
                self::ALLOWED_ROLES,
                true
            )
        ) {
            self::destroyLocalSession();

            return self::failure(
                'La información del usuario no es válida.'
            );
        }

        $_SESSION['auth']['user'] = [
            'id' => $user['id'],
            'username' => $user['username'],
            'role' => $user['role'],
        ];

        return [
            'success' => true,
            'user' => $_SESSION['auth']['user'],
        ];
    }

    /**
     * Renueva simultáneamente ambos tokens.
     *
     * La sesión permanece bloqueada durante la operación.
     * Con el controlador de sesiones estándar de PHP,
     * esto evita renovaciones duplicadas para una misma sesión.
     */
    public static function refresh(): array
    {
        self::startSession();

        if (empty($_SESSION['auth']['refresh_token'])) {
            self::destroyLocalSession();

            return self::failure(
                'No existe una sesión renovable.'
            );
        }

        $refreshToken = $_SESSION['auth']['refresh_token'];

        try {
            $response = ApiClient::post('/auth/refresh', [
                'refresh_token' => $refreshToken,
            ]);

            if (!$response['success']) {
                self::destroyLocalSession();

                return self::errorResult($response);
            }

            $tokens = $response['data'];

            if (!self::validTokenResponse($tokens)) {
                self::destroyLocalSession();

                return self::failure(
                    'La respuesta de renovación no es válida.'
                );
            }

            // Sustituye ambos tokens en una sola actualización.
            $_SESSION['auth']['access_token'] =
                $tokens['access_token'];

            $_SESSION['auth']['refresh_token'] =
                $tokens['refresh_token'];

            $_SESSION['auth']['expires_at'] =
                time() + (int) $tokens['expires_in'];

            return [
                'success' => true,
                'message' => 'Sesión renovada correctamente.',
            ];

        } catch (Throwable $exception) {
            self::destroyLocalSession();

            return self::failure(
                'No fue posible renovar la sesión.'
            );
        }
    }

    /**
     * Cierra la sesión y solicita la revocación al backend.
     *
     * Utiliza el refresh token para permitir el cierre
     * incluso cuando el access token ha expirado.
     */
    public static function logout(): array
    {
        self::startSession();

        $revoked = false;

        try {
            if (!empty($_SESSION['auth']['refresh_token'])) {
                $response = ApiClient::post('/auth/logout', [
                    'refresh_token' =>
                        $_SESSION['auth']['refresh_token'],
                ]);

                // FastAPI responde HTTP 204.
                $revoked = ($response['status'] ?? 0) === 204;
            }

        } catch (Throwable $exception) {
            // La sesión local se destruirá igualmente.
        } finally {
            self::destroyLocalSession();
        }

        return [
            'success' => true,
            'revoked' => $revoked,
            'message' => $revoked
                ? 'Sesión cerrada correctamente.'
                : 'Sesión local cerrada. No se confirmó la revocación remota.',
        ];
    }

    /**
     * Crea un usuario mediante FastAPI.
     *
     * Exclusivo para administradores.
     */
    public static function createUser(
        string $username,
        string $password,
        string $role = 'uploader'
    ): array {

        self::startSession();

        if (!self::hasSessionTokens()) {
            return self::failure(
                'Debes iniciar sesión.'
            );
        }

        // Comprueba el rol actual consultando FastAPI.
        if (!self::requireAdmin()) {
            return self::failure(
                'No tienes permisos para crear usuarios.',
                403
            );
        }

        $usernameLength = function_exists('mb_strlen')
            ? mb_strlen($username, 'UTF-8')
            : strlen($username);

        $passwordLength = function_exists('mb_strlen')
            ? mb_strlen($password, 'UTF-8')
            : strlen($password);

        if (
            $usernameLength < 3
            || $usernameLength > 64
        ) {
            return self::failure(
                'El usuario debe tener entre 3 y 64 caracteres.'
            );
        }

        if (
            $passwordLength < 12
            || $passwordLength > 128
        ) {
            return self::failure(
                'La contraseña debe tener entre 12 y 128 caracteres.'
            );
        }

        if (!in_array($role, self::ALLOWED_ROLES, true)) {
            return self::failure(
                'El rol seleccionado no es válido.'
            );
        }

        return self::authenticatedRequest(
            'POST',
            '/auth/users',
            [
                'username' => $username,
                'password' => $password,
                'role' => $role,
            ]
        );
    }

    /**
     * Activa o desactiva una cuenta mediante FastAPI.
     *
     * Exclusivo para administradores.
     */
    public static function setUserActive(
        int $userId,
        bool $active
    ): array {

        self::startSession();

        if (!self::hasSessionTokens()) {
            return self::failure(
                'Debes iniciar sesión.'
            );
        }

        if (!self::requireAdmin()) {
            return self::failure(
                'No tienes permisos para modificar usuarios.',
                403
            );
        }

        if ($userId <= 0) {
            return self::failure(
                'Identificador de usuario inválido.'
            );
        }

        return self::authenticatedRequest(
            'PATCH',
            '/auth/users/' . $userId . '/active',
            [
                'is_active' => $active,
            ]
        );
    }

    /**
     * Comprueba que el usuario actual sea administrador.
     *
     * Consulta el backend para no depender exclusivamente
     * del rol almacenado previamente en la sesión.
     */
    private static function requireAdmin(): bool
    {
        $response = self::me();

        return $response['success']
            && ($response['user']['role'] ?? null) === 'admin';
    }

    /**
     * Ejecuta una operación autenticada.
     *
     * Renueva anticipadamente el access token y reintenta
     * una sola vez cuando FastAPI devuelve HTTP 401.
     */
    private static function authenticatedRequest(
        string $method,
        string $endpoint,
        ?array $data = null
    ): array {

        if (!self::hasSessionTokens()) {
            return self::failure(
                'No existe una sesión autenticada.',
                401
            );
        }

        $expiresAt = (int) $_SESSION['auth']['expires_at'];

        // Renovación anticipada.
        if ($expiresAt <= time() + self::TOKEN_RENEWAL_MARGIN) {
            $renewal = self::refresh();

            if (!$renewal['success']) {
                return $renewal;
            }
        }

        $response = self::sendRequest(
            $method,
            $endpoint,
            $data
        );

        // Si la solicitud fue exitosa, devolver los datos recibidos.
        if ($response['success']) {
            return [
                'success' => true,
                'status' => $response['status'],
                'data' => $response['data'],
            ];
        }

        // Si el backend respondió con un error diferente de 401,
// devolver el mensaje correspondiente.
        if ($response['status'] !== 401) {
            return self::errorResult($response);
        }

        // El backend rechazó el access token.
        $renewal = self::refresh();

        if (!$renewal['success']) {
            return $renewal;
        }

        // Único reintento permitido.
        $response = self::sendRequest(
            $method,
            $endpoint,
            $data
        );

        if ($response['status'] === 401) {
            self::destroyLocalSession();
        }

        return self::errorResult($response);
    }

    /**
     * Envía una petición utilizando el access token vigente.
     */
    private static function sendRequest(
        string $method,
        string $endpoint,
        ?array $data = null
    ): array {

        $token = $_SESSION['auth']['access_token'];

        return ApiClient::request(
            $method,
            $endpoint,
            $data,
            $token
        );
    }

    /**
     * Comprueba la existencia de los datos necesarios
     * para mantener una sesión autenticada.
     */
    private static function hasSessionTokens(): bool
    {
        return isset(
            $_SESSION['auth']['access_token'],
            $_SESSION['auth']['refresh_token'],
            $_SESSION['auth']['expires_at']
        );
    }

    /**
     * Valida la estructura de una respuesta de tokens.
     */
    private static function validTokenResponse(
        mixed $tokens
    ): bool {

        return is_array($tokens)
            && isset(
            $tokens['access_token'],
            $tokens['refresh_token'],
            $tokens['expires_in']
        )
            && is_string($tokens['access_token'])
            && $tokens['access_token'] !== ''
            && is_string($tokens['refresh_token'])
            && $tokens['refresh_token'] !== ''
            && is_numeric($tokens['expires_in'])
            && (int) $tokens['expires_in'] > 0;
    }

    /**
     * Intenta revocar un refresh token.
     *
     * Se utiliza cuando la autenticación se completa,
     * pero no se consigue establecer la sesión local.
     */
    private static function revokeRefreshToken(
        ?string $refreshToken
    ): void {

        if ($refreshToken === null || $refreshToken === '') {
            return;
        }

        try {
            ApiClient::post('/auth/logout', [
                'refresh_token' => $refreshToken,
            ]);
        } catch (Throwable $exception) {
            // No exponer credenciales ni detalles internos.
        }
    }

    /**
     * Destruye la sesión local y expira su cookie.
     */
    private static function destroyLocalSession(): void
    {
        if (session_status() !== PHP_SESSION_ACTIVE) {
            return;
        }

        $_SESSION = [];

        $cookie = session_get_cookie_params();

        if (ini_get('session.use_cookies')) {
            setcookie(session_name(), '', [
                'expires' => time() - 42000,
                'path' => $cookie['path'],
                'domain' => $cookie['domain'],
                'secure' => $cookie['secure'],
                'httponly' => $cookie['httponly'],
                'samesite' => $cookie['samesite'] ?? 'Lax',
            ]);
        }

        session_destroy();
    }

    /**
     * Construye una respuesta de error segura.
     */
    private static function errorResult(
        array $response
    ): array {

        $status = (int) ($response['status'] ?? 0);

        $messages = [
            400 => 'La solicitud contiene datos inválidos.',
            401 => 'La sesión no es válida o ha expirado.',
            403 => 'No tienes permisos para realizar esta operación.',
            404 => 'El recurso solicitado no existe.',
            409 => 'No se pudo completar la operación por un conflicto.',
            422 => 'Los datos enviados no cumplen las validaciones.',
            429 => 'Demasiados intentos. Inténtalo más tarde.',
        ];

        return [
            'success' => false,
            'status' => $status,
            'message' => $messages[$status]
                ?? 'No fue posible completar la operación.',
        ];
    }

    /**
     * Construye una respuesta de error local.
     */
    private static function failure(
        string $message,
        int $status = 0
    ): array {

        return [
            'success' => false,
            'status' => $status,
            'message' => $message,
        ];
    }
}
