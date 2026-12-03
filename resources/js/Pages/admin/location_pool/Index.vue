<script>
export default {
    layout: AppLayout,
};
</script>
<script setup>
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
import VButton from "@/components/VButton/index.vue";
import VBadge from "@/components/VBadge/index.vue";
import VAlert from "@/components/VAlert/index.vue";
import VEdit from "@/components/src/icons/VEdit.vue";
import VTrash from "@/components/src/icons/VTrash.vue";
import VModalForm from "./ModalForm.vue";

const query = ref([]);
const searchFilter = ref("");
const breadcrumb = [
    {
        name: "Dashboard",
        active: false,
        to: route("dashboard.index"),
    },
    {
        name: "Manajemen Lokasi Pool",
        active: false,
    },
    {
        name: "Data Lokasi Pool",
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

const updateAction = ref(false);
const itemSelected = ref({});
const openAlert = ref(false);
const openModalForm = ref(false);
const heads = [
    "No",
    "Kode",
    "Nama",
    "Tipe",
    "Keterangan",
    "Lokasi Pemberhentian",
    "Lokasi",
    "Status",
    "",
];
const isLoading = ref(true);

const props = defineProps({
    title: string(),
});

const getData = debounce(async (page) => {
    axios
        .get(route("location-pool.getdata"), {
            params: {
                page: page,
                search: searchFilter.value,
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

const handleAddModalForm = () => {
    updateAction.value = false;
    openModalForm.value = true;
};

const handleEditModal = (data) => {
    updateAction.value = true;
    itemSelected.value = data;
    openModalForm.value = true;
};

const successSubmit = () => {
    isLoading.value = true;
    getData(pagination.value.current_page);
};

const closeModalForm = () => {
    itemSelected.value = ref({});
    openModalForm.value = false;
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

const deleteHandle = async () => {
    axios
        .delete(route("drivers.delete", { id: itemSelected.value.id }))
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

const poolType = (type) => {
    switch (type) {
        case "keberangkatan":
            return "Keberangkatan";
        case "pool":
            return "Rest Point";
        case "loading":
            return "Loading";
        case "unloading":
            return "Unloading";
        case "pool_after_loading":
            return "Rest Point Loading -> UnLoading";
        case "pulang":
            return "Pulang";
        default:
            return "Unknown";
    }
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
            Lokasi Pool
        </h1>
    </div>
    <div
        class="bg-white border rounded-sm shadow-lg border-slate-200"
        :class="isLoading && 'min-h-[40vh] sm:min-h-[50vh]'"
    >
        <header class="items-center justify-between block px-4 py-6 sm:flex">
            <h2 class="font-semibold text-slate-800">
                All Location Pool
                <span class="text-slate-400 !font-medium ml"
                    >({{ pagination.total }})</span
                >
            </h2>
            <div
                class="flex justify-end mt-3 space-x-2 sm:mt-0 sm:justify-between"
            >
                <!-- Filter -->
                <!-- <VFilter @search="searchHandle" /> -->
                <VButton
                    label="Tambah Lokasi"
                    type="primary"
                    @click="handleAddModalForm"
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
                <td class="h-16 px-4 whitespace-nowrap font-semibold">
                    {{ data.code ?? "-" }}
                </td>
                <td class="h-16 px-4 whitespace-nowrap">{{ data.name }}</td>
                <td class="h-16 px-4 whitespace-nowrap">
                    {{ data.type_area }}
                </td>
                <td class="h-16 px-4 whitespace-nowrap">
                    {{ data.description ?? "-" }}
                </td>
                <td class="h-16 px-4 whitespace-nowrap">
                    {{ poolType(data.pool_type) }}
                </td>
                <td class="h-24 px-4 whitespace-nowrap">
                    <div v-if="data.latitude && data.longitude">
                        <p class="mb-3">
                            Lat : {{ data.latitude }} <br />
                            Long : {{ data.longitude }} <br />
                        </p>
                        <a
                            :href="`https://www.google.com/maps/place/${data.latitude},${data.longitude}`"
                            target="_blank"
                            class="bg-sky-500 text-white px-2 py-2 rounded-full text-xs"
                        >
                            Lihat Peta
                        </a>
                    </div>
                    <p v-else>-</p>
                </td>
                <td class="h-16 px-4 whitespace-nowrap">
                    <VBadge
                        :color="data.is_active ? 'success' : 'danger'"
                        :text="data.is_active ? 'Aktif' : 'Tidak Aktif'"
                    />
                </td>
                <td class="h-16 px-4 text-right whitespace-nowrap">
                    <VDropdownEditMenu
                        class="relative inline-flex r-0"
                        :align="'right'"
                        :last="index === query.length - 1 ? true : false"
                    >
                        <li
                            class="cursor-pointer hover:bg-slate-100"
                            @click="handleEditModal(data)"
                        >
                            <div class="flex items-center p-3 space-x-2">
                                <span>
                                    <VEdit color="primary" />
                                </span>
                                <span>Edit</span>
                            </div>
                        </li>
                        <!-- <li class="cursor-pointer hover:bg-slate-100">
                            <div
                                class="flex items-center justify-between p-3 space-x-2"
                                @click="alertDelete(data)"
                            >
                                <span>
                                    <VTrash color="danger" />
                                </span>
                                <span>Delete</span>
                            </div>
                        </li> -->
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
    <VModalForm
        :data="itemSelected"
        :update-action="updateAction"
        :open-dialog="openModalForm"
        @close="closeModalForm"
        @successSubmit="successSubmit"
        :additional="additional"
    />
</template>
