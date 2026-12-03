<template>
    <Head :title="props.title" />
    <VBreadcrumb :routes="breadcrumb" />
    <div class="flex items-center justify-between mb-4 sm:mb-6">
        <h1 class="text-2xl font-bold md:text-3xl text-slate-800">
            Data APD & Kesehatan
        </h1>
    </div>
    <div
        class="w-full overflow-hidden bg-white border rounded-sm shadow-lg border-slate-200"
        :class="isLoading && 'min-h-[40vh] sm:min-h-[50vh]'"
    >
        <header class="flex flex-wrap items-center justify-between gap-3 px-4 py-6">
            <h2 class="font-semibold text-slate-800">
                Data APD & Kesehatan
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
                    label="Generate Excel"
                    type="primary"
                    @click="generateExcel"
                    class="mt-auto"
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

                <td class="h-16 px-4 whitespace-nowrap">
                    {{ data.delivery_number }}
                </td>
                <td class="h-16 px-4 whitespace-nowrap">
                    {{ data.delivery_date }}
                </td>
                <td class="h-16 px-4 whitespace-nowrap">
                    {{ data.driver }}
                </td>
                <td class="h-16 px-4 whitespace-nowrap">
                    {{ data.is_assistant == 1 ? "Asisten Driver" : "Driver" }}
                </td>
                <td class="h-16 px-4 whitespace-nowrap">
                    {{ data.created_at }}
                </td>
                <td class="h-16 px-4 whitespace-nowrap">
                    {{ data.temperature }}° C
                </td>

                <td class="h-16 px-4 whitespace-nowrap">
                    {{ data.blood_pressure_sistolik }} /
                    {{ data.blood_pressure_diastolik }}
                </td>
                <td class="h-16 px-4 whitespace-nowrap">
                    {{ data.alcohol == 0 ? "Good" : "Not Good" }}
                </td>
                <td class="h-16 px-4 whitespace-nowrap">
                    {{ data.responsibility }}
                </td>
                <td class="h-16 px-4 whitespace-nowrap">
                    {{ data.status_health == 1 ? "Good" : "Not Good" }}
                </td>
                <td class="h-16 px-4 whitespace-nowrap">
                    {{ data.uniform == 1 ? "Good" : "Not Good" }}
                </td>
                <td class="h-16 px-4 whitespace-nowrap">
                    {{ data.glove == 1 ? "Good" : "Not Good" }}
                </td>
                <td class="h-16 px-4 whitespace-nowrap">
                    {{ data.helm == 1 ? "Good" : "Not Good" }}
                </td>
                <td class="h-16 px-4 whitespace-nowrap">
                    {{ data.shoes == 1 ? "Good" : "Not Good" }}
                </td>
                <td class="h-16 px-4 whitespace-nowrap">
                    {{ data.status_apd == 1 ? "Good" : "Not Good" }}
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
import route from "ziggy-js";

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
        name: "Manajemen Data",
        active: false,
    },
    {
        name: "Data APD & Kesehatan",
        active: true,
        to: route("delivery-driver-check.index"),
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
    "No Pengiriman",
    "Tanggal Pengiriman",
    "Nama",
    "Status Driver",
    "Waktu Pengecekan",
    "Temperatur Suhu",
    "Tekanan Darah",
    "Kadar Alkohol",
    "Ready2Drive",
    "Status Kesehatan",
    "Seragam",
    "Sarung Tangan",
    "Helm",
    "Sepatu",
    "Status APD",
];
const isLoading = ref(true);

const props = defineProps({
    title: string(),
    additional: object(),
});

const getData = debounce(async (page) => {
    axios
        .get(route("delivery-driver-check.getdata"), {
            params: {
                page: page,
                search: searchFilter.value,

                start_created_at: filter.value.start_created_at
                    ? filter.value.start_created_at
                    : "",
                end_created_at: filter.value.end_created_at
                    ? filter.value.end_created_at
                    : "",

                start_delivery_date: filter.value.start_delivery_date
                    ? filter.value.start_delivery_date
                    : "",
                end_delivery_date: filter.value.end_delivery_date
                    ? filter.value.end_delivery_date
                    : "",

                filter_status_health: filter.value.filter_status_health
                    ? filter.value.filter_status_health
                    : "",
                filter_status_apd: filter.value.filter_status_apd
                    ? filter.value.filter_status_apd
                    : "",
                filter_is_assistant: filter.value.filter_is_assistant
                    ? filter.value.filter_is_assistant
                    : "",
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
    console.log(filter.value);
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
    router.visit(route("deliveries.detail.index", { id: id }));
};

const importExcel = () => {
    axios
        .get(route("delivery-driver-check.export"), {
            params: {
                search: searchFilter.value,

                start_created_at: filter.value.start_created_at
                    ? filter.value.start_created_at
                    : "",
                end_created_at: filter.value.end_created_at
                    ? filter.value.end_created_at
                    : "",

                start_delivery_date: filter.value.start_delivery_date
                    ? filter.value.start_delivery_date
                    : "",
                end_delivery_date: filter.value.end_delivery_date
                    ? filter.value.end_delivery_date
                    : "",

                filter_status_health: filter.value.filter_status_health
                    ? filter.value.filter_status_health
                    : null,
                filter_status_apd: filter.value.filter_status_apd
                    ? filter.value.filter_status_apd
                    : null,
                filter_is_assistant: filter.value.filter_is_assistant
                    ? filter.value.filter_is_assistant
                    : null,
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
                const url = window.URL.createObjectURL(new Blob([res.data]));
                const link = document.createElement("a");
                link.href = url;
                link.setAttribute("download", "data-apd-kesehatan.xlsx");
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
    importExcel();
};

onMounted(() => {
    getData(1);
});
</script>
