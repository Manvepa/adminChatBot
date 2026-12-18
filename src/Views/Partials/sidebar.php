<?php

declare(strict_types=1);

/*
|--------------------------------------------------------------------------
| Menú lateral del dashboard
|--------------------------------------------------------------------------
| Muestra las opciones de navegación según el rol autenticado.
*/

// Obtener el rol y la página actual.
$role = $user['role'] ?? '';
$currentPage = $currentPage ?? 'dashboard';

$isAdmin = $role === 'admin';

// Obtener la ruta base de la aplicación.
$basePath = rtrim((string) config('app.base_path', ''), '/');

// Construir las URL de navegación.
$dashboardUrl = htmlspecialchars($basePath . '/', ENT_QUOTES, 'UTF-8');
$documentsUrl = htmlspecialchars($basePath . '/documents', ENT_QUOTES, 'UTF-8');
$usersUrl = htmlspecialchars($basePath . '/users', ENT_QUOTES, 'UTF-8');
$administrationUrl = htmlspecialchars($basePath . '/administration', ENT_QUOTES, 'UTF-8');
$logoutUrl = htmlspecialchars($basePath . '/logout', ENT_QUOTES, 'UTF-8');

/*
|--------------------------------------------------------------------------
| Función para determinar la sección activa
|--------------------------------------------------------------------------
*/

$isActive = static function (string $page) use ($currentPage): string {
    return $currentPage === $page ? 'sidebar-link-active' : '';
};

?>

<aside class="sidebar" id="sidebar">

    <!-- Identidad institucional -->
    <div class="sidebar-brand">

        <div class="sidebar-logo">IA</div>

        <div class="sidebar-brand-info">
            <h2>Chatbot IA</h2>
            <span>Panel administrativo</span>
        </div>

    </div>

    <!-- Navegación principal -->
    <nav class="sidebar-navigation" aria-label="Navegación principal">

        <span class="sidebar-section-title">
            GENERAL
        </span>

        <a
            href="<?= $dashboardUrl ?>"
            class="sidebar-link <?= $isActive('dashboard') ?>"
            <?= $currentPage === 'dashboard' ? 'aria-current="page"' : '' ?>
        >
            <span class="sidebar-icon" aria-hidden="true">
                <i data-lucide="layout-dashboard"></i>
            </span>

            <span>Dashboard</span>
        </a>

        <span class="sidebar-section-title">
            GESTIÓN
        </span>

        <a
            href="<?= $documentsUrl ?>"
            class="sidebar-link <?= $isActive('documents') ?>"
            <?= $currentPage === 'documents' ? 'aria-current="page"' : '' ?>
        >
            <span class="sidebar-icon" aria-hidden="true">
                <i data-lucide="files"></i>
            </span>

            <span>Documentos</span>
        </a>

        <?php if ($isAdmin): ?>

            <a
                href="<?= $usersUrl ?>"
                class="sidebar-link <?= $isActive('users') ?>"
                <?= $currentPage === 'users' ? 'aria-current="page"' : '' ?>
            >
                <span class="sidebar-icon" aria-hidden="true">
                    <i data-lucide="users"></i>
                </span>

                <span>Usuarios</span>
            </a>

            <span class="sidebar-section-title">
                ADMINISTRACIÓN
            </span>

            <a
                href="<?= $administrationUrl ?>"
                class="sidebar-link <?= $isActive('administration') ?>"
                <?= $currentPage === 'administration' ? 'aria-current="page"' : '' ?>
            >
                <span class="sidebar-icon" aria-hidden="true">
                    <i data-lucide="settings"></i>
                </span>

                <span>Configuración</span>
            </a>

        <?php endif; ?>

    </nav>

    <!-- Información del usuario -->
    <div class="sidebar-footer">

        <div class="sidebar-user">

            <div class="sidebar-user-avatar">
                <?= htmlspecialchars(
                    strtoupper(substr($user['username'] ?? 'U', 0, 1)),
                    ENT_QUOTES,
                    'UTF-8'
                ) ?>
            </div>

            <div class="sidebar-user-info">

                <strong>
                    <?= htmlspecialchars(
                        $user['username'] ?? '',
                        ENT_QUOTES,
                        'UTF-8'
                    ) ?>
                </strong>

                <span>
                    <?= htmlspecialchars(
                        ucfirst($role),
                        ENT_QUOTES,
                        'UTF-8'
                    ) ?>
                </span>

            </div>

        </div>

        <!-- Cierre de sesión -->
        <form action="<?= $logoutUrl ?>" method="POST">

            <!-- Protección contra ataques CSRF -->
            <input
                type="hidden"
                name="csrf_token"
                value="<?= htmlspecialchars(
                    $csrfToken,
                    ENT_QUOTES,
                    'UTF-8'
                ) ?>"
            >

            <button type="submit" class="sidebar-logout">

                <span class="sidebar-icon" aria-hidden="true">
                    <i data-lucide="log-out"></i>
                </span>

                <span>Cerrar sesión</span>

            </button>

        </form>

    </div>

</aside>
