
/*
|--------------------------------------------------------------------------
| Navegación del dashboard
|--------------------------------------------------------------------------
| Controla la apertura y cierre del sidebar en dispositivos móviles.
*/

document.addEventListener('DOMContentLoaded', function () {

    const sidebar = document.getElementById('sidebar');
    const sidebarToggle = document.getElementById('sidebarToggle');
    const sidebarOverlay = document.getElementById('sidebarOverlay');

    if (!sidebar || !sidebarToggle || !sidebarOverlay) {
        return;
    }

    // Abre o cierra el menú lateral.
    function toggleSidebar() {

        const isOpen = sidebar.classList.toggle('sidebar-open');

        sidebarOverlay.classList.toggle(
            'sidebar-overlay-visible',
            isOpen
        );

        sidebarToggle.setAttribute(
            'aria-expanded',
            String(isOpen)
        );

        sidebarToggle.setAttribute(
            'aria-label',
            isOpen ? 'Cerrar menú de navegación' : 'Abrir menú de navegación'
        );

    }

    // Cierra el menú.
    function closeSidebar() {

        sidebar.classList.remove('sidebar-open');
        sidebarOverlay.classList.remove('sidebar-overlay-visible');

        sidebarToggle.setAttribute('aria-expanded', 'false');
        sidebarToggle.setAttribute('aria-label', 'Abrir menú de navegación');

    }

    sidebarToggle.addEventListener('click', toggleSidebar);

    sidebarOverlay.addEventListener('click', closeSidebar);

    // Cierra el menú después de seleccionar una opción.
    sidebar.querySelectorAll('.sidebar-link').forEach(function (link) {

        link.addEventListener('click', closeSidebar);

    });

    // Cierra el menú al volver a una pantalla de escritorio.
    window.addEventListener('resize', function () {

        if (window.innerWidth > 768) {
            closeSidebar();
        }

    });

});

// Inicializar los iconos Lucide cuando la biblioteca esté disponible.
document.addEventListener('DOMContentLoaded', function () {

    if (window.lucide) {
        window.lucide.createIcons();
    }

});
