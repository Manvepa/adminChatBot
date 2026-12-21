<?php

declare(strict_types=1);

/*
|--------------------------------------------------------------------------
| Detalle de conversación
|--------------------------------------------------------------------------
| Presenta los mensajes registrados de una conversación específica.
|
| Variables recibidas desde ChatController:
| $user
| $sessionId
| $messages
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

// Formatear las fechas de los mensajes.
$formatDate = static function (?string $date): string {
    if (!$date) {
        return 'Fecha no disponible';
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

?>

<section class="dashboard-page-content">

    <!-- Encabezado de la conversación -->
    <section class="dashboard-section">

        <div class="section-heading">

            <div>

                <h3>Detalle de conversación</h3>

                <p>
                    Consulta los mensajes intercambiados
                    entre el usuario y el chatbot.
                </p>

            </div>

            <div>

                <a
                    href="<?= $escape($basePath . '/chat') ?>"
                    class="btn btn-secondary"
                >
                    <i data-lucide="arrow-left"></i>
                    Volver a conversaciones
                </a>

            </div>

        </div>

    </section>

    <!-- Información de la conversación -->
    <section class="dashboard-section">

        <article class="card">

            <div class="card-body">

                <span class="stat-label">
                    Identificador de conversación
                </span>

                <strong>
                    <?= $escape($sessionId) ?>
                </strong>

            </div>

        </article>

    </section>

    <!-- Historial de mensajes -->
    <section class="dashboard-section">

        <div class="section-heading">

            <div>

                <h3>Historial de mensajes</h3>

                <p>
                    Mensajes registrados durante la interacción
                    con el chatbot.
                </p>

            </div>

        </div>

        <?php if ($errorMessage !== ''): ?>

            <div class="alert alert-danger" role="alert">

                <i data-lucide="alert-circle"></i>

                <?= $escape($errorMessage) ?>

            </div>

        <?php elseif (empty($messages)): ?>

            <div class="card">

                <div class="card-body text-center">

                    <i data-lucide="message-square"></i>

                    <h3>No hay mensajes registrados</h3>

                    <p class="text-secondary">
                        Esta conversación todavía no contiene
                        mensajes disponibles para consultar.
                    </p>

                </div>

            </div>

        <?php else: ?>

            <div class="card">

                <div class="card-body">

                    <div class="conversation-history">

                        <?php foreach ($messages as $message): ?>

                            <?php
                            $role = $message['role'] ?? '';

                            $content = $message['content'] ?? '';

                            $isUser = $role === 'user';

                            $messageClass = $isUser
                                ? 'conversation-message-user'
                                : 'conversation-message-assistant';

                            $messageLabel = $isUser
                                ? 'Usuario'
                                : 'Chatbot';
                            ?>

                            <article class="conversation-message <?= $escape($messageClass) ?>">

                                <div class="conversation-message-header">

                                    <strong>
                                        <?= $escape($messageLabel) ?>
                                    </strong>

                                    <small class="text-secondary">
                                        <?= $escape(
                                            $formatDate(
                                                $message['created_at'] ?? null
                                            )
                                        ) ?>
                                    </small>

                                </div>

                                <div class="conversation-message-content">

                                    <?= nl2br($escape($content)) ?>

                                </div>

                            </article>

                        <?php endforeach; ?>

                    </div>

                </div>

            </div>

        <?php endif; ?>

    </section>

</section>
