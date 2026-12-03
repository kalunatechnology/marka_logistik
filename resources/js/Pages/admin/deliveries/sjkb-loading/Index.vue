<template>
    <Head :title="props.title" />
    <VBreadcrumb :routes="breadcrumb" />
    <div class="flex items-center justify-between mb-4 sm:mb-6">
        <h1 class="text-2xl font-bold md:text-3xl text-slate-800">
            SJKB & Loading
        </h1>
    </div>
    <div
        class="bg-white border rounded-sm shadow-lg border-slate-200"
        :class="isLoading && 'min-h-[40vh] sm:min-h-[50vh]'"
    >
        <header class="items-center justify-between block px-4 py-6 sm:flex">
            <h2 class="font-semibold text-slate-800">
                SJKB & Loading
                <span class="text-slate-400 !font-medium ml"
                    >({{ pagination.total }})</span
                >
            </h2>
            <div class="flex gap-2">
                <VFilter
                    @search="searchHandle"
                    @apply="applyFilter"
                    @clear="clearFilter"
                    :additional="additional"
                />
                <VButton
                    label="Export Excel"
                    type="primary"
                    class="mt-auto"
                    @click="generateExcel()"
                />
            </div>
        </header>

        <VDataTable :heads="heads" :isLoading="isLoading">
            <tr v-if="isLoading">
                <td
                    class="h-[100%] overflow-hidden my-2"
                    :colspan="heads.length"
                >
                    <VLoading />
                </td>
            </tr>
            <tr v-else-if="query.length === 0 && !isLoading">
                <td class="my-2 overflow-hidden" :colspan="heads.length">
                    <div class="flex flex-col items-center w-full my-32">
                        <VEmpty />
                        <div
                            class="text-xl font-medium mt-9 text-slate-500 md:text-xl"
                        >
                            Result not found.
                        </div>
                    </div>
                </td>
            </tr>
            <tr v-for="(data, index) in query" :key="index" v-else>
                <td class="h-16 px-4 whitespace-nowrap">{{ index + 1 }}</td>
                <td class="h-16 px-4">
                    <span
                        class="capitalize font-medium"
                        :class="{
                            'text-teal-600': data.delivery_status === 'completed',
                            'text-sky-600': data.delivery_status === 'on_the_way',
                            'text-amber-600': data.delivery_status === 'assigned' || data.delivery_status === 'checked',
                            'text-rose-600': !['completed', 'on_the_way', 'assigned', 'checked'].includes(data.delivery_status),
                        }"
                    >
                        {{ data.delivery_status }}
                    </span>
                </td>
                <td class="h-16 px-4">
                    <span
                        class="capitalize"
                        :class="
                            data.unloading ? 'text-teal-600' : ' text-rose-600'
                        "
                    >
                        {{ data.unloading ? "completed" : "not completed" }}
                    </span>
                </td>
                <td
                    class="h-16 px-4 whitespace-nowrap text-sky-600 underline cursor-pointer"
                    @click="handleDetail(data.delivery_id)"
                >
                    {{ data.delivery_number }}
                </td>
                <td class="h-16 px-4 whitespace-nowrap">
                    {{ data.travel_letter_number }}
                </td>

                <td class="h-16 px-4 whitespace-nowrap">
                    {{ data.delivery_date }}
                </td>
                <td class="h-16 px-4 whitespace-nowrap">
                    {{ data.loading_in }}
                </td>
                <td class="h-16 px-4 whitespace-nowrap">
                    {{ data.unloading_in ?? "-" }}
                </td>
                <td class="h-16 px-4 whitespace-nowrap">
                    {{ data.car_unit }} Unit
                </td>
                <td class="h-16 px-4 whitespace-nowrap">
                    {{ data.trailer }}
                </td>
                <td class="h-16 px-4 whitespace-nowrap">
                    {{ data.driver }} <br />
                    & {{ data.assistant_driver }}
                </td>
                <td class="h-16 px-4 whitespace-nowrap">
                    {{ data.destination_loading }} <br />
                    -> {{ data.destination_unloading }}
                </td>
                <td class="h-16 px-4 whitespace-nowrap">
                    <!-- <div v-for="(data.uni, index) in query" :key="index"></div> -->
                    <div
                        v-for="carUnit in data.car_units"
                        :key="data.chassis_number"
                    >
                        {{ carUnit.unit_position }} - {{ carUnit.merk }}
                        {{ carUnit.name }} {{ carUnit.type }}
                        {{ carUnit.color }} - {{ carUnit.chassis_number }}
                    </div>
                </td>
                <td class="h-16 px-4 text-right whitespace-nowrap">
                    <VDropdownEditMenu
                        class="relative inline-flex r-0"
                        :align="'right'"
                        :last="index === query.length - 1 ? true : false"
                    >
                        <li
                            class="cursor-pointer hover:bg-slate-100"
                            @click="handleDetail(data.delivery_id)"
                        >
                            <div class="flex items-center p-3 space-x-2">
                                <span>
                                    <VEdit color="primary" />
                                </span>
                                <span>Detail</span>
                            </div>
                        </li>
                    </VDropdownEditMenu>
                </td>
            </tr>
        </VDataTable>
        <div class="px-4 py-6">
            <VPagination
                :pagination="pagination"
                @next="nextPaginate"
                @previous="previousPaginate"
            />
        </div>
    </div>
    <VAlert
        :open-dialog="openAlert"
        @closeAlert="closeAlert"
        @submitAlert="deleteHandle"
        type="danger"
        :headerLabel="alertData.headerLabel"
        :content-label="alertData.contentLabel"
        :close-label="alertData.closeLabel"
        :submit-label="alertData.submitLabel"
    />
    <!-- <VModalForm :data="itemSelected" :update-action="updateAction" :open-dialog="openModalForm" @close="closeModalForm"
        :additional="additional" @successSubmit="successSubmit" ref="modalForm" /> -->
