<?php

declare(strict_types=1);

/*
|--------------------------------------------------------------------------
| Módulo de auditoría
|--------------------------------------------------------------------------
| Presenta los eventos registrados por FastAPI.
|
| Variables recibidas desde AuditController:
| $user
| $filters
| $auditData
| $auditError
| $csrfToken
*/

// Escapar los valores antes de mostrarlos en HTML.
$escape = static function ($value): string {
    return htmlspecialchars(
        (string) $value,
        ENT_QUOTES,
        'UTF-8'
    );
};

// Formatear la fecha del evento.
$formatDate = static function (?string $date): string {
    if (!$date) {
        return 'No disponible';
    }

    try {
        $dateTime = new DateTimeImmutable($date);

        return $dateTime->format('d/m/Y H:i:s');

    } catch (Exception $exception) {
        return 'Fecha no disponible';
    }
};

// Construir la URL base de la aplicación.
$basePath = rtrim(
    (string) config('app.base_path', ''),
    '/'
);

// Recuperar los eventos y la información de paginación.
$events = $auditData['items'] ?? [];
$totalEvents = (int) ($auditData['total'] ?? 0);
$limit = (int) ($auditData['limit'] ?? $filters['limit'] ?? 50);
$offset = (int) ($auditData['offset'] ?? $filters['offset'] ?? 0);

// Evitar valores de paginación inválidos en la vista.
$limit = max(1, min(200, $limit));
$offset = max(0, $offset);

// Calcular los registros que se están mostrando.
$firstRecord = $totalEvents > 0 ? $offset + 1 : 0;
$lastRecord = min($offset + count($events), $totalEvents);

// Preparar los filtros para conservarlos al cambiar de página.
$activeFilters = [];

foreach ($filters as $key => $value) {
    if ($key === 'limit' || $key === 'offset') {
        continue;
    }

    if ($value !== null && $value !== '') {
        $activeFilters[$key] = $value;
    }
}

// Construir las URL de paginación.
$previousUrl = $basePath . '/audit?' . http_build_query(
    array_merge(
        $activeFilters,
        [
            'limit' => $limit,
            'offset' => max(0, $offset - $limit),
        ]
    )
);

$nextUrl = $basePath . '/audit?' . http_build_query(
    array_merge(
        $activeFilters,
        [
            'limit' => $limit,
            'offset' => $offset + $limit,
        ]
    )
);

// Determinar si existen páginas anteriores y siguientes.
$hasPrevious = $offset > 0;
$hasNext = ($offset + count($events)) < $totalEvents;

?>

