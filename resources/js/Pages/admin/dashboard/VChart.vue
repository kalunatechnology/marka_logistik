<script setup>
import { defineProps } from "vue";
import LineChart from "@/components/charts/LineChart.vue";

const props = defineProps({
    chartData: {
        type: Object,
        required: true,
    },
    chartOptions: {
        type: Object,
        required: true,
    },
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
            </div>
            <div class="px-4 grow">
                <LineChart :data="chartData" :options="chartOptions" height="200" />
            </div>
        </div>
    </div>
</template>