</template>

<script>
export default {
    layout: AppLayout,
};
</script>
<script setup>
import axios from "axios";
import dayjs from "dayjs";
import { notify } from "notiwind";
import { string, object } from "vue-types";
import { Head } from "@inertiajs/vue3";
import { ref, onMounted, reactive } from "vue";
import AppLayout from "@/layouts/apps.vue";
import debounce from "@/composables/debounce";
import VDropdownEditMenu from "@/components/VDropdownEditMenu/index.vue";
import VDataTable from "@/components/VDataTable/index.vue";
import VPagination from "@/components/VPagination/index.vue";
import VBreadcrumb from "@/components/VBreadcrumb/index.vue";
import VLoading from "@/components/VLoading/index.vue";
import VEmpty from "@/components/src/icons/VEmpty.vue";
import VButton from "@/components/VButton/index.vue";
import VBadge from "@/components/VBadge/index.vue";
import VAlert from "@/components/VAlert/index.vue";
import VEdit from "@/components/src/icons/VEdit.vue";
import VTrash from "@/components/src/icons/VTrash.vue";
import VFilter from "./Filter.vue";
// import VModalForm from './ModalForm.vue';
import { router } from "@inertiajs/vue3";

const query = ref([]);
const filter = ref({});
const searchFilter = ref("");
const dateFilter = ref("");
const updateAction = ref(false);
const openModalForm = ref(false);
const breadcrumb = [
    {
        name: "Dashboard",
        active: false,
        to: route("dashboard.index"),
    },
    {
        name: "Manajemen Pengiriman",
        active: false,
    },
    {
        name: "Data Pengiriman",
        active: true,
    },
];

const successSubmit = () => {
    isLoading.value = true;
    getData(pagination.value.current_page);
};

const pagination = ref({
    count: "",
    current_page: 1,
    per_page: "",
    total: 0,
    total_pages: 1,
});
const alertData = reactive({
    headerLabel: "",
    contentLabel: "",
    closeLabel: "",
    submitLabel: "",
});
const itemSelected = ref({});
const openAlert = ref(false);
const heads = [
    "No",
    "Status Delivery",
    "Status Unload",
    "No Pengiriman",
    "No SKJB",
    "Waktu Pengiriman",
    "Waktu Loading",
    "Waktu Unloading",
    "Unit",
    "Armada",
    "Driver & Asisten",
    "Tujuan",
    "Car Unit",
    "",
];
const isLoading = ref(true);

const props = defineProps({
    title: string(),
    additional: object(),
});

const getData = debounce(async (page) => {
    axios
        .get(route("deliveries.sjkb-loading.getdata"), {
            params: {
                page: page,
                search: searchFilter.value,

                start_loading_in: filter.value.start_loading_in
                    ? filter.value.start_loading_in
                    : "",
                end_loading_in: filter.value.end_loading_in
                    ? filter.value.end_loading_in
                    : "",

                start_unloading_in: filter.value.start_unloading_in
                    ? filter.value.start_unloading_in
                    : "",
                end_unloading_in: filter.value.end_unloading_in
                    ? filter.value.end_unloading_in
                    : "",

                start_delivery_date: filter.value.start_delivery_date
                    ? filter.value.start_delivery_date
                    : "",
                end_delivery_date: filter.value.end_delivery_date
                    ? filter.value.end_delivery_date
                    : "",

                // unloading_in: filter.value.unloading_in ? filter.value.unloading_in : "",
                delivery_date: filter.value.delivery_date
                    ? filter.value.delivery_date
                    : "",
                destination_loading: filter.value.destination_loading
                    ? filter.value.destination_loading
                    : "",
                destination_unloading: filter.value.destination_unloading
                    ? filter.value.destination_unloading
                    : "",
                trailer_id: filter.value.trailer_id
                    ? filter.value.trailer_id
                    : "",
                driver_id: filter.value.driver_id ? filter.value.driver_id : "",
                assistant_driver_id: filter.value.assistant_driver_id
                    ? filter.value.assistant_driver_id
                    : "",
                delivery_status: filter.value.delivery_status,
                unload_status: filter.value.unload_status,
                // date: filter.value ? filter.value : "",
            },
        })
        .then((res) => {
            query.value = res.data.data;
            pagination.value = res.data.meta.pagination;
        })
        .catch((res) => {
            notify(
                {
                    type: "error",
                    group: "top",
                    text: res.response.data.message,
                },
                2500
            );
        })
        .finally(() => (isLoading.value = false));
}, 500);

