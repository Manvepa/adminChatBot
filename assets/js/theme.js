/* =========================================================
   GESTOR DE TEMAS - PANEL ADMINISTRATIVO CHATBOT
   ========================================================= */

(() => {

    'use strict';

    /* -----------------------------------------------------
       1. CONFIGURACIÓN
       ----------------------------------------------------- */

    // Nombre utilizado para guardar la preferencia del tema.
    const STORAGE_KEY = 'adminChatBot_theme';

    // Temas disponibles.
    const THEMES = {
        LIGHT: 'light',
        DARK: 'dark'
    };


    /* -----------------------------------------------------
       2. DETECTAR EL TEMA DEL SISTEMA OPERATIVO
       ----------------------------------------------------- */

    /**
     * Obtiene el tema configurado en el sistema operativo.
     *
     * Si el usuario tiene activado el modo oscuro en Windows,
     * el panel utilizará inicialmente ese mismo tema.
     */
    function getSystemTheme() {

        const prefersDark = window.matchMedia &&
            window.matchMedia('(prefers-color-scheme: dark)').matches;

        return prefersDark ? THEMES.DARK : THEMES.LIGHT;
    }


    /* -----------------------------------------------------
       3. OBTENER LA PREFERENCIA GUARDADA
       ----------------------------------------------------- */

    /**
     * Recupera el tema elegido anteriormente por el usuario.
     *
     * Si no existe una preferencia guardada o no se puede
     * acceder a localStorage, utiliza el tema del sistema.
     */
    function getSavedTheme() {

        try {

            const savedTheme = localStorage.getItem(STORAGE_KEY);

            if (
                savedTheme === THEMES.LIGHT ||
                savedTheme === THEMES.DARK
            ) {
                return savedTheme;
            }

        } catch (error) {

            console.warn(
                'No fue posible recuperar la preferencia del tema.'
            );
        }

        return getSystemTheme();
    }


    /* -----------------------------------------------------
       4. ACTUALIZAR LOS CONTROLES VISUALES
       ----------------------------------------------------- */

    /**
     * Actualiza los botones encargados de cambiar el tema.
     *
     * Se utiliza el atributo data-theme-toggle para identificar
     * estos controles en el HTML.
     */
    function updateThemeControls(theme) {

        const buttons = document.querySelectorAll('[data-theme-toggle]');

        buttons.forEach((button) => {

            const isDark = theme === THEMES.DARK;

            // Indica si el modo oscuro está activo.
            button.setAttribute('aria-pressed', String(isDark));

            // Actualiza la descripción accesible.
            button.setAttribute(
                'aria-label',
                isDark
                    ? 'Cambiar al tema claro'
                    : 'Cambiar al tema oscuro'
            );

            button.setAttribute(
                'title',
                isDark
                    ? 'Cambiar al tema claro'
                    : 'Cambiar al tema oscuro'
            );

            // Actualiza el símbolo del botón si existe.
            const icon = button.querySelector('[data-theme-icon]');

            if (icon) {

                icon.textContent = isDark ? '☀' : '☾';
            }
        });
    }


    /* -----------------------------------------------------
       5. APLICAR EL TEMA
       ----------------------------------------------------- */

    /**
     * Aplica el tema seleccionado a toda la aplicación.
     *
     * El atributo data-theme se coloca sobre el elemento HTML
     * para que las variables CSS correspondientes se actualicen.
     *
     * @param {string} theme Tema que se desea aplicar.
     * @param {boolean} save Indica si se guarda la preferencia.
     */
    function applyTheme(theme, save = true) {

        // Validar el tema recibido.
        if (
            theme !== THEMES.LIGHT &&
            theme !== THEMES.DARK
        ) {
            return;
        }

        // Aplicar el tema al documento.
        document.documentElement.setAttribute('data-theme', theme);

        // Actualizar el atributo de accesibilidad del documento.
        document.documentElement.style.colorScheme = theme;

        // Guardar la preferencia cuando corresponda.
        if (save) {

            try {

                localStorage.setItem(STORAGE_KEY, theme);

            } catch (error) {

                console.warn(
                    'No fue posible guardar la preferencia del tema.'
                );
            }
        }

        // Actualizar los controles visuales.
        updateThemeControls(theme);
    }


    /* -----------------------------------------------------
       6. CAMBIAR ENTRE TEMA CLARO Y OSCURO
       ----------------------------------------------------- */

    /**
     * Alterna entre los temas disponibles.
     */
    function toggleTheme() {

        const currentTheme = document.documentElement.getAttribute(
            'data-theme'
        ) || THEMES.LIGHT;

        const newTheme = currentTheme === THEMES.LIGHT
            ? THEMES.DARK
            : THEMES.LIGHT;

        applyTheme(newTheme);
    }


    /* -----------------------------------------------------
       7. ESCUCHAR LOS BOTONES DE CAMBIO DE TEMA
       ----------------------------------------------------- */

    /**
     * Detecta los clics en cualquier elemento que tenga
     * el atributo data-theme-toggle.
     *
     * Utiliza delegación de eventos para permitir que
     * los controles se agreguen posteriormente al HTML.
     */
    function registerThemeEvents() {

        document.addEventListener('click', (event) => {

            const button = event.target.closest('[data-theme-toggle]');

            if (!button) {
                return;
            }

            toggleTheme();
        });
    }


    /* -----------------------------------------------------
       8. SINCRONIZAR EL TEMA ENTRE PESTAÑAS
       ----------------------------------------------------- */

    /**
     * Si el usuario cambia el tema en otra pestaña del navegador,
     * actualiza también el tema de esta pestaña.
     */
    function registerStorageEvents() {

        window.addEventListener('storage', (event) => {

            if (event.key !== STORAGE_KEY) {
                return;
            }

            if (
                event.newValue === THEMES.LIGHT ||
                event.newValue === THEMES.DARK
            ) {
                applyTheme(event.newValue, false);
            }
        });
    }


    /* -----------------------------------------------------
       9. INICIALIZAR EL GESTOR DE TEMAS
       ----------------------------------------------------- */

    /**
     * Configura el tema inicial y registra los eventos.
     */
    function initializeTheme() {

        const initialTheme = getSavedTheme();

        applyTheme(initialTheme, false);

        registerThemeEvents();

        registerStorageEvents();
    }


    /* -----------------------------------------------------
       10. EXPONER FUNCIONES PARA OTROS COMPONENTES
       ----------------------------------------------------- */

    // Permite cambiar el tema desde otros componentes
    // sin duplicar la lógica de este archivo.
    window.ThemeManager = {
        applyTheme,
        toggleTheme,
        getSavedTheme
    };


    /* -----------------------------------------------------
       11. EJECUTAR INICIALIZACIÓN
       ----------------------------------------------------- */

    if (document.readyState === 'loading') {

        document.addEventListener(
            'DOMContentLoaded',
            initializeTheme,
            { once: true }
        );

    } else {

        initializeTheme();
    }

})();
