import '../css/app.css';
import './bootstrap';

import { createInertiaApp } from '@inertiajs/vue3';
import { resolvePageComponent } from 'laravel-vite-plugin/inertia-helpers';
import { createApp, h } from 'vue';
import { router } from '@inertiajs/vue3';

// Recover from stale asset/session responses instead of leaving the old page visible.
router.on('invalid', (event) => {
    const response = event.detail?.response;
    if (response?.status >= 400) window.location.reload();
});
router.on('exception', () => window.location.reload());

createInertiaApp({
    title: (title) => title ? `${title} - SembakoPOS` : 'SembakoPOS',
    resolve: (name) =>
        resolvePageComponent(
            `./pages/${name}.vue`,
            import.meta.glob('./pages/**/*.vue'),
        ),
    setup({ el, App, props, plugin }) {
        createApp({ render: () => h(App, props) })
            .use(plugin)
            .mount(el);
    },
    progress: {
        color: '#1e40af',
    },
});