const exportExcel = () => {
    axios
        .get(route("deliveries.sjkb-loading.export-excel"), {
            params: {
                // page: page,
                search: searchFilter.value,

                start_loading_in: filter.value.start_loading_in
                    ? filter.value.start_loading_in
                    : "",
                end_loading_in: filter.value.end_loading_in
                    ? filter.value.end_loading_in
                    : "",

                start_unloading_in: filter.value.start_unloading_in
                    ? filter.value.start_unloading_in
                    : "",
                end_unloading_in: filter.value.end_unloading_in
                    ? filter.value.end_unloading_in
                    : "",

                start_delivery_date: filter.value.start_delivery_date
                    ? filter.value.start_delivery_date
                    : "",
                end_delivery_date: filter.value.end_delivery_date
                    ? filter.value.end_delivery_date
                    : "",

                // unloading_in: filter.value.unloading_in ? filter.value.unloading_in : "",
                delivery_date: filter.value.delivery_date
                    ? filter.value.delivery_date
                    : "",
                destination_loading: filter.value.destination_loading
                    ? filter.value.destination_loading
                    : "",
                destination_unloading: filter.value.destination_unloading
                    ? filter.value.destination_unloading
                    : "",
                trailer_id: filter.value.trailer_id
                    ? filter.value.trailer_id
                    : "",
                driver_id: filter.value.driver_id ? filter.value.driver_id : "",
                assistant_driver_id: filter.value.assistant_driver_id
                    ? filter.value.assistant_driver_id
                    : "",
                delivery_status: filter.value.delivery_status,
                unload_status: filter.value.unload_status,
                // date: filter.value ? filter.value : "",
            },
            responseType: "blob", // Ini penting agar respons diinterpretasikan sebagai biner
        })
        .then((res) => {
            if (res.data.type === "application/json") {
                const reader = new FileReader();
                reader.onload = () => {
                    const result = JSON.parse(reader.result);
                    notify(
                        {
                            type: "error",
                            group: "top",
                            text: result.meta.message,
                        },
                        2500
                    );
                };
                reader.readAsText(res.data);
            } else {
                // Respons adalah file biner, berarti unduhan sukses
                const url = window.URL.createObjectURL(new Blob([res.data]));
                const link = document.createElement("a");
                link.href = url;
                link.setAttribute("download", "sjkb-loading-unit.xlsx"); // Nama file yang diunduh
                document.body.appendChild(link);
                link.click();
                link.remove();

                notify(
                    {
                        type: "success",
                        group: "top",
                        text: "File berhasil diunduh",
                    },
                    2500
                );
            }
        })
        .catch((res) => {
            console.log("Error", res);
            notify(
                {
                    type: "error",
                    group: "top",
                    text: "Terjadi kesalahan saat mengunduh file",
                },
                2500
            );
        })
        .finally(() => (isLoading.value = false));
};

const generateExcel = () => {
    isLoading.value = true;
    exportExcel();
};

const nextPaginate = () => {
    pagination.value.current_page += 1;
    isLoading.value = true;
    getData(pagination.value.current_page);
};

const previousPaginate = () => {
    pagination.value.current_page -= 1;
    isLoading.value = true;
    getData(pagination.value.current_page);
};

const searchHandle = (search) => {
    searchFilter.value = search;
    isLoading.value = true;
    getData(1);
};

const applyFilter = (data) => {
    filter.value = data;
    isLoading.value = true;
    getData();
};

const clearFilter = (data) => {
    filter.value = data;
    isLoading.value = true;
    getData();
};

const closeAlert = () => {
    itemSelected.value = ref({});
    openAlert.value = false;
};

const handleDetail = (id) => {
    router.visit(route("deliveries.detail.loading.index", { id: id }));
};

const deleteHandle = async () => {
    axios
        .delete(
            route("deliveries.actived.delete", { id: itemSelected.value.id })
        )
        .then((res) => {
            notify(
                {
                    type: "success",
                    group: "top",
                    text: res.data.meta.message,
                },
                2500
            );
            openAlert.value = false;
            isLoading.value = true;
            getData(pagination.value.current_page);
        })
        .catch((res) => {
            notify(
                {
                    type: "error",
                    group: "top",
                    text: res.response.data.message,
                },
                2500
            );
        });
};

onMounted(() => {
    getData(1);
});
</script>
