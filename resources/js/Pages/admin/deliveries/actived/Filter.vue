<script setup>
import { ref } from "vue"
import dayjs from "dayjs"
import VInput from '@/components/VInput/index.vue';
import VFilter from '@/components/VFilter/index.vue';
import VDropdownSort from '@/components/VDropdownSort/index.vue';

const searchValue = ref("")
const filter = ref({})
const filterBranchSelect = ref()
const sort = ref("oldest")

const applyFilter = () => {
    emit('apply', filter.value)
}

const clearFilter = () => {
    filter.value = ref({})
    filterBranchSelect.value.clearSelected()
    emit('clear', filter.value)
}

const handleDate = () => {
    if (filter.value.date) {
        const date = new Date(filter.value.date.year, filter.value.date.month, filter.value.date.day);
        filter.value.valid_month = dayjs(date).format('YYYY-MM-DD');
    }
}

const search = () => {
    emit('search', searchValue.value)
}

const selectedSort = (value) => {
    sort.value = value
    emit('sort', value)
}

const emit = defineEmits(['search', 'apply', 'clear', 'sort'])
</script>

<template>
    <div class="text-sm text-slate-500 flex items-center gap-1">
        <span>Sort by </span>
        <VDropdownSort align="right" :selected="sort" @selected="selectedSort($event)" />
    </div>
    <!-- Search -->
    <VInput placeholder="Search Delivery" is-prefix v-model="searchValue" @update:model-value="search">
        <template v-slot:icon>
            <span class="absolute inset-y-0 left-0 flex items-center px-2 cursor-pointer">
                <svg width="12" height="12" viewBox="0 0 12 12" fill="none" xmlns="http://www.w3.org/2000/svg">
                    <path
                        d="M5.4375 9.375C7.61212 9.375 9.375 7.61212 9.375 5.4375C9.375 3.26288 7.61212 1.5 5.4375 1.5C3.26288 1.5 1.5 3.26288 1.5 5.4375C1.5 7.61212 3.26288 9.375 5.4375 9.375Z"
                        stroke="#8C8C8C" stroke-linecap="round" stroke-linejoin="round" />
                    <path d="M8.22192 8.22168L10.5 10.4998" stroke="#8C8C8C" stroke-linecap="round"
                        stroke-linejoin="round" />
                </svg>
            </span>
        </template>
    </VInput>
    <VFilter align="right" @apply="applyFilter" @clear="clearFilter">
        <div class="flex w-full px-4 space-x-">

            <div class="pt-1.5 pb-4 px-4">
                <div class="mb-2 text-xs font-semibold uppercase text-slate-400">Filter by start date</div>

                <Datepicker v-model="filter.date" @update:modelValue="handleDate" :range="false"
                    :enableTimePicker="false" position="left" :clearable="false" format="dd MMMM yyyy"
                    previewFormat="dd MMMM yyyy" placeholder="Select Date" />
            </div>
        </div>
    </VFilter>
</template>
