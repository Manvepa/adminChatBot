<?php

declare(strict_types=1);

/*
|--------------------------------------------------------------------------
| Dashboard principal del panel administrativo
|--------------------------------------------------------------------------
| Presenta información general del sistema y accesos
| según el rol del usuario autenticado.
*/

// Obtener información básica del usuario autenticado.
$username = $user['username'] ?? 'Usuario';
$role = $user['role'] ?? '';
$isAdmin = $role === 'admin';

// Preparar el nombre del rol para mostrarlo.
$roleLabel = $isAdmin ? 'Administrador' : 'Cargador';

// Obtener la ruta base de la aplicación.
$basePath = rtrim((string) config('app.base_path', ''), '/');

// Construir las URL de los módulos.
$documentsUrl = htmlspecialchars(
    $basePath . '/documents',
    ENT_QUOTES,
    'UTF-8'
);

$usersUrl = htmlspecialchars(
    $basePath . '/users',
    ENT_QUOTES,
    'UTF-8'
);

// Escapar los textos antes de mostrarlos en HTML.
$escape = static function ($value): string {
    return htmlspecialchars(
        (string) $value,
        ENT_QUOTES,
        'UTF-8'
    );
};

?>

<section class="dashboard-page-content">

    <!-- Bienvenida -->
    <section class="dashboard-welcome">

        <div class="welcome-information">

            <span class="welcome-label">PANEL ADMINISTRATIVO</span>

            <h2>
                ¡Bienvenido, <?= $escape($username) ?>!
            </h2>

            <p>
                Desde este panel puedes gestionar los documentos
                y consultar la información disponible del chatbot.
            </p>

        </div>

        <div class="welcome-user">

            <span class="welcome-user-name">
                <?= $escape($username) ?>
            </span>

            <span class="welcome-user-role">
                <?= $escape($roleLabel) ?>
            </span>

        </div>

    </section>

    <!-- Resumen general -->
    <section class="dashboard-section">

        <div class="section-heading">
            <div>
                <h3>Resumen general</h3>
                <p>Información general del sistema.</p>
            </div>
        </div>

        <div class="dashboard-stats">

            <!-- Documentos registrados -->
            <article class="stat-card">

                <div class="stat-icon stat-icon-documents">
                    <i data-lucide="files"></i>
                </div>

                <div class="stat-information">

                    <span class="stat-label">
                        Documentos registrados
                    </span>

                    <strong class="stat-value">
                        <?= $totalDocuments !== null ? $escape($totalDocuments) : '--' ?>
                    </strong>

                    <span class="stat-description">
                        Total de documentos disponibles
                    </span>

                </div>

            </article>

            <!-- Usuarios registrados: solo administrador -->
            <?php if ($isAdmin): ?>

                <article class="stat-card">

                    <div class="stat-icon stat-icon-users">
                        <i data-lucide="users"></i>
                    </div>

                    <div class="stat-information">

                        <span class="stat-label">
                            Usuarios registrados
                        </span>

                        <strong class="stat-value">
                            <?= $totalUsers !== null ? $escape($totalUsers) : '--' ?>
                        </strong>

                        <span class="stat-description">
                            Total de usuarios del sistema
                        </span>

                    </div>

                </article>

            <?php endif; ?>

            <!-- Estado del chatbot -->
            <article class="stat-card">

                <div class="stat-icon stat-icon-system">
                    <i data-lucide="bot"></i>
                </div>

                <div class="stat-information">

                    <span class="stat-label">
                        Estado del chatbot
                    </span>

                    <strong class="stat-value">
                        <?= ($chatbotStatus ?? 'unavailable') === 'active'
                            ? 'Activo'
                            : 'No disponible' ?>
                    </strong>

                    <span class="stat-description">
                        <?= ($chatbotStatus ?? 'unavailable') === 'active'
                            ? 'El chatbot está funcionando correctamente'
                            : 'El chatbot no está disponible actualmente' ?>
                    </span>

                </div>

            </article>

        </div>

    </section>

    <!-- Actividad reciente -->
    <section class="dashboard-section">

        <div class="section-heading">
            <div>
                <h3>Actividad reciente</h3>
                <p>
                    Consulta los últimos eventos registrados en el sistema.
                </p>
            </div>
        </div>

        <div class="dashboard-activity">

            <div class="activity-empty">

                <i data-lucide="history"></i>

                <h4>Actividad no disponible</h4>

                <p>
                    La consulta de eventos del sistema se habilitará
                    cuando esté disponible el servicio correspondiente.
                </p>

            </div>

        </div>

    </section>

    <!-- Accesos rápidos -->
    <section class="dashboard-section">

        <div class="section-heading">
            <div>
                <h3>Accesos rápidos</h3>
                <p>Accede directamente a los módulos del panel.</p>
            </div>
        </div>

        <div class="dashboard-quick-access">

            <!-- Disponible para ambos roles -->
            <a href="<?= $documentsUrl ?>" class="quick-access-card">

                <div class="quick-access-icon">
                    <i data-lucide="file-text"></i>
                </div>

                <div class="quick-access-information">

                    <h4>Gestionar documentos</h4>

                    <p>
                        Consulta y carga documentos para el chatbot.
                    </p>

                </div>

                <i data-lucide="arrow-up-right" class="quick-access-arrow"></i>

            </a>

            <!-- Exclusivo para administradores -->
            <?php if ($isAdmin): ?>

                <a href="<?= $usersUrl ?>" class="quick-access-card">

                    <div class="quick-access-icon">
                        <i data-lucide="user-round-cog"></i>
                    </div>

                    <div class="quick-access-information">

                        <h4>Gestionar usuarios</h4>

                        <p>
                            Consulta y administra los usuarios del sistema.
                        </p>

                    </div>

                    <i data-lucide="arrow-up-right" class="quick-access-arrow"></i>

                </a>

            <?php endif; ?>

        </div>

    </section>

</section>