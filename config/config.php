<?php

declare(strict_types=1);

/*
|--------------------------------------------------------------------------
| Configuración general de la aplicación
|--------------------------------------------------------------------------
| Centraliza los valores que pueden variar entre desarrollo
| y producción.
*/

return [

    /*
    |--------------------------------------------------------------------------
    | Aplicación
    |--------------------------------------------------------------------------
    */

    'app' => [
        'name' => 'Admin ChatBot',
        'environment' => 'development',
        'debug' => true,

        // Ruta base utilizada por el Router.
        'base_path' => '/adminChatBot/public',

        // Ruta pública de los recursos estáticos.
        'assets_path' => '/adminChatBot/assets',
    ],

    /*
    |--------------------------------------------------------------------------
    | Backend FastAPI
    |--------------------------------------------------------------------------
    | Toda la comunicación con el backend se realiza mediante ApiClient.
    */

    'api' => [
        'base_url' => 'http://127.0.0.1:8000',
        'timeout' => 30,
        'connect_timeout' => 5,
    ],

];
