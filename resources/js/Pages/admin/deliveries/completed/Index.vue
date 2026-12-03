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
import VAlert from "@/components/VAlert/index.vue";
import VEdit from "@/components/src/icons/VEdit.vue";
import VFilter from "./Filter.vue";
// import VModalForm from './ModalForm.vue';
import { router } from "@inertiajs/vue3";

const query = ref([]);
const filter = ref({});
const searchFilter = ref("");
const sortBy = ref("oldest")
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
    "QR Code",
    "Tanggal Pengiriman",
    "Nomor Pengiriman",
    "Armada",
    "Driver",
    "Assisten Driver",
    "Tujuan",
    "",
];
const isLoading = ref(true);

const props = defineProps({
    title: string(),
    additional: object(),
});

const getData = debounce(async (page) => {
    axios
        .get(route("deliveries.completed.getdata"), {
            params: {
                page: page,
                search: searchFilter.value,
                date: filter.value.date,
                sort: sortBy.value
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
    if (filter.value.date) {
        filter.value.date = dayjs(filter.value.date).format("YYYY-MM-DD");
    }

    isLoading.value = true;
    getData();
};

const sortFilter = (data) => {
    sortBy.value = data;
    isLoading.value = true;
    getData();
}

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

<template>
    <Head :title="props.title" />
    <VBreadcrumb :routes="breadcrumb" />
    <div class="flex items-center justify-between mb-4 sm:mb-6">
        <h1 class="text-2xl font-bold md:text-3xl text-slate-800">
            Pengiriman Selesai
        </h1>
    </div>
    <div
        class="bg-white border rounded-sm shadow-lg border-slate-200"
        :class="isLoading && 'min-h-[40vh] sm:min-h-[50vh]'"
    >
        <header class="items-center justify-between block px-4 py-6 sm:flex">
            <h2 class="font-semibold text-slate-800">
                Pengiriman Selesai
                <span class="text-slate-400 !font-medium ml"
                    >({{ pagination.total }})</span
                >
            </h2>
            <div class="flex gap-2">
                <VFilter
                    @search="searchHandle"
                    @apply="applyFilter"
                    @clear="clearFilter"
                    @sort="sortFilter"
                    :additional="additional"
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
                    <QRCode
                        :value="`delivery-` + data.delivery_number"
                        :options="{ width: 60 }"
                    ></QRCode>
                </td>
                <td class="h-16 px-4 whitespace-nowrap">
                    <span class="font-semibold">Mulai</span> : <br />
                    {{ data.start_date }} <br />
                    <span class="font-semibold">Selesai</span> : <br />
                    {{ data.end_date }}
                </td>
                <td
                    class="h-16 px-4 whitespace-nowrap text-sky-600 underline cursor-pointer"
                    @click="handleDetail(data.id)"
                >
                    {{ data.delivery_number }}
                </td>

                <td class="h-16 px-4 whitespace-nowrap">
                    {{ data.trailer_plate_number }}
                </td>
                <td class="h-16 px-4 whitespace-nowrap">{{ data.driver }}</td>
                <td class="h-16 px-4 whitespace-nowrap">
                    {{ data.asisstant_driver }}
                </td>
                <td class="h-16 px-4 whitespace-nowrap">
                    {{ data.destination_loading }} <br />
                    -> {{ data.destination_unloading }}
                </td>
                <td class="h-16 px-4 text-right whitespace-nowrap">
                    <VDropdownEditMenu
                        class="relative inline-flex r-0"
                        :align="'right'"
                        :last="index === query.length - 1 ? true : false"
                    >
                        <li
                            class="cursor-pointer hover:bg-slate-100"
                            @click="handleDetail(data.id)"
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
