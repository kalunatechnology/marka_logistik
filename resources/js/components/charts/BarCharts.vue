<template>
    <canvas ref="canvas" :width="width" :height="height"></canvas>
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

Chart.register(BarController, BarElement, LinearScale, TimeScale, Tooltip, CategoryScale);

export default {
    props: ["data", "width", "height"],
    setup(props) {
        const canvas = ref(null);
        let chart = null;

        onMounted(() => {
            const ctx = canvas.value.getContext("2d");
            chart = new Chart(ctx, {
                type: "bar",  // Tipe chart diubah menjadi 'bar'
                data: props.data,
                options: {
                    scales: {
                        y: {
                            beginAtZero: true,
                            ticks: {
                                stepSize: 1,  // Anda bisa menyesuaikan stepSize sesuai dengan data
                            },
                        },
                        x: {
                            display: true,
                        },
                    },
                    plugins: {
                        tooltip: {
                            callbacks: {
                                label: (context) => {
                                    const label = context.dataset.label || "";
                                    const value = context.parsed.y;
                                    return `${label}: ${value}`;
                                },
                            },
                        },
                        legend: {
                            display: true,  // Menampilkan legenda
                        },
                    },
                    maintainAspectRatio: false,
                    responsive: true,
                },
            });
        });

        // Memperbarui chart jika data berubah
        watch(
            () => props.data,
            (newData) => {
                if (chart) {
                    chart.destroy(); // Hancurkan chart lama
                    const ctx = canvas.value.getContext("2d");
                    chart = new Chart(ctx, {
                        type: "bar",
                        data: newData,
                        options: chart.options, // Menggunakan opsi yang sama
                    });
                }
            }
        );

        onUnmounted(() => {
            if (chart) {
                chart.destroy();
            }
        });

        return {
            canvas,
        };
    },
};
</script>
