<?php

declare(strict_types=1);

namespace App\Core;

use InvalidArgumentException;

final class Router
{
    /**
     * Almacena las rutas registradas.
     *
     * Cada ruta contiene:
     * - method: método HTTP.
     * - uri: URI original.
     * - handler: controlador o función que atenderá la solicitud.
     * - middleware: funciones que se ejecutan antes del controlador.
     * - pattern: expresión regular para identificar la ruta.
     * - parameters: nombres de los parámetros dinámicos.
     */
    private array $routes = [];

    /**
     * Registra una ruta GET.
     */
    public function get(
        string $uri,
        callable $handler,
        array $middleware = []
    ): void {
        $this->addRoute('GET', $uri, $handler, $middleware);
    }

    /**
     * Registra una ruta POST.
     */
    public function post(
        string $uri,
        callable $handler,
        array $middleware = []
    ): void {
        $this->addRoute('POST', $uri, $handler, $middleware);
    }

    /**
     * Registra una ruta PUT.
     */
    public function put(
        string $uri,
        callable $handler,
        array $middleware = []
    ): void {
        $this->addRoute('PUT', $uri, $handler, $middleware);
    }

    /**
     * Registra una ruta PATCH.
     */
    public function patch(
        string $uri,
        callable $handler,
        array $middleware = []
    ): void {
        $this->addRoute('PATCH', $uri, $handler, $middleware);
    }

    /**
     * Registra una ruta DELETE.
     */
    public function delete(
        string $uri,
        callable $handler,
        array $middleware = []
    ): void {
        $this->addRoute('DELETE', $uri, $handler, $middleware);
    }

    /**
     * Agrega una ruta al registro interno.
     */
    private function addRoute(
        string $method,
        string $uri,
        callable $handler,
        array $middleware
    ): void {
        $uri = $this->normalizeUri($uri);

        // Evita registrar dos veces la misma combinación de método y URI.
        foreach ($this->routes as $route) {
            if (
                $route['method'] === $method
                && $route['uri'] === $uri
            ) {
                throw new InvalidArgumentException(
                    "La ruta {$method} {$uri} ya está registrada."
                );
            }
        }

        // Comprueba que todos los middleware sean funciones ejecutables.
        foreach ($middleware as $middlewareHandler) {
            if (!is_callable($middlewareHandler)) {
                throw new InvalidArgumentException(
                    'Todos los middleware deben ser funciones ejecutables.'
                );
            }
        }

        // Compila la URI y obtiene los nombres de sus parámetros dinámicos.
        [$pattern, $parameters] = $this->compileRoutePattern($uri);

        $this->routes[] = [
            'method' => $method,
            'uri' => $uri,
            'handler' => $handler,
            'middleware' => $middleware,
            'pattern' => $pattern,
            'parameters' => $parameters,
        ];
    }

    /**
     * Busca la ruta solicitada y ejecuta sus middleware y controlador.
     */
    public function dispatch(string $method, string $uri): void
    {
        $method = strtoupper($method);
        $requestedUri = $this->normalizeUri($uri);

        $allowedMethods = [];

        foreach ($this->routes as $route) {

            // Comprueba si la URI coincide con la ruta registrada.
            $parameters = $this->matchRoute(
                $route['pattern'],
                $route['parameters'],
                $requestedUri
            );

            if ($parameters === null) {
                continue;
            }

            // Registra los métodos disponibles para esta URI.
            $allowedMethods[] = $route['method'];

            // Si coincide la URI y el método, ejecuta la ruta.
            if ($route['method'] !== $method) {
                continue;
            }

            // Ejecuta los middleware en el orden registrado.
            foreach ($route['middleware'] as $middlewareHandler) {
                if ($middlewareHandler() === false) {
                    return;
                }
            }

            // Ejecuta el controlador enviándole los parámetros dinámicos.
            call_user_func_array(
                $route['handler'],
                array_values($parameters)
            );

            return;
        }

        // Si la URI existe, pero el método HTTP no coincide, responde 405.
        if ($allowedMethods !== []) {
            $allowedMethods = array_values(array_unique($allowedMethods));

            http_response_code(405);

            header('Allow: ' . implode(', ', $allowedMethods));

            echo 'Método HTTP no permitido.';

            return;
        }

        // Si no existe ninguna ruta coincidente, responde 404.
        http_response_code(404);

        echo 'Página no encontrada.';
    }

