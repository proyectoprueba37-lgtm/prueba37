document.addEventListener('DOMContentLoaded', () => {
    const layout = document.querySelector('.app-layout');
    const toggle = document.getElementById('sidebarToggle');

    if (toggle && layout) {
        toggle.addEventListener('click', () => {
            layout.classList.toggle('sidebar-open');
        });
    }

    document.querySelectorAll('[data-confirm]').forEach((button) => {
        button.addEventListener('click', (event) => {
            if (!confirm(button.getAttribute('data-confirm') || '¿Confirmar acción?')) {
                event.preventDefault();
            }
        });
    });
});
