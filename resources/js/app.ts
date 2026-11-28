import { createInertiaApp } from '@inertiajs/vue3';
import { resolvePageComponent } from 'laravel-vite-plugin/inertia-helpers';
import type { DefineComponent } from 'vue';
import { createApp, h } from 'vue';
import 'vue-sonner/style.css'; // vue-sonner v2 ships its toast styles separately
import '../css/app.css';
import { reportClientError } from '@/lib/clientErrors';
import { installVisitFeedback } from '@/lib/loading';

const appName = import.meta.env.VITE_APP_NAME || 'ICP Report';

createInertiaApp({
    title: (title) => (title ? `${title} • ${appName}` : appName),
    resolve: (name) =>
        resolvePageComponent(
            `./pages/${name}.vue`,
            import.meta.glob<DefineComponent>('./pages/**/*.vue'),
        ),
    setup({ el, App, props, plugin }) {
        const app = createApp({ render: () => h(App, props) });

        // Errors not caught by a layout's error boundary are still reported (PRD-07 §8.2).
        app.config.errorHandler = (error, instance) => {
            console.error(error);
            void reportClientError(error, instance?.$options.__name);
        };

        app.use(plugin).mount(el);
    },
    // No top progress bar: visits show the on-screen loading overlay instead (lib/loading.ts).
    progress: false,
});

installVisitFeedback();

window.addEventListener('unhandledrejection', (e) => {
    // Network failures are handled by the UI (offline banner, retries); report real bugs only.
    if (e.reason instanceof Error && !/fetch|network/i.test(e.reason.message)) {
        void reportClientError(e.reason, 'unhandledrejection');
    }
});
