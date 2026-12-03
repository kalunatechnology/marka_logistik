<template>
    <Bar :chart-data="chartData" :chart-options="chartOptions" />
</template>

<script>
import { Bar } from "vue-chartjs";
import {
    Chart as ChartJS,
    Title,
    Tooltip,
    Legend,
    BarElement,
    PointElement,
    LineElement,
    CategoryScale,
    LinearScale,
    LineController,
} from "chart.js";
import { CrosshairPlugin } from "chartjs-plugin-crosshair";
import { ref, defineComponent } from "vue";

ChartJS.register(
    Title,
    Tooltip,
    Legend,
    BarElement,
    CategoryScale,
    LinearScale,
    LineController,
    PointElement,
    LineElement,
    CrosshairPlugin
);

export default defineComponent({
    name: "BarChartV2",
    components: { Bar },
    setup() {
        const chartData = ref({});
        const chartOptions = ref({});

        return {
            chartData,
            chartOptions,
        };
    },
});
</script>