<section class="dashboard-page-content">

    <!-- Encabezado del módulo -->
    <section class="dashboard-section">

        <div class="section-heading">

            <div>
                <h3>Auditoría del sistema</h3>

                <p>
                    Consulta las actividades y operaciones
                    realizadas por los usuarios dentro del sistema.
                </p>
            </div>

        </div>

    </section>

    <!-- Resumen de eventos -->
    <section class="dashboard-section">

        <article class="stat-card">

            <div class="stat-icon stat-icon-documents">
                <i data-lucide="clipboard-list"></i>
            </div>

            <div class="stat-information">

                <span class="stat-label">
                    Eventos encontrados
                </span>

                <strong class="stat-value">
                    <?= $escape($totalEvents) ?>
                </strong>

                <span class="stat-description">
                    Registros de auditoría almacenados en el sistema
                </span>

            </div>

        </article>

    </section>

    <!-- Filtros de auditoría -->
    <section class="dashboard-section">

        <div class="section-heading">

            <div>
                <h3>Filtros de consulta</h3>

                <p>
                    Utiliza los filtros para localizar
                    eventos específicos.
                </p>
            </div>

        </div>

        <div class="card">

            <div class="card-body">

                <form
                    method="GET"
                    action="<?= $escape($basePath . '/audit') ?>"
                >

                    <div class="form-group">

                        <label for="actor_user_id">
                            ID del usuario
                        </label>

                        <input
                            type="number"
                            id="actor_user_id"
                            name="actor_user_id"
                            class="form-control"
                            min="1"
                            value="<?= $escape($filters['actor_user_id'] ?? '') ?>"
                            placeholder="Ej. 15"
                        >

                    </div>

                    <div class="form-group">

                        <label for="actor_username">
                            Nombre de usuario
                        </label>

                        <input
                            type="text"
                            id="actor_username"
                            name="actor_username"
                            class="form-control"
                            minlength="3"
                            maxlength="64"
                            value="<?= $escape($filters['actor_username'] ?? '') ?>"
                            placeholder="Ej. administrador"
                        >

                    </div>

                    <div class="form-group">

                        <label for="event_type">
                            Tipo de evento
                        </label>

                        <input
                            type="text"
                            id="event_type"
                            name="event_type"
                            class="form-control"
                            value="<?= $escape($filters['event_type'] ?? '') ?>"
                            placeholder="Ej. auth.login.success"
                        >

                    </div>

                    <div class="form-group">

                        <label for="module">
                            Módulo
                        </label>

                        <select
                            id="module"
                            name="module"
                            class="form-control"
                        >

                            <option value="">Todos los módulos</option>

                            <?php
                            $modules = [
                                'auth' => 'Autenticación',
                                'users' => 'Usuarios',
                                'documents' => 'Documentos',
                                'dashboard' => 'Dashboard',
                                'chat' => 'Chat',
                                'system_status' => 'Estado del sistema',
                                'system' => 'Sistema',
                                'audit' => 'Auditoría',
                            ];
                            ?>

                            <?php foreach ($modules as $value => $label): ?>

                                <option
                                    value="<?= $escape($value) ?>"
                                    <?= ($filters['module'] ?? '') === $value ? 'selected' : '' ?>
                                >
                                    <?= $escape($label) ?>
                                </option>

                            <?php endforeach; ?>

                        </select>

                    </div>

                    <div class="form-group">

                        <label for="result">
                            Resultado
                        </label>

                        <select
                            id="result"
                            name="result"
                            class="form-control"
                        >

                            <option value="">Todos los resultados</option>

                            <option
                                value="success"
                                <?= ($filters['result'] ?? '') === 'success' ? 'selected' : '' ?>
                            >
                                Exitoso
                            </option>

                            <option
                                value="failure"
                                <?= ($filters['result'] ?? '') === 'failure' ? 'selected' : '' ?>
                            >
                                Fallido
                            </option>

                        </select>

                    </div>

                    <div class="form-group">

                        <label for="date_from">
                            Fecha inicial
                        </label>

                        <input
                            type="text"
                            id="date_from"
                            name="date_from"
                            class="form-control"
                            value="<?= $escape($filters['date_from'] ?? '') ?>"
                            placeholder="2026-12-01T00:00:00-05:00"
                        >

                    </div>

                    <div class="form-group">

                        <label for="date_to">
                            Fecha final
                        </label>

                        <input
                            type="text"
                            id="date_to"
                            name="date_to"
                            class="form-control"
                            value="<?= $escape($filters['date_to'] ?? '') ?>"
                            placeholder="2026-12-22T23:59:59-05:00"
                        >

                    </div>

                    <!-- Cantidad de registros por página. -->
                    <div class="form-group">

                        <label for="limit">
                            Registros por página
                        </label>

                        <select
                            id="limit"
                            name="limit"
                            class="form-control"
                        >

                            <?php foreach ([20, 50, 100, 200] as $pageSize): ?>

                                <option
                                    value="<?= $pageSize ?>"
                                    <?= $limit === $pageSize ? 'selected' : '' ?>
                                >
                                    <?= $pageSize ?>
                                </option>

                            <?php endforeach; ?>

                        </select>

                    </div>

                    <button
                        type="submit"
                        class="btn btn-primary"
                    >
                        <i data-lucide="search"></i>
                        Buscar eventos
                    </button>

                    <a
                        href="<?= $escape($basePath . '/audit') ?>"
                        class="btn"
                    >
                        <i data-lucide="x-circle"></i>
                        Limpiar filtros
                    </a>

                </form>

            </div>

        </div>

    </section>

    <!-- Listado de eventos -->
    <section class="dashboard-section">

        <div class="section-heading">

            <div>
                <h3>Registro de actividades</h3>

                <p>
                    Historial de eventos registrados por el sistema.
                </p>
            </div>

        </div>

        <!-- Error al consultar los eventos. -->
        <?php if ($auditError !== ''): ?>

            <div class="alert alert-danger" role="alert">

                <i data-lucide="alert-circle"></i>

                <?= $escape($auditError) ?>

            </div>

        <?php elseif (empty($events)): ?>

            <!-- Estado vacío. -->
            <div class="card">

                <div class="card-body text-center">

                    <i data-lucide="clipboard-list"></i>

                    <h3>No se encontraron eventos</h3>

                    <p class="text-secondary">
                        No existen registros que coincidan con
                        los criterios de consulta seleccionados.
                    </p>

                </div>

            </div>

        <?php else: ?>

            <!-- Tabla de auditoría. -->
            <div class="table-container">

                <table class="table">

                    <thead>

                        <tr>
                            <th>Fecha y hora</th>
                            <th>Usuario</th>
                            <th>Rol</th>
                            <th>Evento</th>
                            <th>Módulo</th>
                            <th>Resultado</th>
                            <th>Recurso</th>
                        </tr>

                    </thead>

                    <tbody>

                        <?php foreach ($events as $event): ?>

                            <?php

                            $occurredAt = $event['occurred_at'] ?? null;

                            $username = $event['actor_username'] ?? null;

                            $role = $event['actor_role'] ?? null;

                            $eventType = $event['event_type'] ?? '';

                            $module = $event['module'] ?? '';

                            $result = $event['result'] ?? '';

                            $resourceType = $event['resource_type'] ?? null;

                            $resourceId = $event['resource_id'] ?? null;

                            $resultLabel = match ($result) {
                                'success' => 'Exitoso',
                                'failure' => 'Fallido',
                                default => 'No definido',
                            };

                            $resultClass = match ($result) {
                                'success' => 'badge-success',
                                'failure' => 'badge-danger',
                                default => 'badge-info',
                            };

                            ?>

                            <tr>

                                <!-- Fecha y hora. -->
                                <td>
                                    <?= $escape($formatDate($occurredAt)) ?>
                                </td>

                                <!-- Usuario responsable. -->
                                <td>
                                    <?= $escape($username ?? 'No disponible') ?>
                                </td>

                                <!-- Rol. -->
                                <td>
                                    <?= $escape(
                                        $role === 'admin'
                                            ? 'Administrador'
                                            : ($role === 'uploader' ? 'Uploader' : 'No disponible')
                                    ) ?>
                                </td>

                                <!-- Tipo de evento. -->
                                <td>
                                    <strong>
                                        <?= $escape($eventType) ?>
                                    </strong>
                                </td>

                                <!-- Módulo. -->
                                <td>
                                    <?= $escape($module) ?>
                                </td>

                                <!-- Resultado. -->
                                <td>

                                    <span class="badge <?= $escape($resultClass) ?>">
                                        <?= $escape($resultLabel) ?>
                                    </span>

                                </td>

                                <!-- Recurso relacionado. -->
                                <td>

                                    <?php if ($resourceType !== null): ?>

                                        <?= $escape($resourceType) ?>

                                        <?php if ($resourceId !== null): ?>

                                            #<?= $escape($resourceId) ?>

                                        <?php endif; ?>

                                    <?php else: ?>

                                        <span class="text-secondary">
                                            No aplica
                                        </span>

                                    <?php endif; ?>

                                </td>

                            </tr>

                        <?php endforeach; ?>

                    </tbody>

                </table>

            </div>

            <!-- Información y controles de paginación. -->
            <div class="section-heading">

                <div>

                    <small class="text-secondary">
                        Mostrando <?= $escape($firstRecord) ?>
                        a <?= $escape($lastRecord) ?>
                        de <?= $escape($totalEvents) ?> eventos.
                    </small>

                </div>

                <div>

                    <?php if ($hasPrevious): ?>

                        <a
                            href="<?= $escape($previousUrl) ?>"
                            class="btn"
                        >
                            <i data-lucide="chevron-left"></i>
                            Anterior
                        </a>

                    <?php endif; ?>

                    <?php if ($hasNext): ?>

                        <a
                            href="<?= $escape($nextUrl) ?>"
                            class="btn btn-primary"
                        >
                            Siguiente
                            <i data-lucide="chevron-right"></i>
                        </a>

                    <?php endif; ?>

                </div>

            </div>

        <?php endif; ?>

    </section>

</section>
