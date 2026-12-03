<template>
    <canvas ref="canvas" :data="data" :width="width" :height="height"></canvas>
</template>

<script>
import { ref, onMounted, onUnmounted, watch } from "vue";
import {
    Chart,
    BarController,
    BarElement,
    LinearScale,
    TimeScale,
    Tooltip,
    CategoryScale,
} from "chart.js";
import "chartjs-adapter-moment";

// Import utilities
import { tailwindConfig } from "@/utils/Utils.js";

Chart.register(
    BarController,
    BarElement,
    LinearScale,
    TimeScale,
    Tooltip,
    CategoryScale
);

export default {
    props: ["data", "width", "height"],
    setup(props) {
        const canvas = ref(null);
        let chart = null;

        onMounted(() => {
            const ctx = canvas.value;
            chart = new Chart(ctx, {
                type: "bar",  // Ganti dari 'line' menjadi 'bar'
                data: props.data,
                options: {
                    chartArea: {
                        backgroundColor:
                            tailwindConfig().theme.colors.slate[50],
                    },
                    layout: {
                        padding: 20,
                    },
                    scales: {
                        y: {
                            beginAtZero: true,
                        },
                        x: {
                            display: true,  // Bar chart biasanya menampilkan skala x
                        },
                    },
                    plugins: {
                        tooltip: {
                            callbacks: {
                                label: (context) => {
                                    const label =
                                        context.dataset.label || "";
                                    const value = context.parsed.y;
                                    return `${label}: ${value}`;
                                },
                            },
                        },
                        legend: {
                            display: false,
                        },
                    },
                    interaction: {
                        intersect: false,
                        mode: "nearest",
                    },
                    maintainAspectRatio: false,
                    responsive: true,
                },
            });
        });

        watch(
            () => props.data,
            (newData) => {
                chart.destroy();
                chart.data = newData;
                chart.update();
            }
        );

        onUnmounted(() => chart.destroy());
        return {
            canvas,
        };
    },
};
</script>
