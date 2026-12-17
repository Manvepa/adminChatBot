<?php

declare(strict_types=1);

/*
|--------------------------------------------------------------------------
| Encabezado del dashboard
|--------------------------------------------------------------------------
| Muestra el título de la sección actual, el usuario autenticado
| y los controles generales de la interfaz.
*/

$pageTitles = [
    'dashboard' => 'Dashboard',
    'documents' => 'Gestión de documentos',
    'users' => 'Gestión de usuarios',
    'administration' => 'Configuración'
];

$pageTitle = $pageTitles[$currentPage] ?? 'Dashboard';

$username = $user['username'] ?? 'Usuario';
$userRole = $user['role'] ?? '';

?>

<header class="dashboard-header">

    <!-- Botón para abrir el menú en dispositivos móviles -->
    <div class="header-left">

        <button
            type="button"
            class="header-menu-toggle"
            id="sidebarToggle"
            aria-label="Abrir menú de navegación"
            aria-controls="sidebar"
            aria-expanded="false"
        >
            <i data-lucide="menu" aria-hidden="true"></i>
        </button>

        <div class="header-page-info">

            <h1>
                <?= htmlspecialchars(
                    $pageTitle,
                    ENT_QUOTES,
                    'UTF-8'
                ) ?>
            </h1>

            <p>Panel administrativo del Chatbot con IA</p>

        </div>

    </div>

    <!-- Controles del encabezado -->
    <div class="header-actions">

        <!-- Selector de tema -->
        <button
            type="button"
            class="header-theme-toggle"
            data-theme-toggle
            aria-label="Cambiar tema"
            aria-pressed="false"
        >
            <span data-theme-icon aria-hidden="true">☾</span>
        </button>

        <!-- Información del usuario -->
        <div class="header-user">

            <div class="header-user-avatar">
                <?= htmlspecialchars(
                    strtoupper(substr($username, 0, 1)),
                    ENT_QUOTES,
                    'UTF-8'
                ) ?>
            </div>

            <div class="header-user-info">

                <strong>
                    <?= htmlspecialchars(
                        $username,
                        ENT_QUOTES,
                        'UTF-8'
                    ) ?>
                </strong>

                <span>
                    <?= htmlspecialchars(
                        ucfirst($userRole),
                        ENT_QUOTES,
                        'UTF-8'
                    ) ?>
                </span>

            </div>

        </div>

    </div>

</header>
