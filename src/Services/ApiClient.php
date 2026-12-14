<?php

declare(strict_types=1);

/**
 * Cliente centralizado para la comunicación con FastAPI.
 *
 * Todos los servicios del panel administrativo utilizarán
 * esta clase para realizar solicitudes HTTP al backend.
 */
final class ApiClient
{
    /**
     * URL central del backend FastAPI.
     *
     * En producción solamente será necesario modificar
     * esta dirección.
     */
    private const BASE_URL = 'http://127.0.0.1:8000';

    /**
     * Tiempo máximo de conexión en segundos.
     */
    private const CONNECT_TIMEOUT = 5;

    /**
     * Tiempo máximo de espera de respuesta en segundos.
     */
    private const REQUEST_TIMEOUT = 30;

    /**
     * Métodos HTTP permitidos por este cliente.
     */
    private const ALLOWED_METHODS = [
        'GET',
        'POST',
        'PATCH',
        'PUT',
        'DELETE',
    ];

    /**
     * Ejecuta una solicitud HTTP al backend.
     *
     * @param string $method Método HTTP.
     * @param string $endpoint Ruta del endpoint.
     * @param array|null $data Información que se enviará.
     * @param string|null $accessToken Token de autenticación.
     * @param bool $multipart Indica si se envía multipart/form-data.
     *
     * @return array Respuesta procesada del backend.
     */
    public static function request(
        string $method,
        string $endpoint,
        ?array $data = null,
        ?string $accessToken = null,
        bool $multipart = false
    ): array {

        // Normalizar y validar el método HTTP.
        $method = strtoupper(trim($method));

        if (!in_array($method, self::ALLOWED_METHODS, true)) {
            throw new InvalidArgumentException(
                'El método HTTP solicitado no está permitido.'
            );
        }

        // Validar que la ruta no esté vacía.
        $endpoint = trim($endpoint);

        if ($endpoint === '') {
            throw new InvalidArgumentException(
                'El endpoint no puede estar vacío.'
            );
        }

        // Evitar rutas absolutas o encabezados manipulados.
        if (
            preg_match('/[\r\n]/', $endpoint) ||
            str_starts_with($endpoint, '//') ||
            preg_match('/^[a-z][a-z0-9+.-]*:\/\//i', $endpoint)
        ) {
            throw new InvalidArgumentException(
                'El endpoint proporcionado no es válido.'
            );
        }

        // Validar el token antes de incluirlo en un encabezado HTTP.
        if (
            $accessToken !== null &&
            (
                $accessToken === '' ||
                preg_match('/[\r\n]/', $accessToken)
            )
        ) {
            throw new InvalidArgumentException(
                'El token de autenticación no es válido.'
            );
        }

        // Construir la URL utilizando la dirección centralizada.
        $url = rtrim(self::BASE_URL, '/') . '/' . ltrim($endpoint, '/');

        // Definir encabezados iniciales.
        $headers = [
            'Accept: application/json',
        ];

        // Agregar autenticación cuando exista un token.
        if ($accessToken !== null) {
            $headers[] = 'Authorization: Bearer ' . $accessToken;
        }

        // Inicializar cURL.
        $curl = curl_init($url);

        if ($curl === false) {
            throw new RuntimeException(
                'No fue posible inicializar la conexión con el backend.'
            );
        }

        // Configurar opciones generales de la solicitud.
        $options = [
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_CUSTOMREQUEST => $method,
            CURLOPT_HTTPHEADER => $headers,
            CURLOPT_CONNECTTIMEOUT => self::CONNECT_TIMEOUT,
            CURLOPT_TIMEOUT => self::REQUEST_TIMEOUT,
            CURLOPT_FOLLOWLOCATION => false,
            CURLOPT_SSL_VERIFYPEER => true,
            CURLOPT_SSL_VERIFYHOST => 2,
        ];

        try {

            // Preparar los datos que se enviarán al backend.
            if ($data !== null) {

                if ($multipart) {

                    // cURL genera automáticamente el boundary multipart.
                    $options[CURLOPT_POSTFIELDS] = $data;

                } else {

                    // Convertir los datos a JSON.
                    $json = json_encode(
                        $data,
                        JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR
                    );

                    $headers[] = 'Content-Type: application/json';

                    $options[CURLOPT_HTTPHEADER] = $headers;
                    $options[CURLOPT_POSTFIELDS] = $json;
                }
            }

            // Aplicar las opciones de cURL.
            if (!curl_setopt_array($curl, $options)) {
                throw new RuntimeException(
                    'No fue posible configurar la solicitud HTTP.'
                );
            }

            // Ejecutar la solicitud.
            $response = curl_exec($curl);

            // Capturar información de la respuesta.
            $statusCode = (int) curl_getinfo(
                $curl,
                CURLINFO_HTTP_CODE
            );

            // Detectar errores de comunicación.
            if ($response === false) {

                $errorCode = curl_errno($curl);
                $errorMessage = curl_error($curl);

                throw new RuntimeException(
                    'Error de comunicación con FastAPI. ' .
                    'Código cURL: ' . $errorCode .
                    '. Detalle: ' . $errorMessage
                );
            }

            // Procesar la respuesta del backend.
            $decodedResponse = self::decodeResponse($response);

            // Devolver una estructura uniforme.
            return [
                'status' => $statusCode,
                'success' => $statusCode >= 200 && $statusCode < 300,
                'data' => $decodedResponse,
            ];

        } finally {

            // Liberar los recursos de cURL incluso si ocurre un error.
            curl_close($curl);
        }
    }

