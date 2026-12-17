(() => {
    const root = document.documentElement;
    const storageKey = 'erat-theme';

    const currentTheme = () => root.dataset.bsTheme === 'dark' ? 'dark' : 'light';

    const updateButtons = () => {
        const dark = currentTheme() === 'dark';

        document.querySelectorAll('[data-theme-toggle]').forEach((button) => {
            const label = dark ? 'Gunakan tema terang' : 'Gunakan tema gelap';
            button.setAttribute('title', label);

            if (button.type === 'checkbox') {
                button.checked = dark;
            } else {
                button.setAttribute('aria-label', label);
            }
        });

        const teks = dark ? 'Tema gelap' : 'Tema terang';

        document.querySelectorAll('[data-theme-label]').forEach((el) => {
            el.textContent = teks;
        });
    };

    document.addEventListener('click', (event) => {
        const skipLink = event.target.closest('.erat-skip-link');

        if (skipLink) {
            event.preventDefault();

            const target = document.querySelector(skipLink.getAttribute('href'));

            if (target) {
                target.focus({ preventScroll: true });
                history.replaceState(null, '', `${location.pathname}${location.search}`);
            }

            return;
        }

        const button = event.target.closest('[data-theme-toggle]');

        if (! button) {
            return;
        }

        const theme = currentTheme() === 'dark' ? 'light' : 'dark';
        root.dataset.bsTheme = theme;
        localStorage.setItem(storageKey, theme);
        updateButtons();
    });

    document.addEventListener('DOMContentLoaded', updateButtons);
})();
