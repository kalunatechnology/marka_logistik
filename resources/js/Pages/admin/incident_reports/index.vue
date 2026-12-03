<script>
export default {
    layout: AppLayout,
};
</script>
<script setup>
import { defineProps } from "vue";
import dayjs from "dayjs";
import axios from "axios";
import { notify } from "notiwind";
import { string } from "vue-types";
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
import VButton from "@/components/VButton/Index.vue";
import VBadge from "@/components/VBadge/index.vue";
import VAlert from "@/components/VAlert/index.vue";
import VEdit from "@/components/src/icons/VEdit.vue";
import VTrash from "@/components/src/icons/VTrash.vue";
import VFilter from "./Filter.vue";
import { router } from "@inertiajs/vue3";

const query = ref([]);
const searchFilter = ref("");
const filter = ref({});
const breadcrumb = [
    {
        name: "Dashboard",
        active: false,
        to: route("dashboard.index"),
    },
    {
        name: "Manajemen Pelaporan",
        active: false,
    },
    {
        name: "Data Informasi Abnormal Perjalanan",
        active: true,
    },
];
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
const isLoading = ref(true);
const heads = [
    "No",
    "Tanggal Pelaporan",
    "Nomor Pengiriman",
    "Nama Driver",
    "Judul Pelaporan",
    "Jenis Pelaporan",
    "Status",
    "",
];

const props = defineProps({
    title: string(),
});

const formattedDate = (data) => {
    return `${dayjs(data).format("D MMMM YYYY, HH:mm")}`;
};

