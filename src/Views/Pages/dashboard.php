
<?php

/**
 * Dashboard principal del panel administrativo.
 *
 * Presenta información general del sistema y accesos
 * según el rol del usuario autenticado.
 */

// Obtener información básica del usuario autenticado.
$username = $user['username'] ?? 'Usuario';
$role = $user['role'] ?? '';
$isAdmin = $role === 'admin';

// Preparar nombre del rol para mostrarlo en pantalla.
$roleLabel = $isAdmin ? 'Administrador' : 'Cargador';

// Escapar textos antes de mostrarlos en HTML.
$escape = static function ($value): string {
    return htmlspecialchars(
        (string) $value,
        ENT_QUOTES,
        'UTF-8'
    );
};

?>

<section class="dashboard-content">

    <!-- Bienvenida -->
    <div class="dashboard-welcome">
        <div>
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
    </div>

    <!-- Tarjetas informativas -->
    <div class="dashboard-section">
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

                    <strong class="stat-value">--</strong>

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

                        <strong class="stat-value">--</strong>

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

                    <strong class="stat-value">--</strong>

                    <span class="stat-description">
                        Estado de conexión pendiente de consultar
                    </span>
                </div>
            </article>

        </div>
    </div>

    <!-- Actividad reciente -->
    <div class="dashboard-section">
        <div class="section-heading">
            <div>
                <h3>Actividad reciente</h3>
                <p>Consulta los últimos eventos registrados en el sistema.</p>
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
    </div>

    <!-- Accesos rápidos -->
    <div class="dashboard-section">
        <div class="section-heading">
            <div>
                <h3>Accesos rápidos</h3>
                <p>Accede directamente a los módulos del panel.</p>
            </div>
        </div>

        <div class="dashboard-quick-access">

            <!-- Disponible para ambos roles -->
            <a href="index.php?page=documents" class="quick-access-card">
                <div class="quick-access-icon">
                    <i data-lucide="file-text"></i>
                </div>

                <div>
                    <h4>Gestionar documentos</h4>

                    <p>
                        Consulta y carga documentos para el chatbot.
                    </p>
                </div>

                <i data-lucide="arrow-up-right" class="quick-access-arrow"></i>
            </a>

            <!-- Exclusivo para administradores -->
            <?php if ($isAdmin): ?>
                <a href="index.php?page=users" class="quick-access-card">
                    <div class="quick-access-icon">
                        <i data-lucide="user-round-cog"></i>
                    </div>

                    <div>
                        <h4>Gestionar usuarios</h4>

                        <p>
                            Consulta y administra los usuarios del sistema.
                        </p>
                    </div>

                    <i data-lucide="arrow-up-right" class="quick-access-arrow"></i>
                </a>
            <?php endif; ?>

        </div>
    </div>

</section>
