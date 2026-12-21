<?php

declare(strict_types=1);

/*
|--------------------------------------------------------------------------
| Módulo de consulta de conversaciones
|--------------------------------------------------------------------------
| Presenta el historial de conversaciones registradas por el chatbot.
|
| Variables recibidas desde ChatController:
| $user
| $conversations
| $totalConversations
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

// Formatear las fechas de las conversaciones.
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

// Construir la URL base de la aplicación.
$basePath = rtrim(
    (string) config('app.base_path', ''),
    '/'
);

?>

<section class="dashboard-page-content">

    <!-- Encabezado del módulo -->
    <section class="dashboard-section">

        <div class="section-heading">

            <div>
                <h3>Historial de conversaciones</h3>

                <p>
                    Consulta las conversaciones realizadas por los
                    usuarios a través del chatbot y revisa sus mensajes.
                </p>
            </div>

        </div>

    </section>

    <!-- Resumen de conversaciones -->
    <section class="dashboard-section">

        <article class="stat-card">

            <div class="stat-icon stat-icon-documents">
                <i data-lucide="messages-square"></i>
            </div>

            <div class="stat-information">

                <span class="stat-label">
                    Conversaciones registradas
                </span>

                <strong class="stat-value">
                    <?= $escape($totalConversations) ?>
                </strong>

                <span class="stat-description">
                    Total de conversaciones almacenadas
                </span>

            </div>

        </article>

    </section>

    <!-- Listado de conversaciones -->
    <section class="dashboard-section">

        <div class="section-heading">

            <div>
                <h3>Conversaciones registradas</h3>

                <p>
                    Selecciona una conversación para consultar
                    los mensajes que contiene.
                </p>
            </div>

        </div>

        <?php if ($errorMessage !== ''): ?>

            <div class="alert alert-danger" role="alert">

                <i data-lucide="alert-circle"></i>

                <?= $escape($errorMessage) ?>

            </div>

        <?php elseif (empty($conversations)): ?>

            <div class="card">

                <div class="card-body text-center">

                    <i data-lucide="messages-square"></i>

                    <h3>No hay conversaciones registradas</h3>

                    <p class="text-secondary">
                        Cuando los usuarios interactúen con el chatbot,
                        sus conversaciones aparecerán en este espacio.
                    </p>

                </div>

            </div>

        <?php else: ?>

            <div class="table-container">

                <table class="table">

                    <thead>

                        <tr>
                            <th>Identificador</th>
                            <th>Fecha de creación</th>
                            <th>Última actividad</th>
                            <th>Último mensaje</th>
                            <th>Acciones</th>
                        </tr>

                    </thead>

                    <tbody>

                        <?php foreach ($conversations as $conversation): ?>

                            <?php
                            $sessionId = $conversation['session_id'] ?? '';

                            $lastMessage = $conversation['last_message'] ?? '';
                            ?>

                            <tr>

                                <td>
                                    <small>
                                        <?= $escape($sessionId) ?>
                                    </small>
                                </td>

                                <td>
                                    <?= $escape(
                                        $formatDate(
                                            $conversation['created_at'] ?? null
                                        )
                                    ) ?>
                                </td>

                                <td>
                                    <?= $escape(
                                        $formatDate(
                                            $conversation['updated_at'] ?? null
                                        )
                                    ) ?>
                                </td>

                                <td>
                                    <?= $escape($lastMessage !== ''
                                        ? $lastMessage
                                        : 'Sin mensajes disponibles'
                                    ) ?>
                                </td>

                                <td>

                                    <?php if ($sessionId !== ''): ?>

                                        <a
                                            href="<?= $escape(
                                                $basePath
                                                . '/chat/messages?session_id='
                                                . rawurlencode($sessionId)
                                            ) ?>"
                                            class="btn btn-primary"
                                            title="Consultar mensajes"
                                            aria-label="Consultar mensajes"
                                        >
                                            <i data-lucide="eye"></i>
                                            Ver mensajes
                                        </a>

                                    <?php endif; ?>

                                </td>

                            </tr>

                        <?php endforeach; ?>

                    </tbody>

                </table>

            </div>

        <?php endif; ?>

    </section>

</section>
