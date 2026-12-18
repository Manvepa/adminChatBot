<?php

declare(strict_types=1);

/*
|--------------------------------------------------------------------------
| Inicialización de la aplicación
|--------------------------------------------------------------------------
| Prepara el entorno, carga la configuración y registra
| el mecanismo de carga automática de clases.
*/

/*
|--------------------------------------------------------------------------
| Cargar configuración
|--------------------------------------------------------------------------
*/

$config = require __DIR__ . '/config.php';

/*
|--------------------------------------------------------------------------
| Registrar configuración global
|--------------------------------------------------------------------------
| Permite consultar la configuración desde cualquier clase
| sin tener que cargar config.php repetidamente.
*/

$GLOBALS['app_config'] = $config;

/*
|--------------------------------------------------------------------------
| Autoloader de clases
|--------------------------------------------------------------------------
| Busca automáticamente las clases dentro de src/.
|
| Ejemplo:
| App\Controllers\AuthController
| Se busca en:
| src/Controllers/AuthController.php
|
| Por ahora utilizamos el prefijo App\ para organizar
| las clases de la aplicación.
*/

spl_autoload_register(
    static function (string $class): void {

        $prefix = 'App\\';
        $baseDirectory = dirname(__DIR__) . '/src/';

        // Ignorar clases que no pertenecen a nuestra aplicación.
        if (!str_starts_with($class, $prefix)) {
            return;
        }

        // Obtener la ruta relativa de la clase.
        $relativeClass = substr($class, strlen($prefix));

        // Convertir los separadores de namespace en directorios.
        $file = $baseDirectory
            . str_replace('\\', DIRECTORY_SEPARATOR, $relativeClass)
            . '.php';

        // Cargar el archivo únicamente si existe.
        if (is_file($file)) {
            require_once $file;
        }
    }
);

/*
|--------------------------------------------------------------------------
| Inicializar zona horaria
|--------------------------------------------------------------------------
| Se utiliza la zona horaria de Colombia.
*/

date_default_timezone_set('America/Bogota');

/*
|--------------------------------------------------------------------------
| Acceso centralizado a configuración
|--------------------------------------------------------------------------
*/

if (!function_exists('config')) {

    /**
     * Obtiene un valor de configuración mediante notación de puntos.
     *
     * Ejemplo:
     * config('api.base_url')
     */
    function config(string $key, mixed $default = null): mixed
    {
        $value = $GLOBALS['app_config'];

        foreach (explode('.', $key) as $segment) {

            if (
                !is_array($value)
                || !array_key_exists($segment, $value)
            ) {
                return $default;
            }

            $value = $value[$segment];
        }

        return $value;
    }
}
