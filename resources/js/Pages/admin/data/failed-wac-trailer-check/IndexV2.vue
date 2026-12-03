<template>
    <Head :title="props.title" />
    <VBreadcrumb :routes="breadcrumb" />
    <div class="flex items-center justify-between mb-4 sm:mb-6">
        <h1 class="text-2xl font-bold md:text-3xl text-slate-800">
            Data Pengecekan Armada Gagal
        </h1>
    </div>
    <div
        class="bg-white border rounded-sm shadow-lg border-slate-200"
        :class="isLoading && 'min-h-[40vh] sm:min-h-[50vh]'"
    >
        <header class="items-center justify-between block px-4 py-6 sm:flex">
            <h2 class="font-semibold text-slate-800">
                Data Pengecekan Armada Gagal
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
            <tr
                class="align-top"
                v-for="(data, index) in query"
                :key="index"
                v-else
            >
                <td class="h-16 px-4 whitespace-nowrap">{{ index + 1 }}</td>

                <td class="h-16 px-4 whitespace-nowrap">
                    {{ data.delivery_number }}
                </td>
                <td class="h-16 px-4 whitespace-nowrap">
                    {{ data.delivery_date }}
                </td>
                <td class="h-16 px-4 whitespace-nowrap">
                    {{ data.plate_number }}
                </td>
                <td class="h-16 px-4 whitespace-nowrap">
                    {{ data.type }}
                </td>
                <td class="h-16 px-4 whitespace-nowrap">
                    {{ data.driver }}
                </td>
                <td class="h-16 px-4 whitespace-nowrap">
                    {{ data.assistant_driver }}
                </td>

                <td class="px-4 py-3">
                    <div
                        v-if="
                            data.trailerCheckQuestions.length == 0 &&
                            Object.values(data.deliveryTrailerChecks).every(
                                (check) => {
                                    return (
                                        Array.isArray(check.trailerCheck) &&
                                        check.trailerCheck.length === 0
                                    );
                                }
                            )
                        "
                    >
                        <span class="font-medium text-green-500">OKE</span>
                    </div>

                    <!-- Keberangkatan -->
                    <div
                        v-if="data.trailerCheckQuestions.length != 0"
                        class="mb-3"
                    >
                        <p class="mb-1 font-bold">Keberangkatan</p>
                        <div class="flex gap-5">
                            <div
                                v-for="(
                                    trailerCheck, index
                                ) in data.trailerCheckQuestions"
                                :key="index"
                            >
                                <p class="font-semibold">
                                    {{ trailerCheck.question_name }}
                                </p>
                                <p class="text-sm text-gray-500">
                                    Catatan: {{ trailerCheck.note }}
                                </p>
                                <div
                                    v-for="(
                                        dt, dtIndex
                                    ) in trailerCheck.answers"
                                    :key="dtIndex"
                                    class="mt-1"
                                >
                                    <span class="font-medium"
                                        >• {{ dt.question }}</span
                                    >
                                    <br />
                                    <span
                                        class="ml-3 capitalize"
                                        :class="
                                            dt.answer_value == 1
                                                ? 'text-teal-600'
                                                : 'text-rose-600'
                                        "
                                    >
                                        {{ dt.answer_text }}
                                    </span>
                                </div>
                            </div>
                        </div>
                    </div>

                    <!-- Pengecekan di Pool -->
                    <div
                        v-for="(
                            trailerCheck, index
                        ) in data.deliveryTrailerChecks"
                        :key="index"
                    >
                        <div
                            v-if="trailerCheck.trailerCheck.length > 0"
                            class="mb-2"
                        >
                            <p class="mb-1 font-bold">
                                {{ trailerCheck.pool_name }}
                            </p>
                        </div>

                        <div class="flex gap-5">
                            <div
                                v-for="(
                                    dt, dtIndex
                                ) in trailerCheck.trailerCheck"
                                :key="dtIndex"
                            >
                                <p class="font-semibold">
                                    {{ dt.question_name }}
                                </p>
                                <p class="text-sm text-gray-500">
                                    Catatan: {{ dt.note }}
                                </p>
                                <div
                                    v-for="(answer, ansIndex) in dt.answers"
                                    :key="ansIndex"
                                    class="mt-1"
                                >
                                    <span class="font-medium"
                                        >• {{ answer.question }}</span
                                    >
                                    <br />
                                    <span
                                        class="ml-3 capitalize"
                                        :class="
                                            answer.answer_value == 1
                                                ? 'text-teal-600'
                                                : 'text-rose-600'
                                        "
                                    >
                                        {{ answer.answer_text }}
                                    </span>
                                </div>
                            </div>
                        </div>
                    </div>
                </td>
                <td class="h-16 px-4 whitespace-nowrap">
                    <Link
                        :href="
                            route(
                                `deliveries.detail.wac-monitor.index`,
                                data.id
                            )
                        "
                        class="text-blue-500"
                    >
                        Detail</Link
                    >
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
import { Head, Link } from "@inertiajs/vue3";
import { ref, onMounted, reactive } from "vue";
import AppLayout from "@/layouts/apps.vue";
import debounce from "@/composables/debounce";
import VDropdownEditMenu from "@/components/VDropdownEditMenu/index.vue";
import VDataTable from "@/components/VDataTable/index.vue";
import VPagination from "@/components/VPagination/index.vue";
import VBreadcrumb from "@/components/VBreadcrumb/index.vue";
import VLoading from "@/components/VLoading/index.vue";
import VEmpty from "@/components/src/icons/VEmpty.vue";
import VButton from "@/components/VButton/Index.vue";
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
        name: "Data Pengecekan Armada",
        active: true,
        to: route("failed-wac-trailer-check.index"),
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
    // "Tanggal Loading",
    // // "Tanggal Unloading",
    // "Tujuan Loading",
    // "Tujuan Unloading",
    // "No SJKB",
    "No Polisi",
    "Tipe Trailer",
    "Driver",
    "Asisten Driver",
    "Pengecekan",
    "",
];
const isLoading = ref(true);

const props = defineProps({
    title: string(),
    additional: object(),
});

const getData = debounce(async (page) => {
    axios
        .get(route("failed-wac-trailer-check.getdata"), {
            params: {
                search: searchFilter.value,

                start_delivery_date: filter.value.start_delivery_date
                    ? filter.value.start_delivery_date
                    : "",
                end_delivery_date: filter.value.end_delivery_date
                    ? filter.value.end_delivery_date
                    : "",

                driver: filter.value.filter_driver
                    ? filter.value.filter_driver
                    : "",
                assistant_driver: filter.value.filter_assistant_driver
                    ? filter.value.filter_assistant_driver
                    : "",
                page: page,
            },
        })
        .then((res) => {
            query.value = res.data.data;
            console.log(res.data.data);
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
        .get(route("failed-wac-trailer-check.export"), {
            params: {
                search: searchFilter.value,

                start_delivery_date: filter.value.start_delivery_date
                    ? filter.value.start_delivery_date
                    : "",
                end_delivery_date: filter.value.end_delivery_date
                    ? filter.value.end_delivery_date
                    : "",

                driver: filter.value.filter_driver
                    ? filter.value.filter_driver
                    : "",
                assistant_driver: filter.value.filter_assistant_driver
                    ? filter.value.filter_assistant_driver
                    : "",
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
                link.setAttribute("download", "failed-wac-marka.xlsx");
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
    importExcel();
};

onMounted(() => {
    getData(1);
});
</script>
