<?php

declare(strict_types=1);

/*
|--------------------------------------------------------------------------
| Módulo de gestión de usuarios
|--------------------------------------------------------------------------
| Presenta los usuarios registrados y permite administrarlos.
|
| Variables recibidas desde UserController:
| $user
| $users
| $totalUsers
| $errorMessage
| $csrfToken
*/

// Recuperar el mensaje temporal de una operación anterior.
$flashMessage = $_SESSION['user_flash'] ?? null;

// Eliminar el mensaje después de recuperarlo.
unset($_SESSION['user_flash']);

// Escapar los valores antes de mostrarlos en HTML.
$escape = static function ($value): string {
    return htmlspecialchars(
        (string) $value,
        ENT_QUOTES,
        'UTF-8'
    );
};

// Formatear la fecha de creación de una cuenta.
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

// Obtener el identificador del administrador autenticado.
$currentUserId = (int) ($user['id'] ?? 0);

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
                <h3>Gestión de usuarios</h3>

                <p>
                    Consulta, crea y administra las cuentas
                    de acceso al panel administrativo.
                </p>
            </div>

        </div>

    </section>

    <!-- Resumen de usuarios -->
    <section class="dashboard-section">

        <article class="stat-card">

            <div class="stat-icon stat-icon-documents">
                <i data-lucide="users"></i>
            </div>

            <div class="stat-information">

                <span class="stat-label">
                    Usuarios registrados
                </span>

                <strong class="stat-value">
                    <?= $escape($totalUsers) ?>
                </strong>

                <span class="stat-description">
                    Total de cuentas registradas en el sistema
                </span>

            </div>

        </article>

    </section>

    <!-- Formulario para crear usuarios -->
    <section class="dashboard-section">

        <div class="section-heading">

            <div>
                <h3>Crear usuario</h3>

                <p>
                    Registra una nueva cuenta y asigna
                    el rol correspondiente.
                </p>
            </div>

        </div>

        <div class="card">

            <div class="card-body">

                <form
                    method="POST"
                    action="<?= $escape($basePath . '/users/create') ?>"
                >

                    <!-- Token de protección CSRF. -->
                    <input
                        type="hidden"
                        name="csrf_token"
                        value="<?= $escape($csrfToken) ?>"
                    >

                    <!-- Nombre de usuario. -->
                    <div class="form-group">

                        <label for="username">
                            Nombre de usuario
                        </label>

                        <input
                            type="text"
                            id="username"
                            name="username"
                            class="form-control"
                            minlength="3"
                            maxlength="64"
                            autocomplete="off"
                            placeholder="Ej. operador01"
                            required
                        >

                        <small class="text-secondary">
                            Debe contener entre 3 y 64 caracteres.
                        </small>

                    </div>

                    <!-- Contraseña. -->
                    <div class="form-group">

                        <label for="password">
                            Contraseña
                        </label>

                        <input
                            type="password"
                            id="password"
                            name="password"
                            class="form-control"
                            minlength="12"
                            maxlength="128"
                            autocomplete="new-password"
                            placeholder="Ingresa una contraseña segura"
                            required
                        >

                        <small class="text-secondary">
                            Debe contener entre 12 y 128 caracteres.
                        </small>

                    </div>

                    <!-- Rol del usuario. -->
                    <div class="form-group">

                        <label for="role">
                            Rol del usuario
                        </label>

                        <select
                            id="role"
                            name="role"
                            class="form-control"
                            required
                        >

                            <option value="uploader" selected>
                                Uploader - Carga de documentos
                            </option>

                            <option value="admin">
                                Administrador - Gestión completa
                            </option>

                        </select>

                        <small class="text-secondary">
                            El rol determina los permisos que tendrá
                            la cuenta dentro del panel.
                        </small>

                    </div>

                    <button
                        type="submit"
                        class="btn btn-primary"
                    >
                        <i data-lucide="user-plus"></i>
                        Crear usuario
                    </button>

                </form>

            </div>

        </div>

    </section>

    <!-- Listado de usuarios -->
    <section class="dashboard-section">

        <div class="section-heading">

            <div>
                <h3>Usuarios registrados</h3>

                <p>
                    Consulta las cuentas y administra
                    su estado de acceso.
                </p>
            </div>

        </div>

        <!-- Mensajes temporales de operaciones. -->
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

            <div
                class="alert <?= $escape($alertClass) ?>"
                role="alert"
            >

                <i data-lucide="<?= $escape($alertIcon) ?>"></i>

                <?= $escape($flashText) ?>

            </div>

        <?php endif; ?>

        <!-- Error al consultar los usuarios. -->
        <?php if ($errorMessage !== ''): ?>

            <div class="alert alert-danger" role="alert">

                <i data-lucide="alert-circle"></i>

                <?= $escape($errorMessage) ?>

            </div>

        <?php elseif (empty($users)): ?>

            <!-- Estado vacío. -->
            <div class="card">

                <div class="card-body text-center">

                    <i data-lucide="users"></i>

                    <h3>No hay usuarios registrados</h3>

                    <p class="text-secondary">
                        Cuando se creen nuevas cuentas,
                        aparecerán en este espacio.
                    </p>

                </div>

            </div>

        <?php else: ?>

            <!-- Tabla de usuarios. -->
            <div class="table-container">

                <table class="table">

                    <thead>

                        <tr>

                            <th>Usuario</th>
                            <th>Rol</th>
                            <th>Estado</th>
                            <th>Fecha de creación</th>
                            <th>Acciones</th>

                        </tr>

                    </thead>

                    <tbody>

                        <?php foreach ($users as $registeredUser): ?>

                            <?php

                            $userId = (int) ($registeredUser['id'] ?? 0);

                            $username = $registeredUser['username'] ?? '';

                            $role = $registeredUser['role'] ?? '';

                            $isActive = (bool) (
                                $registeredUser['is_active'] ?? false
                            );

                            $createdAt = $registeredUser['created_at'] ?? null;

                            $isCurrentUser = $userId === $currentUserId;

                            $roleLabel = match ($role) {
                                'admin' => 'Administrador',
                                'uploader' => 'Uploader',
                                default => 'No definido',
                            };

                            ?>

                            <tr>

                                <!-- Información del usuario. -->
                                <td>

                                    <strong>
                                        <?= $escape($username) ?>
                                    </strong>

                                    <?php if ($isCurrentUser): ?>

                                        <br>

                                        <small class="text-secondary">
                                            Tu cuenta
                                        </small>

                                    <?php endif; ?>

                                </td>

                                <!-- Rol. -->
                                <td>

                                    <span class="badge badge-info">
                                        <?= $escape($roleLabel) ?>
                                    </span>

                                </td>

                                <!-- Estado de la cuenta. -->
                                <td>

                                    <?php if ($isActive): ?>

                                        <span class="badge badge-success">
                                            Activo
                                        </span>

                                    <?php else: ?>

                                        <span class="badge badge-danger">
                                            Inactivo
                                        </span>

                                    <?php endif; ?>

                                </td>

                                <!-- Fecha de creación. -->
                                <td>

                                    <?= $escape(
                                        $formatDate($createdAt)
                                    ) ?>

                                </td>

                                <!-- Acciones. -->
                                <td>

                                    <?php if ($isCurrentUser): ?>

                                        <span class="text-secondary">
                                            Cuenta actual
                                        </span>

                                    <?php else: ?>

                                        <form
                                            method="POST"
                                            action="<?= $escape(
                                                $basePath . '/users/toggle-active'
                                            ) ?>"
                                            onsubmit="return confirm('¿Estás seguro de que deseas <?= $isActive ? 'desactivar' : 'activar' ?> esta cuenta?');"
                                        >

                                            <!-- Token de protección CSRF. -->
                                            <input
                                                type="hidden"
                                                name="csrf_token"
                                                value="<?= $escape($csrfToken) ?>"
                                            >

                                            <!-- Identificador del usuario. -->
                                            <input
                                                type="hidden"
                                                name="user_id"
                                                value="<?= $escape($userId) ?>"
                                            >

                                            <!-- Nuevo estado de la cuenta. -->
                                            <input
                                                type="hidden"
                                                name="is_active"
                                                value="<?= $isActive ? '0' : '1' ?>"
                                            >

                                            <?php if ($isActive): ?>

                                                <button
                                                    type="submit"
                                                    class="btn btn-danger"
                                                    title="Desactivar usuario"
                                                    aria-label="Desactivar usuario"
                                                >

                                                    <i data-lucide="user-x"></i>

                                                </button>

                                            <?php else: ?>

                                                <button
                                                    type="submit"
                                                    class="btn btn-primary"
                                                    title="Activar usuario"
                                                    aria-label="Activar usuario"
                                                >

                                                    <i data-lucide="user-check"></i>

                                                </button>

                                            <?php endif; ?>

                                        </form>

                                    <?php endif; ?>

                                </td>

                            </tr>

                        <?php endforeach; ?>

                    </tbody>

                </table>

            </div>

            <small class="text-secondary">
                Mostrando <?= $escape(count($users)) ?>
                de <?= $escape($totalUsers) ?> usuarios registrados.
            </small>

        <?php endif; ?>

    </section>

</section>
