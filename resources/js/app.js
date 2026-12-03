import '../css/app.css';
import './bootstrap';

import { createInertiaApp, router } from '@inertiajs/vue3';
import { resolvePageComponent } from 'laravel-vite-plugin/inertia-helpers';
import { createSSRApp, h } from 'vue';
import { ZiggyVue } from '../../vendor/tightenco/ziggy';

const isAdminPath = (path) => path === '/admin' || path.startsWith('/admin/');

router.on('before', (event) => {
    const toAdmin = isAdminPath(event.detail.visit.url.pathname);
    const fromAdmin = isAdminPath(window.location.pathname);

    if (toAdmin !== fromAdmin) {
        event.preventDefault();
        window.location.href = event.detail.visit.url.href;
    }
});

createInertiaApp({
    title: (title) => title,
    resolve: (name) =>
        resolvePageComponent(
            `./Pages/${name}.vue`,
            import.meta.glob([
                './Pages/**/*.vue',
                '!./Pages/Admin/**/*.vue',
            ]),
        ),
    setup({ el, App, props, plugin }) {
        return createSSRApp({ render: () => h(App, props) })
            .use(plugin)
            .use(ZiggyVue)
            .mount(el);
    },
    progress: {
        color: 'rgb(var(--accent))',
    },
});
