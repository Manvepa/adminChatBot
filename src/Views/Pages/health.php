<?php

declare(strict_types=1);

/*
|--------------------------------------------------------------------------
| Módulo de estado del sistema
|--------------------------------------------------------------------------
| Presenta información técnica de los componentes del chatbot
| mediante los datos recibidos desde HealthController.
|
| Variables:
| $user
| $healthData
| $embeddingData
| $healthError
| $embeddingError
*/

// Escapar los valores antes de mostrarlos en HTML.
$escape = static function ($value): string {
    return htmlspecialchars(
        (string) $value,
        ENT_QUOTES,
        'UTF-8'
    );
};

// Traducir los estados técnicos para mostrarlos al usuario.
$statusLabel = static function ($status): string {
    return match ($status) {
        'ok', 'ready' => 'Operativo',
        'degraded' => 'Degradado',
        'error', 'unavailable' => 'No disponible',
        default => 'No disponible',
    };
};

// Determinar si un componente está operativo.
$isOperational = static function ($status): bool {
    return in_array($status, ['ok', 'ready'], true);
};

// Obtener los componentes de la respuesta general.
$components = $healthData['components'] ?? [];

$api = $components['api'] ?? [];
$database = $components['database'] ?? [];
$pgvector = $database['pgvector'] ?? [];
$tables = $database['tables'] ?? [];
$ollama = $components['ollama'] ?? [];
$embedding = $components['rag_embedding_model'] ?? [];

// Obtener el estado general.
$systemStatus = $healthData['status'] ?? 'unavailable';
$chatbotStatus = $healthData['chatbot']['status'] ?? 'unavailable';

// Obtener la información del modelo de embeddings.
$embeddingModel = $embeddingData['model']
    ?? $embedding['model']
    ?? 'No disponible';

$embeddingDimension = $embeddingData['embedding_dimension']
    ?? $embedding['embedding_dimension']
    ?? 'No disponible';

?>

