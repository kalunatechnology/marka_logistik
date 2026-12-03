import { createApp, h } from "vue";
import { createInertiaApp } from "@inertiajs/vue3";
import { InertiaProgress } from "@inertiajs/progress";
import route from "ziggy-js";

import VueQrcode from "@chenfengyuan/vue-qrcode";
import Notifications from "notiwind";
import Datepicker from "@vuepic/vue-datepicker";

const pages = import.meta.glob("./Pages/**/*.vue");

createInertiaApp({
    resolve: async (name) => {
        const importer = pages[`./Pages/${name}.vue`];
        if (!importer) {
            throw new Error(`Inertia page not found: ./Pages/${name}.vue`);
        }
        try {
            return (await importer()).default;
        } catch (err) {
            if (
                err?.message?.includes("Failed to fetch dynamically imported module") ||
                err?.message?.includes("Importing a module script failed")
            ) {
                window.location.reload();
                return new Promise(() => {});
            }
            throw err;
        }
    },
    setup({ el, App, props, plugin }) {
        createApp({ render: () => h(App, props) })
            .mixin({ methods: { route } })
            .use(plugin)
            .use(Notifications)
            .component("Datepicker", Datepicker)
            .component("QRCode", VueQrcode)
            .mount(el);
    },
});

InertiaProgress.init({
    color: "#0876CD",
    showSpinner: false,
});
