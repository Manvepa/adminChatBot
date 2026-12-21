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

// Determinar si el usuario autenticado es administrador.
$isAdmin = ($user['role'] ?? '') === 'admin';

// Recuperar el mensaje temporal de una operación anterior.
$flashMessage = $_SESSION['document_flash'] ?? null;

// Eliminar el mensaje de la sesión después de recuperarlo.
unset($_SESSION['document_flash']);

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


    <!-- Formulario para cargar documentos -->
    <section class="dashboard-section">

        <div class="section-heading">
            <div>
                <h3>Cargar documento</h3>

                <p>
                    Selecciona un documento para incorporarlo a la
                    base de conocimiento del chatbot.
                </p>
            </div>
        </div>

        <div class="card">
            <div class="card-body">

                <form method="POST" action="<?= $escape(
                    rtrim((string) config('app.base_path', ''), '/') . '/documents/upload'
                ) ?>" enctype="multipart/form-data">

                    <!-- Token de protección CSRF. -->
                    <input type="hidden" name="csrf_token" value="<?= $escape($csrfToken) ?>">

                    <div class="form-group">

                        <label for="source_label">
                            Nombre o descripción del documento
                        </label>

                        <input type="text" id="source_label" name="source_label" class="form-control" maxlength="100"
                            placeholder="Ej. Manual de procedimientos" required>

                        <small class="text-secondary">
                            Utiliza un nombre que permita identificar
                            fácilmente el contenido del documento.
                        </small>

                    </div>

                    <div class="form-group">

                        <label for="document_file">
                            Seleccionar archivo
                        </label>

                        <input type="file" id="document_file" name="file" class="form-control"
                            accept=".txt,.md,.pdf,.docx" required>

                        <small class="text-secondary">
                            Formatos permitidos: TXT, MD, PDF y DOCX.
                            Tamaño máximo: 50 MB.
                        </small>

                    </div>

                    <button type="submit" class="btn btn-primary">
                        <i data-lucide="upload"></i>
                        Subir documento
                    </button>

                </form>

            </div>
        </div>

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


        <?php if (is_array($flashMessage)): ?>

            <?php
            $flashType = $flashMessage['type'] ?? 'error';
            $flashText = $flashMessage['message'] ?? '';

            $alertClass = $flashType === 'success'
                ? 'alert-success'
                : 'alert-danger';

            $alertIcon = $flashType === 'success'
                ? 'check-circle'
                : 'alert-circle';
            ?>

            <div class="alert <?= $escape($alertClass) ?>" role="alert">

                <i data-lucide="<?= $escape($alertIcon) ?>"></i>

                <?= $escape($flashText) ?>

            </div>

        <?php endif; ?>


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
                            <?php if ($isAdmin): ?>
                                <th>Acciones</th>
                            <?php endif; ?>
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


                                <?php if ($isAdmin): ?>

                                    <td>
                                        <form method="POST" action="<?= $escape(
                                            rtrim((string) config('app.base_path', ''), '/') . '/documents/delete'
                                        ) ?>"
                                            onsubmit="return confirm('¿Estás seguro de que deseas eliminar este documento? Esta acción no se puede deshacer.');">

                                            <!-- Token de protección CSRF. -->
                                            <input type="hidden" name="csrf_token" value="<?= $escape($csrfToken) ?>">

                                            <!-- Identificador del documento que se eliminará. -->
                                            <input type="hidden" name="document_id"
                                                value="<?= $escape($document['document_id'] ?? '') ?>">

                                            <button type="submit" class="btn btn-danger" title="Eliminar documento"
                                                aria-label="Eliminar documento">
                                                <i data-lucide="trash-2"></i>
                                            </button>

                                        </form>
                                    </td>

                                <?php endif; ?>

                            </tr>

                        <?php endforeach; ?>

                    </tbody>

                </table>

            </div>

        <?php endif; ?>

    </section>

</section>