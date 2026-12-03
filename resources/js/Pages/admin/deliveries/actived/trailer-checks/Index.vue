<script>
export default {
    layout: AppLayout,
};
</script>
<script setup>
import axios from "axios";
import { notify } from "notiwind";
import { reactive, ref, onMounted } from "vue";
import { router } from "@inertiajs/vue3";
import { integer, object, string } from "vue-types";
import { Head } from "@inertiajs/vue3";
import debounce from "@/composables/debounce";
import AppLayout from "@/layouts/apps.vue";
import VDataTable from "@/components/VDataTable/index.vue";
import VPagination from "@/components/VPagination/index.vue";
import VDropdownEditMenu from "@/components/VDropdownEditMenu/index.vue";
import VBreadcrumb from "@/components/VBreadcrumb/index.vue";
import VSidebarDetailDelivery from "@/components/VSidebarDetailDelivery/index.vue";
import VEmpty from "@/components/src/icons/VEmpty.vue";
import VTrash from "@/components/src/icons/VTrash.vue";
import VLoading from "@/components/VLoading/index.vue";
import VAlert from "@/components/VAlert/index.vue";
import VDetail from "@/components/src/icons/VDetail.vue";

const query = ref([]);
const searchFilter = ref("");
const breadcrumb = [
    {
        name: "Dashboard",
        active: false,
        to: route("dashboard.index"),
    },
    {
        name: "Pengiriman Aktif",
        active: false,
        to: route("deliveries.actived.index"),
    },
    {
        name: "Data Pengiriman",
        active: false,
        to: route("deliveries.actived.index"),
    },
    {
        name: "Walk Around Check",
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
    "Nama Pool",
    "Waktu",
    "Posisi",
    "Status Pool",
    "Status Pengecekan",
    "",
];
const isLoading = ref(true);

const props = defineProps({
    title: string(),
    additional: object(),
});

const getData = debounce(async (page) => {
    axios
        .get(
            route("deliveries.detail.trailer-check.get-data", {
                id: props.additional.id,
            }),
            {
                params: {
                    page: page,
                    search: searchFilter.value,
                },
            }
        )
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

const handleDetail = (data) => {
    router.visit(
        route("deliveries.detail.trailer-check.show", {
            delivery_id: props.additional.id,
            id: data.id,
        })
    );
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

const alertDelete = (data) => {
    itemSelected.value = data;
    openAlert.value = true;
    alertData.headerLabel = "Are you sure to delete this?";
    alertData.contentLabel = "You won't be able to revert this!";
    alertData.closeLabel = "Cancel";
    alertData.submitLabel = "Delete";
};

const closeAlert = () => {
    itemSelected.value = ref({});
    openAlert.value = false;
};

const deletePool = async () => {
    axios
        .delete(
            route("deliveries.detail.trailer-check.delete", {
                delivery_id: props.additional.id,
                id: itemSelected.value.id,
            })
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
    <Head :title="title"></Head>
    <VBreadcrumb :routes="breadcrumb" />
    <div class="flex items-center justify-between mb-2 sm:mb-3">
        <h1 class="text-2xl font-bold md:text-3xl text-slate-800">
            Pengiriman
        </h1>
    </div>
    <div class="mb-4 sm:mb-6">
        <p class="text-md md:text:lg text-slate-800">
            Nomor Penugasan :
            {{ props.additional.delivery.data.delivery_number }}
        </p>
        <p class="text-md md:text:lg text-slate-800">
            Armada : {{ props.additional.delivery.data.trailer }}
        </p>
        <p class="text-md md:text:lg text-slate-800">
            Driver : {{ props.additional.delivery.data.driver_name }}
        </p>
        <p class="text-md md:text:lg text-slate-800">
            Asisten Driver :
            {{ props.additional.delivery.data.assistant_driver_name }}
        </p>
    </div>

    <!-- Content -->
    <div class="mb-8 bg-white rounded-sm shadow-lg">
        <div class="flex flex-col md:flex-row md:-mr-px">
            <VSidebarDetailDelivery :module="additional.menu" />
            <div class="grow">
                <!-- Panel Header -->
                <div class="border-b">
                    <h2 class="p-6 text-2xl font-bold text-slate-800">
                        Pengecekan Armada Pada Setiap Pool
                    </h2>
                </div>

                <div class="px-6 space-y-6">
                    <!-- Table  -->
                    <section>
                        <header
                            class="items-center justify-between block py-2 sm:flex"
                        ></header>

                        <VDataTable
                            :heads="heads"
                            :isLoading="isLoading"
                            wrapperClass="!px-0"
                        >
                            <tr v-if="isLoading">
                                <td
                                    class="h-[100%] overflow-hidden my-2"
                                    :colspan="heads.length"
                                >
                                    <VLoading />
                                </td>
                            </tr>
                            <tr v-else-if="query.length === 0 && !isLoading">
                                <td
                                    class="my-2 overflow-hidden"
                                    :colspan="heads.length"
                                >
                                    <div
                                        class="flex flex-col items-center w-full my-32"
                                    >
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
                                v-for="(data, index) in query"
                                :key="index"
                                v-else
                            >
                                <td
                                    class="h-16 px-4 capitalize whitespace-nowrap"
                                >
                                    {{ data.pool.name }}
                                    <br />
                                    {{ data.pool.type_area }}
                                </td>

                                <td
                                    class="h-16 px-4 capitalize whitespace-nowrap"
                                >
                                    {{ data.checked_date ?? "-" }}
                                </td>
                                <td
                                    class="h-16 px-4 capitalize whitespace-nowrap"
                                >
                                    Lat : {{ data.latitude ?? "-" }} <br />
                                    Long : {{ data.longitude ?? "-" }} <br />

                                    <!-- tombol lihat peta -->
                                    <div
                                        v-if="data.latitude && data.longitude"
                                        class="my-2"
                                    >
                                        <a
                                            :href="`https://www.google.com/maps/place/${data.latitude},${data.longitude}`"
                                            target="_blank"
                                            class="bg-sky-500 text-white px-2 py-1 rounded-full text-xs"
                                        >
                                            Lihat Peta
                                        </a>
                                    </div>
                                </td>
                                <td
                                    class="h-16 px-4 capitalize whitespace-nowrap"
                                >
                                    {{
                                        data.pool.status === 1
                                            ? "Selesai"
                                            : "Belum Selesai"
                                    }}
                                </td>
                                <td
                                    class="h-16 px-4 capitalize whitespace-nowrap"
                                >
                                    {{
                                        data.upload_status === 1
                                            ? "Selesai"
                                            : "Belum Selesai"
                                    }}
                                </td>
                                <td
                                    class="h-16 px-4 text-right whitespace-nowrap"
                                >
                                    <VDropdownEditMenu
                                        class="relative inline-flex r-0"
                                        :align="'right'"
                                        :last="
                                            index === query.length - 1
                                                ? true
                                                : false
                                        "
                                    >
                                        <li
                                            class="cursor-pointer hover:bg-slate-100"
                                            @click="handleDetail(data)"
                                        >
                                            <div
                                                class="flex items-center p-3 space-x-2"
                                            >
                                                <span>
                                                    <VDetail />
                                                </span>
                                                <span>Detail</span>
                                            </div>
                                        </li>
                                        <li
                                            class="cursor-pointer hover:bg-slate-100"
                                            @click="alertDelete(data)"
                                        >
                                            <div
                                                class="flex items-center p-3 space-x-2"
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
                        <div class="py-6">
                            <VPagination
                                :pagination="pagination"
                                @next="nextPaginate"
                                @previous="previousPaginate"
                            />
                        </div>
                    </section>
                </div>
            </div>
        </div>
    </div>
    <VAlert
        :open-dialog="openAlert"
        @closeAlert="closeAlert"
        @submitAlert="deletePool"
        type="danger"
        :headerLabel="alertData.headerLabel"
        :content-label="alertData.contentLabel"
        :close-label="alertData.closeLabel"
        :submit-label="alertData.submitLabel"
    />
</template>
