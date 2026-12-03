<script setup>
import { ref } from "vue"
import { any, object } from "vue-types";
import dayjs from "dayjs"
import VInput from '@/components/VInput/Index.vue';
import VSelect from '@/components/VSelect/index.vue';
import VRadio from '@/components/VRadio/Index.vue';
import VFilter from '@/components/VFilter/index.vue';
import VCheckbox from '@/components/VCheckbox/index.vue';


const filter = ref({})


const props = defineProps({
    additional: any(),
    shiftList: object().def({})
})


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
        const date = new Date(filter.value.date.year, filter.value.date.month, 1);
        filter.value.valid_month = dayjs(date).format('YYYY-MM-DD');
    }
}

const search = () => {
    emit('search', searchValue.value)
}

const emit = defineEmits(['search', 'apply', 'clear'])
</script>

<template>
    <!-- Search -->

    <VFilter align="right" @apply="applyFilter" @clear="clearFilter">
        <div class="flex w-full px-4 space-x-">
            <div class="pt-1.5 pb-4 px-4">
                <div class="mb-2 text-xs font-semibold uppercase text-slate-400">Filter by Valid Month</div>
                <Datepicker v-model="filter.date" @update:modelValue="handleDate" month-picker :enableTimePicker="false"
                    position="left" :clearable="true" format="MMMM yyyy" previewFormat="MMMM yyyy"
                    placeholder="Select Valid Month" />
            </div>
        </div>
    </VFilter>
</template>
