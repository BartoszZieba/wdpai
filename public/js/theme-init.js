(() => {
    'use strict';

    const root = document.documentElement;
    let theme = null;

    try {
        const stored = window.localStorage.getItem('maturakorki-theme');
        if (stored === 'light' || stored === 'dark') {
            theme = stored;
        }
    } catch (error) {
        // Prywatny tryb przeglądarki może blokować localStorage.
    }

    if (!theme && window.matchMedia) {
        theme = window.matchMedia('(prefers-color-scheme: dark)').matches ? 'dark' : 'light';
    }

    root.dataset.theme = theme || 'light';
})();
