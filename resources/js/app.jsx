import '../css/app.css';
import { createInertiaApp } from '@inertiajs/react';
import { createRoot } from 'react-dom/client';

const appName = import.meta.env.VITE_APP_NAME || 'Akademik Pesantren Mafatih';

createInertiaApp({
    title: (title) => (title ? `${title} - ${appName}` : appName),
    resolve: (name) => {
        const pages = import.meta.glob('./Pages/**/*.jsx');
        const page = pages[`./Pages/${name}.jsx`];

        if (!page) {
            throw new Error(`Inertia page not found: ./Pages/${name}.jsx`);
        }

        return page();
    },
    setup({ el, App, props }) {
        createRoot(el).render(<App {...props} />);

        const bootLoader = document.getElementById('app-boot-loader');
        if (bootLoader) {
            window.requestAnimationFrame(() => {
                bootLoader.classList.add('is-hidden');
                window.setTimeout(() => bootLoader.remove(), 220);
            });
        }
    },
    progress: {
        color: '#059669',
        showSpinner: true,
    },
});
