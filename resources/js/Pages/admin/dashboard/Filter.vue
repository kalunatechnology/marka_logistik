<script setup>
import { ref, watch } from "vue"
import dayjs from "dayjs"
import { any } from "vue-types";
import VFilter from '@/components/VFilter/index.vue';

// Default: 7 hari ke belakang dari hari ini
const getDefaultDateRange = () => {
    const today = new Date()
    const sevenDaysAgo = new Date()
    sevenDaysAgo.setDate(today.getDate() - 6) // 6 hari ke belakang + hari ini = 7 hari
    return [sevenDaysAgo, today]
}

const defaultDateRange = getDefaultDateRange()

const filter = ref({
    type: "custom_date",
    date: defaultDateRange,
    start_date: dayjs(defaultDateRange[0]).format('YYYY-MM-DD'),
    end_date: dayjs(defaultDateRange[1]).format('YYYY-MM-DD')
})

const props = defineProps({
    additional: any()
})

const handleDateRange = () => {
    const dateStart = new Date(filter.value.date[0].getFullYear(), filter.value.date[0].getMonth(), filter.value.date[0].getDate())
    const dateEnd = new Date(filter.value.date[1].getFullYear(), filter.value.date[1].getMonth(), filter.value.date[1].getDate())

    filter.value.start_date = dayjs(dateStart).format('YYYY-MM-DD')
    filter.value.end_date = dayjs(dateEnd).format('YYYY-MM-DD')
}


const applyFilter = () => {
    console.log(filter.value);
    emit('apply', filter.value);
}

const clearFilter = () => {
    const resetDateRange = getDefaultDateRange()
    filter.value = {
        type: 'custom_date',  // Reset ke 'custom_date' dengan 7 hari terakhir
        date: resetDateRange,
        start_date: dayjs(resetDateRange[0]).format('YYYY-MM-DD'),
        end_date: dayjs(resetDateRange[1]).format('YYYY-MM-DD'),
    };
    emit('clear', filter.value);
}

const emit = defineEmits(['apply', 'clear'])

// Watcher untuk reset start_date dan end_date ketika filter.type berubah
watch(
    () => filter.value.type,
    () => {
        filter.value.start_date = null;
        filter.value.end_date = null;
    }
);
</script>


<template>
    <!-- Filter Section -->
    <VFilter align="right" @apply="applyFilter" @clear="clearFilter">
        <div class="grid grid-cols-1 gap-3 px-4 pb-4 pt-1.5">
            <div>
                <div class="mb-1 text-xs font-semibold uppercase text-slate-400">FILTER</div>
                <div class="space-y-2">
                    <label class="flex items-center space-x-2">
                        <input type="radio" v-model="filter.type" value="last_month" />
                        <span>Bulan Ini</span>
                    </label>
                    <label class="flex items-center space-x-2">
                        <input type="radio" v-model="filter.type" value="last_year" />
                        <span>Tahun Ini</span>
                    </label>

                    <label class="flex items-center space-x-2">
                        <input type="radio" v-model="filter.type" value="custom_date" />
                        <span>Range Date</span>
                    </label>
                    <div v-if="filter.type === 'custom_date'" class="mt-4">
                        <Datepicker v-model="filter.date" @update:modelValue="handleDateRange" range
                            :partial-range="false" :enableTimePicker="false" position="left" :clearable="false"
                            format="dd MMMM yyyy" previewFormat="dd MMMM yyyy" placeholder="Select Date Range" />
                    </div>
                    <label class="flex items-center space-x-2">
                        <input type="radio" v-model="filter.type" value="custom_month" />
                        <span>Range Bulan</span>
                    </label>
                    <div v-if="filter.type === 'custom_month'" class="mt-4 ">
                        <Datepicker v-model="filter.start_date" month-picker placeholder="Start Month" class="mb-2" />
                        <Datepicker v-model="filter.end_date" month-picker placeholder="End Month" />
                    </div>

                    <label class="flex items-center space-x-2">
                        <input type="radio" v-model="filter.type" value="custom_year" />
                        <span>Range Tahun</span>
                    </label>
                    <div v-if="filter.type === 'custom_year'" class="mt-4 ">
                        <Datepicker v-model="filter.start_date" year-picker placeholder="Start Year" class="mb-2" />

                        <Datepicker v-model="filter.end_date" year-picker placeholder="End Year" />
                    </div>
                </div>
            </div>
        </div>
    </VFilter>
</template>
