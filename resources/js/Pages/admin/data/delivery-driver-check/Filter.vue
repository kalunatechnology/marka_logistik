<script setup>
import { ref } from "vue";
import { any, object } from "vue-types";
import dayjs from "dayjs";
import VInput from "@/components/VInput/Index.vue";
import VSelect from "@/components/VSelect/index.vue";
import VRadio from "@/components/VRadio/Index.vue";
import VFilter from "@/components/VFilter/index.vue";
import VCheckbox from "@/components/VCheckbox/index.vue";
import { add } from "lodash";

const searchValue = ref("");
const filter = ref({});
const filterBranchSelect = ref();

const props = defineProps({
    additional: any(),
    shiftList: object().def({}),
});


const applyFilter = () => {
    emit("apply", filter.value);
    console.log(filter.value)
};

const clearFilter = () => {
    filter.value = ref({})
    emit('clear', filter.value)
}

const statusDriver = [
    { id: 1, label: "Driver", value: "driver" },
    { id: 2, label: "Assistant Driver", value: "assistant_driver" },

];


const status = [
    { id: 1, label: "Good", value: "good" },
    { id: 2, label: "Noot Good", value: "ng" },

];


const search = () => {
    emit("search", searchValue.value);
};


const handleDateCreatedRange = () => {
    const dateStart = new Date(filter.value.filter_created_at[0].getFullYear(), filter.value.filter_created_at[0].getMonth(), filter.value.filter_created_at[0].getDate())
    const dateEnd = new Date(filter.value.filter_created_at[1].getFullYear(), filter.value.filter_created_at[1].getMonth(), filter.value.filter_created_at[1].getDate())

    filter.value.start_created_at = dayjs(dateStart).format('YYYY-MM-DD')
    filter.value.end_created_at = dayjs(dateEnd).format('YYYY-MM-DD')
};

const handleDateDeliveryRange = () => {
    const dateStart = new Date(filter.value.filter_delivery_date[0].getFullYear(), filter.value.filter_delivery_date[0].getMonth(), filter.value.filter_delivery_date[0].getDate())
    const dateEnd = new Date(filter.value.filter_delivery_date[1].getFullYear(), filter.value.filter_delivery_date[1].getMonth(), filter.value.filter_delivery_date[1].getDate())

    filter.value.start_delivery_date = dayjs(dateStart).format('YYYY-MM-DD')
    filter.value.end_delivery_date = dayjs(dateEnd).format('YYYY-MM-DD')
};
const emit = defineEmits(["search", "apply", "clear"]);
</script>

<template>
    <!-- Search -->
    <VInput class="w-60" placeholder="Search no delivery, driver name" is-prefix v-model="searchValue"
        @update:model-value="search">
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
        <div class="flex w-full px-4">
            <div class="pt-1.5 pb-4 px-4 space-y-3">
                <div>
                    <div class="mb-2 text-xs font-semibold uppercase text-slate-400">
                        Tanggal Pengiriman
                    </div>
                    <Datepicker v-model="filter.filter_delivery_date" @update:modelValue="handleDateDeliveryRange" range
                        :partial-range="false" :enableTimePicker="false" position="left" :clearable="false"
                        format="dd MMMM yyyy" previewFormat="dd MMMM yyyy" placeholder="Select Date Range" />
                </div>
                <div>
                    <div class="mb-2 text-xs font-semibold uppercase text-slate-400">
                        Status Kesehatan
                    </div>

                    <VSelect placeholder="Pilih Status" :required="true" v-model="filter.filter_status_health"
                        :options="status" />
                </div>
                <div>
                    <div class="mb-2 text-xs font-semibold uppercase text-slate-400">
                        Status APD
                    </div>

                    <VSelect placeholder="Pilih Status" :required="true" v-model="filter.filter_status_apd"
                        :options="status" />
                </div>

            </div>
            <div class="pt-1.5 pb-4 px-4 space-y-3">
                <div>
                    <div class="mb-2 text-xs font-semibold uppercase text-slate-400">
                        Waktu Pengecekan
                    </div>
                    <Datepicker v-model="filter.filter_created_at" @update:modelValue="handleDateCreatedRange" range
                        :partial-range="false" :enableTimePicker="false" position="left" :clearable="false"
                        format="dd MMMM yyyy" previewFormat="dd MMMM yyyy" placeholder="Select Date Range" />
                </div>

                <div>
                    <div class="mb-2 text-xs font-semibold uppercase text-slate-400">
                        Status Driver
                    </div>

                    <VSelect placeholder="Pilih Status Driver" :required="true" v-model="filter.filter_is_assistant"
                        :options="statusDriver" />
                </div>
            </div>
        </div>
    </VFilter>
</template>
