// Alva Resto lightweight client interactions (no framework dependencies)
document.addEventListener('DOMContentLoaded', () => {
    const navToggle = document.getElementById('mobile-nav-toggle');
    const navMenu = document.getElementById('mobile-nav-menu');

    if (navToggle && navMenu) {
        const setExpanded = (expanded) => {
            navToggle.setAttribute('aria-expanded', expanded ? 'true' : 'false');
            navMenu.classList.toggle('hidden', !expanded);
        };

        navToggle.addEventListener('click', () => {
            const isExpanded = navToggle.getAttribute('aria-expanded') === 'true';
            setExpanded(!isExpanded);
        });

        document.addEventListener('keydown', (event) => {
            if (event.key === 'Escape' && navToggle.getAttribute('aria-expanded') === 'true') {
                setExpanded(false);
                navToggle.focus();
            }
        });
    }

    document.querySelectorAll('[data-dismiss-flash]').forEach((btn) => {
        btn.addEventListener('click', () => {
            const alertBox = btn.closest('[data-flash-item]');
            if (alertBox) {
                alertBox.remove();
                const nextDismiss = document.querySelector('[data-dismiss-flash]');
                (nextDismiss || document.getElementById('main-content'))?.focus();
            }
        });
    });
});
