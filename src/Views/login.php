<?php

declare(strict_types=1);

/*
|--------------------------------------------------------------------------
| Vista de inicio de sesión
|--------------------------------------------------------------------------
| Esta vista presenta el formulario de autenticación.
| La validación de credenciales se realizará posteriormente desde
| el controlador utilizando AuthService y FastAPI.
*/

$errorMessage = $errorMessage ?? '';
?>

<div class="login-page">

    <div class="login-card">


        <div class="login-brand">

            <div class="login-brand-info">

                <div class="login-logo">IA</div>

                <div>
                    <h1>Panel Administrativo</h1>
                    <p>Chatbot con Inteligencia Artificial</p>
                </div>

            </div>

            <button type="button" class="btn btn-secondary login-theme-toggle" data-theme-toggle
                aria-label="Cambiar tema" aria-pressed="false">
                <span data-theme-icon aria-hidden="true">☾</span>
                <span class="login-theme-label">Tema</span>
            </button>

        </div>


        <div class="login-content">

            <h2>Bienvenido</h2>

            <p class="login-description">
                Ingresa tus credenciales para acceder al panel administrativo.
            </p>

            <?php if ($errorMessage !== ''): ?>
                <div class="alert alert-danger" role="alert">
                    <?= htmlspecialchars($errorMessage, ENT_QUOTES, 'UTF-8') ?>
                </div>
            <?php endif; ?>

            <form action="index.php" method="POST">

                <input type="hidden" name="action" value="login">

                <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($csrfToken, ENT_QUOTES, 'UTF-8') ?>">

                <div class="form-group">
                    <label for="username" class="form-label">
                        Nombre de usuario
                    </label>

                    <input type="text" id="username" name="username" class="form-control"
                        placeholder="Ingresa tu usuario" autocomplete="username" maxlength="64" required>
                </div>

                <div class="form-group">
                    <label for="password" class="form-label">
                        Contraseña
                    </label>

                    <div class="login-password-wrapper">
                        <input type="password" id="password" name="password" class="form-control"
                            placeholder="Ingresa tu contraseña" autocomplete="current-password" required>

                        <button type="button" class="login-password-toggle" id="togglePassword"
                            aria-label="Mostrar contraseña">
                            Mostrar
                        </button>
                    </div>
                </div>

                <button type="submit" class="btn btn-primary login-submit">
                    Iniciar sesión
                </button>

            </form>

        </div>

        <div class="login-footer">
            <p>Panel Administrativo Chatbot con IA</p>
            <small>Sistema de diseño institucional</small>
        </div>

    </div>

</div>

<script>
    document.addEventListener('DOMContentLoaded', function () {

        const passwordInput = document.getElementById('password');
        const toggleButton = document.getElementById('togglePassword');

        toggleButton.addEventListener('click', function () {

            const isPassword = passwordInput.type === 'password';

            passwordInput.type = isPassword ? 'text' : 'password';

            toggleButton.textContent = isPassword ? 'Ocultar' : 'Mostrar';

            toggleButton.setAttribute(
                'aria-label',
                isPassword ? 'Ocultar contraseña' : 'Mostrar contraseña'
            );

        });

    });
</script>