const getData = debounce(async (page) => {
    axios
        .get(route("incidents.getdata"), {
            params: {
                page: page,
                // search: searchFilter.value
                start_date: filter.value.start_date,
                end_date: filter.value.end_date,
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

const applyFilter = (data) => {
    filter.value = data;
    isLoading.value = true;
    getData(1);
};

const clearFilter = (data) => {
    filter.value = data;
    isLoading.value = true;
    getData(1);
};
const exportExcel = () => {
    axios
        .get(route("incidents.export"), {
            params: {
                start_date:
                    filter.value.start_date == undefined
                        ? ""
                        : filter.value.start_date,
                end_date:
                    filter.value.end_date == undefined
                        ? ""
                        : filter.value.end_date,
            },
            responseType: "blob", // Ini penting agar respons diinterpretasikan sebagai biner
        })
        .then((res) => {
            if (res.data.type === "application/json") {
                // Respons adalah JSON, berarti ada kesalahan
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
                link.setAttribute("download", "bsp-daily-cc-readiness.xlsx"); // Nama file yang diunduh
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

// const handleCreate = () => {
//     router.visit(route('drivers.create'));
// }

const handleDetail = (data) => {
    router.visit(route("incidents.detail", { id: data.id }));
};

const alertDelete = (data) => {
    itemSelected.value = data;
    openAlert.value = true;
    alertData.headerLabel = "Anda yakin ingin menghapus?";
    alertData.contentLabel =
        "Semua data yang berkaitan dengan data ini akan terhapus, dan tidak bisa dikembalikan lagi.";
    alertData.closeLabel = "Cancel";
    alertData.submitLabel = "Delete";
};

const closeAlert = () => {
    itemSelected.value = ref({});
    openAlert.value = false;
};

const truncated = (text, stop) => {
    return text.slice(0, stop) + (stop < text.length ? "..." : "");
};

const deleteHandle = async () => {
    axios
        .delete(route("incidents.delete", { id: itemSelected.value.id }))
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
            openAlert.value = false;
            const result = res.response.data;
            const metaError = res.response.data.meta?.error;
            if (result.hasOwnProperty("errors")) {
                formError.value = ref({});
                Object.keys(result.errors).map((key) => {
                    formError.value[key] = result.errors[key].toString();
                });
            }

            if (metaError) {
                notify(
                    {
                        type: "error",
                        group: "top",
                        text: metaError,
                    },
                    2500
                );
            } else {
                notify(
                    {
                        type: "error",
                        group: "top",
                        text: result.message,
                    },
                    2500
                );
            }
        });
};

onMounted(() => {
    getData(1);
});
</script>

<template>
    <Head :title="props.title" />
    <VBreadcrumb :routes="breadcrumb" />
    <div class="flex items-center justify-between mb-4 sm:mb-6">
        <h1 class="text-2xl font-bold md:text-3xl text-slate-800">
            Informasi Abnormal Perjalanan Driver
        </h1>
    </div>
    <div
        class="bg-white border rounded-sm shadow-lg border-slate-200"
        :class="isLoading && 'min-h-[40vh] sm:min-h-[50vh]'"
    >
        <header class="items-center justify-between block px-4 py-6 sm:flex">
            <h2 class="font-semibold text-slate-800">
                All Informasi Abnormal Perjalanan Driver
                <span class="text-slate-400 !font-medium ml"
                    >({{ pagination.total }})</span
                >
            </h2>
            <div
                class="flex justify-end mt-3 space-x-2 sm:mt-0 sm:justify-between"
            >
                <!-- Filter -->
                <VFilter @apply="applyFilter" @clear="clearFilter" />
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
                    {{ data.created_at }}
                </td>

                <td class="h-16 px-4 whitespace-nowrap">
                    {{
                        data.delivery.delivery_number == null
                            ? "Tidak dalam pengiriman"
                            : data.delivery.delivery_number
                    }}
                </td>

                <td class="h-16 px-4 whitespace-nowrap">
                    {{ data.createdBy.name }}
                </td>
                <td class="h-16 px-4 whitespace-nowrap">
                    {{ truncated(data.title, 10) }}
                </td>
                <td class="h-16 px-4 whitespace-nowrap">
                    <span
                        :class="{
                            'bg-gray-300  text-slate-800 px-2 py-1 rounded-full':
                                data.type === 'general',
                            'bg-yellow-400 text-white px-2 py-1 rounded-full':
                                data.type === 'medium',
                            'bg-red-500 text-white px-2 py-1 rounded-full':
                                data.type === 'urgent',
                        }"
                    >
                        {{ data.type }}
                    </span>
                </td>
                <td class="h-16 px-4 whitespace-nowrap">
                    <span
                        :class="{
                            'bg-red-500 text-white px-2 py-1 rounded-full':
                                data.status === 'open',
                            'bg-yellow-500 text-white px-2 py-1 rounded-full':
                                data.status === 'process',
                            'bg-blue-500 text-white px-2 py-1 rounded-full':
                                data.status === 'review',
                            'bg-purple-500 text-white px-2 py-1 rounded-full':
                                data.status === 'resolved',
                            'bg-green-500 text-white px-2 py-1 rounded-full':
                                data.status === 'close',
                        }"
                    >
                        {{ data.status }}
                    </span>
                </td>
                <!-- <td class="h-16 px-4 whitespace-nowrap"> {{ data.is_active_work ? 'Working' : '-' }} </td> -->
                <td class="h-16 px-4 text-right whitespace-nowrap">
                    <VDropdownEditMenu
                        class="relative inline-flex r-0"
                        :align="'right'"
                        :last="index === query.length - 1 ? true : false"
                    >
                        <li
                            class="cursor-pointer hover:bg-slate-100"
                            @click="handleDetail(data)"
                        >
                            <div class="flex items-center p-3 space-x-2">
                                <span>
                                    <VEdit color="primary" />
                                </span>
                                <span>Detail</span>
                            </div>
                        </li>
                        <li class="cursor-pointer hover:bg-slate-100">
                            <div
                                class="flex items-center justify-between p-3 space-x-2"
                                @click="alertDelete(data)"
                            >
                                <span>
                                    <VTrash color="danger" />
                                </span>
                                <span>Delete</span>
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
</template>
