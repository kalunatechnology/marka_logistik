<script>
export default {
    layout: AppLayout,
};
</script>
<script setup>
import axios from "axios";
// import VueQRCode from "vue-qrcode-component";
import { notify } from "notiwind";
import { reactive, ref, onMounted } from "vue";
import { router } from "@inertiajs/vue3";
import { integer, object, string } from "vue-types";
import { Head, Link } from "@inertiajs/vue3";
import debounce from "@/composables/debounce";
import AppLayout from "@/layouts/apps.vue";
import VDataTable from "@/components/VDataTable/index.vue";
import VPagination from "@/components/VPagination/index.vue";
import VBreadcrumb from "@/components/VBreadcrumb/index.vue";
import VEmpty from "@/components/src/icons/VEmpty.vue";
import VLoading from "@/components/VLoading/index.vue";
import VAlert from "@/components/VAlert/index.vue";
import VBadge from "@/components/VBadge/index.vue";
import VSidebarDetailDelivery from "@/components/VSidebarDetailDelivery/index.vue";
import DetailLayout from "./../DetailLayout.vue";

const query = ref([]);
const searchFilter = ref("");
const openModalForm = ref(false);
const updateAction = ref(false);

const props = defineProps({
    title: string(),
    additional: object(),
});
const breadcrumb = [
    {
        name: "Dashboard",
        active: false,
        to: route("dashboard.index"),
    },
    {
        name: "Data Pengiriman",
        active: false,
    },
    {
        name: "Detail",
        active: false,
    },
    {
        name: "Unloading",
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
    "QR Code",
    "Nomor SJKB",
    "PIC Coor Loading",
    "PIC Coor Unloading",
    "Tgl Check",
    "Status Unload",
    "",
];
const isLoading = ref(true);

const getData = debounce(async (page) => {
    axios
        .get(
            route("deliveries.detail.unloading.get-data", {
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

const deleteData = async () => {
    axios
        .delete(
            route("deliveries.detail.loading.delete", {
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
    <DetailLayout
        :title="title"
        :additional="props.additional"
        :breadcrumb="breadcrumb"
    >
        <!-- Panel Header -->
        <div class="border-b px-6 py-3">
            <h2 class="text-xl font-bold text-slate-800">Unloading</h2>
        </div>

        <div class="px-6 space-y-6">
            <!-- Table  -->
            <section>
                <header class="items-center justify-between block py-6 sm:flex">
                    <h2 class="font-semibold text-slate-800">
                        All Unloading
                        <span class="text-slate-400 !font-medium ml">{{
                            pagination.total
                        }}</span>
                    </h2>
                </header>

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
                    <tr v-for="(data, index) in query" :key="index" v-else>
                        <td class="h-16 px-4 capitalize">
                            <QRCode
                                :value="`sjkb-` + data.travel_letter_number"
                                :options="{ width: 60 }"
                            ></QRCode>
                        </td>
                        <td class="h-16 px-4 capitalize">
                            {{ data.travel_letter_number }}
                        </td>
                        <td class="h-16 px-4 capitalize">
                            {{ data.pic_coordinator?.name ?? "-" }}
                        </td>
                        <td class="h-16 px-4 capitalize">
                            {{ data.unloading?.pic_coordinator?.name ?? "-" }}
                        </td>
                        <td class="h-16 px-4 capitalize">
                            {{
                                data.created_at
                                    ? new Date(data.created_at).toLocaleString("id-ID")
                                    : "-"
                            }}
                        </td>
                        <td class="h-16 px-4 capitalize">
                            <VBadge
                                :color="
                                    data.unloading?.status
                                        ? 'success'
                                        : 'danger'
                                "
                                :text="
                                    data.unloading?.status ? 'Selesai' : 'Belum'
                                "
                            />
                        </td>
                        <td class="h-16 px-4 capitalize whitespace-nowrap">
                            <Link
                                :href="
                                    route(
                                        'deliveries.detail.unloading.create',
                                        {
                                            delivery_id: data.delivery_id,
                                            loading_detail_id: data.id,
                                        }
                                    )
                                "
                            >
                                <span
                                    class="inline-flex items-center px-3 py-1.5 text-xs font-semibold text-white rounded-md bg-primary hover:bg-primary-hover"
                                >
                                    {{ data.unloading?.status ? 'Detail Unload' : 'Unload & e-POD' }}
                                </span>
                            </Link>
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
    </DetailLayout>
    <VAlert
        :open-dialog="openAlert"
        @closeAlert="closeAlert"
        @submitAlert="deleteData"
        type="danger"
        :headerLabel="alertData.headerLabel"
        :content-label="alertData.contentLabel"
        :close-label="alertData.closeLabel"
        :submit-label="alertData.submitLabel"
    />
</template>
