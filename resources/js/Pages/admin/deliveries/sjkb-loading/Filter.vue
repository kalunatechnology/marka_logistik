<script setup>
import { ref } from "vue";
import { any, object } from "vue-types";
import dayjs from "dayjs";
import VInput from "@/components/VInput/index.vue";
import VSelect from "@/components/VSelect/index.vue";
import VRadio from "@/components/VRadio/index.vue";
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
};

const clearFilter = () => {
    filter.value = ref({})
    emit('clear', filter.value)
}


const statusList = [
    { label: "Ditugaskan", value: "assigned" },
    { label: "Dalam Perjalanan", value: "on_the_way" },
    { label: "Selesai", value: "completed" },

];

const statusUnload = [
    { label: "Not Completed", value: "false" },
    { label: "Completed", value: "true" },
];

const search = () => {
    emit("search", searchValue.value);
};

const handleDateLoadingRange = () => {
    const dateStart = new Date(filter.value.date_loading_in[0].getFullYear(), filter.value.date_loading_in[0].getMonth(), filter.value.date_loading_in[0].getDate())
    const dateEnd = new Date(filter.value.date_loading_in[1].getFullYear(), filter.value.date_loading_in[1].getMonth(), filter.value.date_loading_in[1].getDate())

    filter.value.start_loading_in = dayjs(dateStart).format('YYYY-MM-DD')
    filter.value.end_loading_in = dayjs(dateEnd).format('YYYY-MM-DD')
};

const handleDateUnloadingRange = () => {
    const dateStart = new Date(filter.value.date_unloading_in[0].getFullYear(), filter.value.date_unloading_in[0].getMonth(), filter.value.date_unloading_in[0].getDate())
    const dateEnd = new Date(filter.value.date_unloading_in[1].getFullYear(), filter.value.date_unloading_in[1].getMonth(), filter.value.date_unloading_in[1].getDate())

    filter.value.start_unloading_in = dayjs(dateStart).format('YYYY-MM-DD')
    filter.value.end_unloading_in = dayjs(dateEnd).format('YYYY-MM-DD')
};

const handleDateDeliveryRange = () => {
    const dateStart = new Date(filter.value.range_delivery_date[0].getFullYear(), filter.value.range_delivery_date[0].getMonth(), filter.value.range_delivery_date[0].getDate())
    const dateEnd = new Date(filter.value.range_delivery_date[1].getFullYear(), filter.value.range_delivery_date[1].getMonth(), filter.value.range_delivery_date[1].getDate())

    filter.value.start_delivery_date = dayjs(dateStart).format('YYYY-MM-DD')
    filter.value.end_delivery_date = dayjs(dateEnd).format('YYYY-MM-DD')
};
const emit = defineEmits(["search", "apply", "clear"]);
</script>

<template>
    <!-- Search -->
    <VInput class="w-60" placeholder="Search no sjkb, no delivery" is-prefix v-model="searchValue"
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
                    <Datepicker v-model="filter.range_delivery_date" @update:modelValue="handleDateDeliveryRange" range
                        :partial-range="false" :enableTimePicker="false" position="left" :clearable="false"
                        format="dd MMMM yyyy" previewFormat="dd MMMM yyyy" placeholder="Select Date Range" />
                </div>
                <div>
                    <div class="mb-2 text-xs font-semibold uppercase text-slate-400">
                        Tujuan Loading
                    </div>

                    <VSelect placeholder="Pilih Tujuan Loading" :required="true" v-model="filter.destination_loading"
                        :options="additional.loading_location_list" />
                </div>
                <div>
                    <div class="mb-2 text-xs font-semibold uppercase text-slate-400">
                        Tujuan Unloading
                    </div>

                    <VSelect placeholder="Pilih Tujuan Unloading" :required="true"
                        v-model="filter.destination_unloading" :options="additional.unloading_location_list" />
                </div>
                <div>
                    <div class="mb-2 text-xs font-semibold uppercase text-slate-400">
                        Armada
                    </div>
                    <VSelect placeholder="Pilih Trailer" :required="true" v-model="filter.trailer_id"
                        :options="additional.listTrailer" />
                </div>
                <div>
                    <div class="mb-2 text-xs font-semibold uppercase text-slate-400">
                        Status Delivery
                    </div>

                    <VSelect placeholder="Pilih Status Delivery" :required="true" v-model="filter.delivery_status"
                        :options="statusList" />
                </div>
            </div>
            <div class="pt-1.5 pb-4 px-4 space-y-3">
                <div>
                    <div class="mb-2 text-xs font-semibold uppercase text-slate-400">
                        Waktu Loading
                    </div>
                    <Datepicker v-model="filter.date_loading_in" @update:modelValue="handleDateLoadingRange" range
                        :partial-range="false" :enableTimePicker="false" position="left" :clearable="false"
                        format="dd MMMM yyyy" previewFormat="dd MMMM yyyy" placeholder="Select Date Range" />
                </div>
                <div>
                    <div class="mb-2 text-xs font-semibold uppercase text-slate-400">
                        Waktu Unloading
                    </div>
                    <Datepicker v-model="filter.date_unloading_in" @update:modelValue="handleDateUnloadingRange" range
                        :partial-range="false" :enableTimePicker="false" position="left" :clearable="false"
                        format="dd MMMM yyyy" previewFormat="dd MMMM yyyy" placeholder="Select Date Range" />

                </div>
                <div>
                    <div class="mb-2 text-xs font-semibold uppercase text-slate-400">
                        Driver
                    </div>

                    <VSelect placeholder="Pilih Driver" :required="true" v-model="filter.driver_id"
                        :options="additional.listDriver" />
                </div>
                <div>
                    <div class="mb-2 text-xs font-semibold uppercase text-slate-400">
                        Asisten
                    </div>
                    <VSelect placeholder="Pilih Asisten" :required="true" v-model="filter.assistant_driver_id"
                        :options="additional.listDriver" />
                </div>
                <div>
                    <div class="mb-2 text-xs font-semibold uppercase text-slate-400">
                        Status Unload
                    </div>
                    <VSelect placeholder="Pilih Status Unload" :required="true" v-model="filter.unload_status"
                        :options="statusUnload" />

                </div>
            </div>
        </div>
    </VFilter>
</template>
