<?php

declare(strict_types=1);

/*
|--------------------------------------------------------------------------
| Layout principal del dashboard
|--------------------------------------------------------------------------
| Integra los componentes comunes de la aplicación:
| - Sidebar
| - Header
| - Contenido de cada módulo
|
| Variables esperadas:
| $user
| $currentPage
| $csrfToken
| $pageContent
*/

$currentPage = $currentPage ?? 'dashboard';
$pageContent = $pageContent ?? '';

?>
<!DOCTYPE html>
<html lang="es" data-theme="light">

<head>

    <meta charset="UTF-8">

    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <meta name="theme-color" content="#F4F4F2">

    <title>Panel Administrativo | Chatbot IA</title>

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

    <!-- Estilos globales. -->
    <link rel="stylesheet" href="../assets/css/variables.css">
    <link rel="stylesheet" href="../assets/css/global.css">
    <link rel="stylesheet" href="../assets/css/components.css">
    <link rel="stylesheet" href="../assets/css/layout.css">

</head>

<body>

    <div class="dashboard-layout">

        <!-- Navegación lateral. -->
        <?php require __DIR__ . '/../Partials/sidebar.php'; ?>

        <!-- Contenedor principal. -->
        <div class="dashboard-main">

            <!-- Encabezado. -->
            <?php require __DIR__ . '/../Partials/header.php'; ?>

            <!-- Contenido dinámico de cada módulo. -->
            <main class="dashboard-content" id="mainContent">

                <?= $pageContent ?>

            </main>

        </div>

    </div>

    <!-- Fondo para cerrar el menú móvil. -->
    <div class="sidebar-overlay" id="sidebarOverlay"></div>

    <!-- Gestor de temas. -->
    <script src="../assets/js/theme.js" defer></script>

    <!-- Biblioteca de iconos Lucide. -->
    <script src="https://unpkg.com/lucide@latest"></script>

    <!-- Comportamiento de navegación móvil. -->
    <script src="../assets/js/dashboard.js" defer></script>

</body>

</html>