    /**
     * Normaliza una URI eliminando parámetros de consulta y barras finales.
     */
    private function normalizeUri(string $uri): string
    {
        $path = parse_url($uri, PHP_URL_PATH);

        if (!is_string($path) || $path === '') {
            return '/';
        }

        // Garantiza que la URI comience con una barra.
        if (!str_starts_with($path, '/')) {
            $path = '/' . $path;
        }

        // Elimina las barras finales, excepto en la ruta raíz.
        if ($path !== '/') {
            $path = rtrim($path, '/');
        }

        return $path === '' ? '/' : $path;
    }

    /**
     * Convierte una URI registrada en una expresión regular.
     *
     * Ejemplo:
     * /documents/{id}
     *
     * Se convierte en:
     * #^/documents/([^/]+)$#D
     */
    private function compileRoutePattern(string $uri): array
    {
        $pattern = '';
        $parameters = [];
        $offset = 0;

        // Identifica los parámetros dinámicos de la URI.
        preg_match_all(
            '/\{([^{}]*)\}/',
            $uri,
            $matches,
            PREG_OFFSET_CAPTURE
        );

        foreach ($matches[0] as $index => $match) {

            $placeholder = $match[0];
            $position = $match[1];

            $parameterName = $matches[1][$index][0];

            // Valida el nombre del parámetro.
            if (
                !preg_match(
                    '/^[A-Za-z_][A-Za-z0-9_]*$/',
                    $parameterName
                )
            ) {
                throw new InvalidArgumentException(
                    "Nombre de parámetro dinámico inválido en la ruta: {$uri}"
                );
            }

            // Evita parámetros con nombres repetidos.
            if (in_array($parameterName, $parameters, true)) {
                throw new InvalidArgumentException(
                    "El parámetro {$parameterName} está repetido en la ruta {$uri}."
                );
            }

            // Escapa el fragmento estático anterior al parámetro.
            $staticSegment = substr(
                $uri,
                $offset,
                $position - $offset
            );

            $pattern .= preg_quote($staticSegment, '#');

            // Captura un único segmento de la URI.
            $pattern .= '([^/]+)';

            $parameters[] = $parameterName;

            $offset = $position + strlen($placeholder);
        }

        // Agrega el fragmento estático restante.
        $remainingSegment = substr($uri, $offset);

        $pattern .= preg_quote($remainingSegment, '#');

        // Detecta llaves sueltas o mal formadas.
        $uncompiledUri = preg_replace(
            '/\{([^{}]*)\}/',
            '',
            $uri
        );

        if (
            str_contains($uncompiledUri, '{')
            || str_contains($uncompiledUri, '}')
        ) {
            throw new InvalidArgumentException(
                "La definición de la ruta contiene llaves inválidas: {$uri}"
            );
        }

        return [
            '#^' . $pattern . '$#D',
            $parameters,
        ];
    }

    /**
     * Comprueba si una URI solicitada coincide con una ruta registrada.
     *
     * Devuelve los parámetros encontrados o null si no existe coincidencia.
     */
    private function matchRoute(
        string $pattern,
        array $parameterNames,
        string $requestedUri
    ): ?array {
        $matches = [];

        if (preg_match($pattern, $requestedUri, $matches) !== 1) {
            return null;
        }

        array_shift($matches);

        $parameters = [];

        foreach ($parameterNames as $index => $parameterName) {
            $parameters[$parameterName] = $matches[$index];
        }

        return $parameters;
    }
}
