<?php

declare(strict_types=1);

/*
|--------------------------------------------------------------------------
| Módulo de gestión de documentos
|--------------------------------------------------------------------------
| Presenta los documentos registrados en el sistema.
|
| Variables recibidas desde DocumentController:
| $user
| $documents
| $totalDocuments
| $errorMessage
*/

// Escapar los valores antes de mostrarlos en HTML.
$escape = static function ($value): string {
    return htmlspecialchars(
        (string) $value,
        ENT_QUOTES,
        'UTF-8'
    );
};

// Formatear el tamaño del archivo.
$formatFileSize = static function (int $bytes): string {
    if ($bytes >= 1024 * 1024) {
        return number_format($bytes / 1048576, 2) . ' MB';
    }

    if ($bytes >= 1024) {
        return number_format($bytes / 1024, 2) . ' KB';
    }

    return $bytes . ' bytes';
};

// Formatear la fecha de registro.
$formatDate = static function (?string $date): string {
    if (!$date) {
        return 'No disponible';
    }

    try {
        $dateTime = new DateTimeImmutable($date);

        return $dateTime->format('d/m/Y H:i');

    } catch (Exception $exception) {
        return 'Fecha no disponible';
    }
};

?>

<section class="dashboard-page-content">

    <!-- Encabezado del módulo -->
    <section class="dashboard-section">

        <div class="section-heading">

            <div>
                <h3>Gestión de documentos</h3>

                <p>
                    Consulta y administra los documentos utilizados
                    por el chatbot para responder consultas.
                </p>
            </div>

        </div>

    </section>

    <!-- Resumen de documentos -->
    <section class="dashboard-section">

        <article class="stat-card">

            <div class="stat-icon stat-icon-documents">
                <i data-lucide="files"></i>
            </div>

            <div class="stat-information">

                <span class="stat-label">
                    Documentos registrados
                </span>

                <strong class="stat-value">
                    <?= $escape($totalDocuments) ?>
                </strong>

                <span class="stat-description">
                    Total de documentos disponibles
                </span>

            </div>

        </article>

    </section>

    <!-- Listado de documentos -->
    <section class="dashboard-section">

        <div class="section-heading">

            <div>
                <h3>Documentos registrados</h3>

                <p>
                    Consulta la información de los documentos almacenados.
                </p>
            </div>

        </div>

        <?php if ($errorMessage !== ''): ?>

            <div class="alert alert-danger" role="alert">

                <i data-lucide="alert-circle"></i>

                <?= $escape($errorMessage) ?>

            </div>

        <?php elseif (empty($documents)): ?>

            <div class="card">

                <div class="card-body text-center">

                    <i data-lucide="folder-open"></i>

                    <h3>No hay documentos registrados</h3>

                    <p class="text-secondary">
                        Cuando se carguen documentos, aparecerán
                        en este espacio.
                    </p>

                </div>

            </div>

        <?php else: ?>

            <div class="table-container">

                <table class="table">

                    <thead>

                        <tr>
                            <th>Documento</th>
                            <th>Formato</th>
                            <th>Tamaño</th>
                            <th>Fragmentos</th>
                            <th>Fecha de registro</th>
                        </tr>

                    </thead>

                    <tbody>

                        <?php foreach ($documents as $document): ?>

                            <?php
                            $filename = $document['filename'] ?? '';
                            $sourceLabel = $document['source_label'] ?? '';
                            $extension = strtoupper(
                                pathinfo($filename, PATHINFO_EXTENSION)
                            );
                            ?>

                            <tr>

                                <td>

                                    <strong>
                                        <?= $escape(
                                            $sourceLabel !== ''
                                                ? $sourceLabel
                                                : $filename
                                        ) ?>
                                    </strong>

                                    <br>

                                    <small class="text-secondary">
                                        <?= $escape($filename) ?>
                                    </small>

                                </td>

                                <td>
                                    <span class="badge badge-info">
                                        <?= $escape($extension) ?>
                                    </span>
                                </td>

                                <td>
                                    <?= $escape(
                                        $formatFileSize(
                                            (int) ($document['size_bytes'] ?? 0)
                                        )
                                    ) ?>
                                </td>

                                <td>
                                    <?= $escape(
                                        $document['chunks_count'] ?? 0
                                    ) ?>
                                </td>

                                <td>
                                    <?= $escape(
                                        $formatDate(
                                            $document['created_at'] ?? null
                                        )
                                    ) ?>
                                </td>

                            </tr>

                        <?php endforeach; ?>

                    </tbody>

                </table>

            </div>

        <?php endif; ?>

    </section>

</section>
