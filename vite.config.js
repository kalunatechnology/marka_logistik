import { defineConfig } from 'vite';
import laravel from 'laravel-vite-plugin';
import vue from "@vitejs/plugin-vue";
import path from "path";

export default defineConfig({
    logLevel: 'info',
    plugins: [
        laravel({
            input: ["resources/sass/app.scss", "resources/js/app.js"],
            refresh: true,
        }),
        vue({
            template: {
                transformAssetUrls: {
                    base: null,
                    includeAbsolute: false,
                },
            },
        }),
    ],
    resolve: {
        alias: {
            "@": path.resolve(__dirname, "resources/js"),
            assets: path.resolve(__dirname, "resources/assets"),
            "@inertiajs/vue3": path.resolve(__dirname, "resources/js/shims/inertia-vue3.js"),
            "vue-chartjs": path.resolve(__dirname, "resources/js/shims/vue-chartjs.js"),
            "chart.js/auto": path.resolve(__dirname, "resources/js/shims/chartjs.js"),
            "chart.js": path.resolve(__dirname, "resources/js/shims/chartjs.js"),
            "chartjs-adapter-moment": path.resolve(__dirname, "resources/js/shims/chartjs.js"),
            "chartjs-plugin-crosshair": path.resolve(__dirname, "resources/js/shims/chartjs.js"),
            "@vuepic/vue-datepicker/dist/main.css": path.resolve(__dirname, "resources/css/empty.css"),
            "@vuepic/vue-datepicker": path.resolve(__dirname, "resources/js/shims/datepicker.vue"),
            "@chenfengyuan/vue-qrcode": path.resolve(__dirname, "resources/js/shims/qrcode.vue"),
            "lightbox2/dist/css/lightbox.min.css": path.resolve(__dirname, "resources/css/empty.css"),
            "lightbox2": path.resolve(__dirname, "resources/js/shims/lightbox2.js"),
            "jquery": path.resolve(__dirname, "resources/js/shims/jquery.js"),
        },
    },
});