<section class="dashboard-page-content">

    <!-- Encabezado del módulo -->
    <section class="dashboard-section">

        <div class="section-heading">

            <div>
                <h3>Estado del sistema</h3>

                <p>
                    Consulta el estado de los servicios y componentes
                    que permiten el funcionamiento del chatbot.
                </p>
            </div>

        </div>

    </section>

    <!-- Estado general -->
    <section class="dashboard-section">

        <article class="stat-card">

            <div class="stat-icon stat-icon-system">
                <i data-lucide="activity"></i>
            </div>

            <div class="stat-information">

                <span class="stat-label">
                    Estado general del sistema
                </span>

                <strong class="stat-value">
                    <?= $escape($statusLabel($systemStatus)) ?>
                </strong>

                <span class="stat-description">
                    Chatbot:
                    <?= $escape($statusLabel($chatbotStatus)) ?>
                </span>

            </div>

        </article>

    </section>

    <!-- Estado de los componentes -->
    <section class="dashboard-section">

        <div class="section-heading">

            <div>
                <h3>Componentes del sistema</h3>

                <p>
                    Información de los servicios que integran
                    la infraestructura del chatbot.
                </p>
            </div>

        </div>

        <div class="dashboard-stats">

            <!-- API FastAPI -->
            <article class="stat-card">

                <div class="stat-icon stat-icon-system">
                    <i data-lucide="server"></i>
                </div>

                <div class="stat-information">

                    <span class="stat-label">API FastAPI</span>

                    <strong class="stat-value">
                        <?= $escape(
                            $statusLabel($api['status'] ?? null)
                        ) ?>
                    </strong>

                    <span class="stat-description">
                        Servicio de comunicación del backend
                    </span>

                </div>

            </article>

            <!-- PostgreSQL y pgvector -->
            <article class="stat-card">

                <div class="stat-icon stat-icon-documents">
                    <i data-lucide="database"></i>
                </div>

                <div class="stat-information">

                    <span class="stat-label">PostgreSQL</span>

                    <strong class="stat-value">
                        <?= $escape(
                            $statusLabel($database['status'] ?? null)
                        ) ?>
                    </strong>

                    <span class="stat-description">
                        Base de datos:
                        <?= $escape($database['database'] ?? 'No disponible') ?>
                    </span>

                    <span class="stat-description">
                        pgvector:
                        <?= !empty($pgvector['enabled'])
                            ? 'Habilitado'
                            : 'No disponible' ?>
                    </span>

                    <span class="stat-description">
                        Versión:
                        <?= $escape($pgvector['version'] ?? 'No disponible') ?>
                    </span>

                </div>

            </article>

            <!-- Ollama -->
            <article class="stat-card">

                <div class="stat-icon stat-icon-users">
                    <i data-lucide="brain-circuit"></i>
                </div>

                <div class="stat-information">

                    <span class="stat-label">Ollama</span>

                    <strong class="stat-value">
                        <?= !empty($ollama['running'])
                            ? 'Activo'
                            : 'No disponible' ?>
                    </strong>

                    <span class="stat-description">
                        Modelo:
                        <?= $escape($ollama['model'] ?? 'No disponible') ?>
                    </span>

                    <span class="stat-description">
                        Modelo disponible:
                        <?= !empty($ollama['model_available'])
                            ? 'Sí'
                            : 'No' ?>
                    </span>

                </div>

            </article>

            <!-- Modelo de embeddings -->
            <article class="stat-card">

                <div class="stat-icon stat-icon-system">
                    <i data-lucide="layers"></i>
                </div>

                <div class="stat-information">

                    <span class="stat-label">
                        Modelo de embeddings
                    </span>

                    <strong class="stat-value">
                        <?= $escape(
                            $statusLabel($embedding['status'] ?? null)
                        ) ?>
                    </strong>

                    <span class="stat-description">
                        Modelo:
                        <?= $escape($embeddingModel) ?>
                    </span>

                    <span class="stat-description">
                        Dimensión:
                        <?= $escape($embeddingDimension) ?>
                    </span>

                </div>

            </article>

        </div>

    </section>


    <!-- Información de la infraestructura -->
    <section class="dashboard-section">

        <div class="section-heading">
            <div>
                <h3>Información de la infraestructura</h3>

                <p>
                    Consulta la disponibilidad de las tablas
                    y recursos registrados en PostgreSQL.
                </p>
            </div>
        </div>

        <?php if ($healthError !== ''): ?>

            <div class="alert alert-danger" role="alert">
                <i data-lucide="alert-circle"></i>
                <?= $escape($healthError) ?>
            </div>

        <?php else: ?>

            <article class="infrastructure-card">

                <!-- Encabezado -->
                <div class="infrastructure-header">

                    <div class="infrastructure-heading">

                        <div class="infrastructure-icon">
                            <i data-lucide="database"></i>
                        </div>

                        <div>
                            <h4>Tablas de PostgreSQL</h4>

                            <p>
                                Recursos registrados en la base de datos.
                            </p>
                        </div>

                    </div>

                    <span class="infrastructure-badge">
                        <span class="infrastructure-status-indicator"></span>
                        Conectado
                    </span>

                </div>

                <!-- Listado de tablas -->
                <div class="infrastructure-tables">

                    <?php foreach ($tables as $tableName => $available): ?>

                        <div class="infrastructure-table">

                            <div class="infrastructure-table-icon">
                                <i data-lucide="table-2"></i>
                            </div>

                            <div class="infrastructure-table-info">

                                <strong>
                                    <?= $escape($tableName) ?>
                                </strong>

                                <span>
                                    Tabla de PostgreSQL
                                </span>

                            </div>

                            <span class="infrastructure-table-status
                            <?= $available ? 'is-available' : 'is-unavailable' ?>">

                                <i data-lucide="<?= $available
                                    ? 'check-circle'
                                    : 'alert-circle' ?>"></i>

                                <?= $available
                                    ? 'Disponible'
                                    : 'No disponible' ?>

                            </span>

                        </div>

                    <?php endforeach; ?>

                </div>

            </article>

        <?php endif; ?>

        <?php if ($embeddingError !== ''): ?>

            <div class="alert alert-danger" role="alert">
                <i data-lucide="alert-circle"></i>
                <?= $escape($embeddingError) ?>
            </div>

        <?php endif; ?>

    </section>

</section>