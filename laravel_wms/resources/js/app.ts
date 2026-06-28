import '../css/app.css';
import './bootstrap';
import './scss/main.scss'
import 'vue3-toastify/dist/index.css';

import { createPinia } from 'pinia'
import { createInertiaApp } from '@inertiajs/vue3';
import { resolvePageComponent } from 'laravel-vite-plugin/inertia-helpers';
import { createApp, DefineComponent, h } from 'vue';
import { ZiggyVue } from '../../vendor/tightenco/ziggy';
import SkeletonLoader from './Components/SkeletonLoader.vue'
import { useGlobalStore } from './store/global-store'
import * as mdiIcons from '@mdi/js'
import Vue3Toastify, { type ToastContainerOptions } from 'vue3-toastify';
// Import Vuestic
import { createVuestic } from "vuestic-ui";





const appName = 'SLI-CORE';
const pinia = createPinia();

createInertiaApp({
    title: (title) => `${title} - ${appName}`,
    resolve: (name) =>
        resolvePageComponent(
            `./Pages/${name}.vue`,
            import.meta.glob<DefineComponent>('./Pages/**/*.vue'),
        ),
    setup({ el, App, props, plugin }) {
        const app = createApp({ render: () => h(App, props) });

        // Expose MDI icons globally for template usage
        app.config.globalProperties.$mdi = mdiIcons

        // Create Vuestic instance
        const vuestic = createVuestic({
            // Add your Vuestic configuration here if needed
            // config: {...}
        });

        app.use(plugin)
           .use(pinia)
           .use(vuestic) // Use Vuestic plugin
           .use(ZiggyVue)
           .use(Vue3Toastify, {
            autoClose: 3000,
            } as ToastContainerOptions)
           .component('SkeletonLoader', SkeletonLoader);

        // Mount the app
        app.mount(el);

        // Initialize theme on app startup
        const globalStore = useGlobalStore()
        globalStore.initializeTheme()


    },
    progress: {
        color: '#4B5563',
    },
});
