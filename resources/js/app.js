import '../css/app.css';
import './bootstrap';

import { createInertiaApp } from '@inertiajs/vue3';
import { resolvePageComponent } from 'laravel-vite-plugin/inertia-helpers';
import { createPinia } from 'pinia';
import { createApp, h } from 'vue';
import { ZiggyVue } from '../../vendor/tightenco/ziggy';
import { reveal } from './Directives/reveal';
import Icon from './Components/Icon.vue';

const appName = import.meta.env.VITE_APP_NAME || 'RelayDeck';

// Liquid glass: let the specular sheen follow the pointer over glass surfaces.
document.addEventListener(
    'pointermove',
    (event) => {
        const el = event.target.closest?.('.glass, .glass-strong, .glass-faint, .card-surface, .btn-outline');
        if (!el) return;
        const rect = el.getBoundingClientRect();
        el.style.setProperty('--mx', `${event.clientX - rect.left}px`);
        el.style.setProperty('--my', `${event.clientY - rect.top}px`);
    },
    { passive: true },
);

createInertiaApp({
    title: (title) => (title ? `${title} - ${appName}` : appName),
    resolve: (name) =>
        resolvePageComponent(
            `./Pages/${name}.vue`,
            import.meta.glob('./Pages/**/*.vue'),
        ),
    setup({ el, App, props, plugin }) {
        return createApp({ render: () => h(App, props) })
            .use(plugin)
            .use(createPinia())
            .use(ZiggyVue)
            .directive('reveal', reveal)
            .component('Icon', Icon)
            .mount(el);
    },
    progress: {
        color: '#EE5A2A',
    },
});
