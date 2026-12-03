<template>
    <div class="col-span-12 p-5 bg-white">
        <h1 class="text-center">Grafik Pengiriman </h1>

        <canvas ref="chartCanvas"></canvas>
    </div>
</template>

<script>
import { ref, onMounted, watch } from 'vue';
import Chart from 'chart.js/auto';

export default {
    props: {
        labels: {
            type: Array,
            required: true
        },
        rps: {
            type: Array,
            required: true
        },
        ngoro: {
            type: Array,
            required: true
        },
        ctm: {
            type: Array,
            required: true
        }
    },
    setup(props) {
        const chartCanvas = ref(null);
        let chartInstance = null;

        const renderChart = () => {
            const ctx = chartCanvas.value.getContext('2d');
            if (chartInstance) {
                chartInstance.destroy(); // Hancurkan chart lama sebelum membuat yang baru
            }

            chartInstance = new Chart(ctx, {
                type: 'bar',
                data: {
                    labels: props.labels,
                    datasets: [
                        {
                            label: 'RPS',
                            data: props.rps,
                            backgroundColor: '#FFA200',
                            borderColor: '#FFA200',
                            borderWidth: 1
                        },
                        {
                            label: 'Ngoro',
                            data: props.ngoro,
                            backgroundColor: '#1178FF',
                            borderColor: '#1178FF',
                            borderWidth: 1
                        },
                        {
                            label: 'CTM',
                            data: props.ctm,
                            backgroundColor: '#7DE943',
                            borderColor: '#7DE943',
                            borderWidth: 1
                        }
                    ]
                },
                options: {
                    scales: {
                        y: {
                            beginAtZero: true
                        }
                    }
                }
            });
        };

        onMounted(() => {
            renderChart();
        });

        // Tambahkan watcher untuk update chart saat props berubah
        watch(() => [props.labels, props.rps, props.ngoro, props.ctm], renderChart);

        return {
            chartCanvas
        };
    }
}
</script>

<style scoped>
/* Tambahkan styling jika diperlukan */
</style>
