<script>
export default {
    layout: AppLayout,
};
</script>
<script setup>
import axios from "axios";
import { notify } from "notiwind";
import { reactive, ref, onMounted } from "vue";
import { any, object, string } from "vue-types";
import { Head, Link } from "@inertiajs/vue3";
import debounce from "@/composables/debounce";
import AppLayout from "@/layouts/apps.vue";
import VDataTable from "@/components/VDataTable/index.vue";
import VEmpty from "@/components/src/icons/VEmpty.vue";
import VLoading from "@/components/VLoading/index.vue";
import VPagination from "@/components/VPagination/index.vue";
import DetailLayout from "./../../DetailLayout.vue";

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
        name: "Pengecekan SOP (Unloading)",
        active: true,
    },
];

const props = defineProps({
    title: string(),
    id: any(),
    additional: object(),
});

const query = ref([]);

const heads = ["No", "QR Code", "Nomor SJKB", "Waktu Cek", "Status Cek", ""];
const isLoading = ref(true);

const pagination = ref({
    count: "",
    current_page: 1,
    per_page: "",
    total: 0,
    total_pages: 1,
});

const getData = debounce(async (page) => {
    axios
        .get(
            route(
                "deliveries.detail.sop-check-unloading.get-data-loading-detail",
                {
                    id: props.additional.id,
                }
            ),
            {
                params: {
                    page: page,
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

onMounted(async () => {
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
        <div class="px-6 py-3 border-b">
            <h2 class="text-xl font-bold text-slate-800">
                Pengecekan SOP Driver & Asisten (Unloading)
            </h2>
        </div>

        <div class="px-6 space-y-6">
            <section>
                <header class="items-center justify-between block py-6 sm:flex">
                    <h2 class="font-semibold text-slate-800">
                        All SJKB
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
                            {{ index + 1 }}
                        </td>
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
                            {{
                                data.sop_check
                                    ? data.sop_check.checked_date
                                    : "-"
                            }}
                        </td>
                        <td class="h-16 px-4 capitalize whitespace-nowrap">
                            <Link
                                v-if="!data.sop_check"
                                :href="
                                    route(
                                        'deliveries.detail.sop-check-unloading.unloading.create',
                                        {
                                            delivery_id: props.additional.id,
                                            loading_detail_id: data.id,
                                        }
                                    )
                                "
                            >
                                <span
                                    class="bg-primary text-white text-xs px-1.5 py-1 rounded-sm hover:bg-primary-hover"
                                >
                                    Cek Sekarang
                                </span>
                            </Link>
                            <label v-else> Sudah Cek </label>
                        </td>
                        <td>
                            <Link
                                v-if="data.sop_check"
                                :href="
                                    route(
                                        'deliveries.detail.sop-check-unloading.unloading.create',
                                        {
                                            delivery_id: props.additional.id,
                                            loading_detail_id: data.id,
                                        }
                                    )
                                "
                            >
                                <span
                                    class="bg-primary text-white text-xs px-1.5 py-1 rounded-sm hover:bg-primary-hover"
                                >
                                    Ubah/Lihat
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
</template>
