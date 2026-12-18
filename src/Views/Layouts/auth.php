<?php

declare(strict_types=1);

/*
|--------------------------------------------------------------------------
| Layout de autenticación
|--------------------------------------------------------------------------
| Proporciona la estructura visual para las vistas públicas de acceso.
| Reutiliza los estilos globales y el gestor de temas del proyecto,
| sin cargar los componentes exclusivos del Dashboard.
|
| Variables esperadas:
| $pageContent
*/

// Inicializar el contenido de la vista.
$pageContent = $pageContent ?? '';

// Obtener la ruta base de los recursos estáticos.
$assetsPath = rtrim((string) config('app.assets_path', ''), '/');

// Construir las URL de los recursos.
$variablesCssUrl = htmlspecialchars(
    $assetsPath . '/css/variables.css',
    ENT_QUOTES,
    'UTF-8'
);

$globalCssUrl = htmlspecialchars(
    $assetsPath . '/css/global.css',
    ENT_QUOTES,
    'UTF-8'
);

$componentsCssUrl = htmlspecialchars(
    $assetsPath . '/css/components.css',
    ENT_QUOTES,
    'UTF-8'
);

$themeJsUrl = htmlspecialchars(
    $assetsPath . '/js/theme.js',
    ENT_QUOTES,
    'UTF-8'
);

?>
<!DOCTYPE html>
<html lang="es" data-theme="light">

<head>

    <meta charset="UTF-8">

    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <meta name="theme-color" content="#F4F4F2">

    <title>Acceso | Panel Administrativo Chatbot IA</title>

    <!-- Aplicar el tema antes de cargar los estilos. -->
    <script>
        (() => {
            try {
                const savedTheme = localStorage.getItem('adminChatBot_theme');

                const systemDark = window.matchMedia(
                    '(prefers-color-scheme: dark)'
                ).matches;

                const theme = savedTheme === 'light' || savedTheme === 'dark'
                    ? savedTheme
                    : (systemDark ? 'dark' : 'light');

                document.documentElement.setAttribute('data-theme', theme);
                document.documentElement.style.colorScheme = theme;

            } catch (error) {
                document.documentElement.setAttribute('data-theme', 'light');
            }
        })();
    </script>

    <!-- Estilos compartidos del proyecto. -->
    <link rel="stylesheet" href="<?= $variablesCssUrl ?>">
    <link rel="stylesheet" href="<?= $globalCssUrl ?>">
    <link rel="stylesheet" href="<?= $componentsCssUrl ?>">

</head>

<body>

    <!-- Contenido de la vista de autenticación. -->
    <?= $pageContent ?>

    <!-- Gestor de temas. -->
    <script src="<?= $themeJsUrl ?>" defer></script>

</body>

</html>
