<script setup>
import { onMounted, ref } from "vue";
import LineChart from "@/components/charts/LineChart.vue";
import { tailwindConfig, hexToRGB } from "@/utils/Utils.js";
import axios from 'axios';
import VFilter from "./Filter.vue";
const filter = ref({});
const isLoading = ref(true);
const chartData = ref({
    labels: [],
    datasets: [
        {
            label: "Penugasan",
            data: [],
            fill: true,
            backgroundColor: `rgba(${hexToRGB(tailwindConfig().theme.colors.blue[500])}, 0.08)`,
            borderColor: tailwindConfig().theme.colors.indigo[500],
            borderWidth: 2,
            tension: 0.3,
            pointRadius: 0,
            pointHoverRadius: 3,
            pointBackgroundColor: tailwindConfig().theme.colors.indigo[500],
            pointHoverBackgroundColor: tailwindConfig().theme.colors.indigo[500],
            clip: 20,
        },
        {
            label: "Pengiriman Selesai",
            data: [],
            fill: true,
            borderColor: `rgba(${hexToRGB(tailwindConfig().theme.colors.slate[500])}, 0.25)`,
            borderWidth: 2,
            tension: 0.3,
            pointRadius: 0,
            pointHoverRadius: 3,
            pointBackgroundColor: `rgba(${hexToRGB(tailwindConfig().theme.colors.slate[500])}, 0.25)`,
            pointHoverBackgroundColor: `rgba(${hexToRGB(tailwindConfig().theme.colors.slate[500])}, 0.25)`,
            clip: 20,
        },
    ],
});

const chartOptions = ref({
    scales: {
        x: {
            title: {
                display: true,
                text: 'Tanggal',
                color: '#000',
                font: {
                    size: 14,
                    weight: 'bold'
                }
            },
            ticks: {
                callback: function (value, index, values) {
                    return chartData.value.labels[index]; // Menampilkan label tanggal sesuai data
                }
            }
        }
    }
});

const getChartData = async () => {
    try {
        const response = await axios.get(route('dashboard.monthlydata'), {
            params: {
                start_date: filter.value.start_date,
                end_date: filter.value.end_date
            }
        });
        const data = response.data;

        chartData.value.labels = data.labels;
        chartData.value.datasets[0].data = data.on_the_way;
        chartData.value.datasets[1].data = data.completed;
        isLoading.value = false;
    } catch (error) {
        console.error('Error fetching data', error);
    }
}
const applyFilter = (data) => {
    filter.value = data
    isLoading.value = true
    getChartData(1)
}

const clearFilter = (data) => {
    filter.value = data
    isLoading.value = true
    getChartData(1)
}

onMounted(() => {
    getChartData();
});
</script>

<template>
    <div
        class="flex flex-col bg-white border rounded-sm shadow-lg col-span-full sm:col-span-6 xl:col-span-4 border-slate-200">
        <div v-if="isLoading" class="px-5 pt-5">
            <div class="h-[100%] overflow-hidden my-2">
                <VLoading />
            </div>
        </div>
        <div v-else>
            <div class="flex justify-between px-5 pt-5">
                <h2 class="mb-2 text-lg font-semibold text-slate-800">
                    Penugasan & Pengiriman Selesai
                </h2>
                <!-- <header class="items-center justify-between block px-4 py-6 sm:flex">
                    <h2 class="font-semibold text-slate-800">
                        All Pelaporan Driver <span class="text-slate-400 !font-medium ml">({{ pagination.total
                            }})</span>
                    </h2>
                    <div class="flex justify-end mt-3 space-x-2 sm:mt-0 sm:justify-between">
                        Filter -->
                <!-- <VFilter @apply="applyFilter" @clear="clearFilter" /> -->
                <!-- <VButton label="Generate Excel" type="primary" @click="generateExcel" class="mt-auto" />
                    </div>
                </header> -->
            </div>
            <div class="px-4 grow">
                <LineChart :data="chartData" :options="chartOptions" height="200" />
            </div>
            <!-- <div class="flex flex-wrap justify-between px-4 pb-4">
                <span v-for="(label, index) in chartData.labels" :key="index" class="text-sm text-slate-600">
                    {{ label }}
                </span>
            </div> -->

        </div>
    </div>
</template>