    /**
     * Decodifica la respuesta JSON de FastAPI.
     *
     * Las respuestas vacías, como HTTP 204, se representan
     * mediante null.
     *
     * Si el backend devuelve JSON inválido, se genera una
     * excepción para evitar interpretar incorrectamente la respuesta.
     *
     * @param string $response Respuesta HTTP original.
     *
     * @return mixed Información decodificada.
     */
    private static function decodeResponse(string $response): mixed
    {
        // Las respuestas sin contenido son válidas.
        if (trim($response) === '') {
            return null;
        }

        // Decodificar JSON y detectar errores.
        try {

            return json_decode(
                $response,
                true,
                512,
                JSON_THROW_ON_ERROR
            );

        } catch (JsonException $exception) {

            throw new RuntimeException(
                'El backend devolvió una respuesta JSON inválida.',
                0,
                $exception
            );
        }
    }

    /**
     * Ejecuta una solicitud GET.
     */
    public static function get(
        string $endpoint,
        ?string $accessToken = null
    ): array {

        return self::request(
            'GET',
            $endpoint,
            null,
            $accessToken
        );
    }

    /**
     * Ejecuta una solicitud POST.
     */
    public static function post(
        string $endpoint,
        ?array $data = null,
        ?string $accessToken = null
    ): array {

        return self::request(
            'POST',
            $endpoint,
            $data,
            $accessToken
        );
    }

    /**
     * Ejecuta una solicitud PATCH.
     */
    public static function patch(
        string $endpoint,
        array $data,
        ?string $accessToken = null
    ): array {

        return self::request(
            'PATCH',
            $endpoint,
            $data,
            $accessToken
        );
    }

    /**
     * Ejecuta una solicitud PUT.
     */
    public static function put(
        string $endpoint,
        array $data,
        ?string $accessToken = null
    ): array {

        return self::request(
            'PUT',
            $endpoint,
            $data,
            $accessToken
        );
    }

    /**
     * Ejecuta una solicitud DELETE.
     */
    public static function delete(
        string $endpoint,
        ?string $accessToken = null
    ): array {

        return self::request(
            'DELETE',
            $endpoint,
            null,
            $accessToken
        );
    }

    /**
     * Carga archivos mediante multipart/form-data.
     *
     * El arreglo debe contener los campos esperados por FastAPI.
     * Para archivos se recomienda utilizar objetos CURLFile.
     */
    public static function upload(
        string $endpoint,
        array $files,
        ?string $accessToken = null
    ): array {

        return self::request(
            'POST',
            $endpoint,
            $files,
            $accessToken,
            true
        );
    }
}
