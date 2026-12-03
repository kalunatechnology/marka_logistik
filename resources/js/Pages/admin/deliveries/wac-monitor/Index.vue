<script>
export default {
    layout: AppLayout,
};
</script>
<script setup>
import axios from "axios";
import { notify } from "notiwind";
import { reactive, ref, onMounted } from "vue";
import { integer, object, string } from "vue-types";
import { Head, Link } from "@inertiajs/vue3";
import debounce from "@/composables/debounce";
import AppLayout from "@/layouts/apps.vue";
import VDataTable from "@/components/VDataTable/index.vue";
import VBadge from "@/components/VBadge/index.vue";
import VEmpty from "@/components/src/icons/VEmpty.vue";
import VLoading from "@/components/VLoading/index.vue";
import DetailLayout from "./../DetailLayout.vue";

const query = ref([]);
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
        name: "WAC Monitor",
        active: true,
    },
];

const props = defineProps({
    title: string(),
    additional: object(),
});

const heads = [
    "Rute",
    "Status",
    "Waktu Cek Point",
    "Log Cek Armada",
    "Log Cek Unit",
];
const isLoading = ref(true);

const getData = debounce(async (page) => {
    axios
        .get(
            route("deliveries.detail.wac-monitor.get-data", {
                id: props.additional.id,
            })
        )
        .then((res) => {
            query.value = res.data.data;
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
        <div class="px-6 py-3 border-b">
            <h2 class="text-xl font-bold text-slate-800">WAC Monitor</h2>
        </div>

        <div class="px-6 space-y-6">
            <div class="mt-3">
                <h1 class="text-sm">Note:</h1>
                <ul class="text-xs list-disc ms-4">
                    <li>Log Car Unit hanya ada pada loading -> unloading</li>
                    <li>O belum atau tidak ada log</li>
                </ul>
            </div>

            <!-- Table  -->
            <section class="mt-3">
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
                        <td class="h-16 px-4 text-xs font-semibold capitalize">
                            {{ data.location_pool.name }}
                            <br />
                            <span class="font-medium text-slate-500">
                                {{ data.location_pool.type_area }}
                                <br />
                                {{ data.pool_type_format }}
                            </span>
                        </td>
                        <td class="h-16 px-4 capitalize">
                            <VBadge
                                size="xs"
                                :color="data.status ? 'success' : 'warning'"
                                :text="data.status ? 'Belum' : 'Selesai'"
                            />
                        </td>
                        <td class="h-24 px-4 space-y-3 text-sm capitalize">
                            <p
                                v-if="data.status"
                                class="mb-3 text-xs font-semibold text-teal-500 whitespace-nowrap"
                            >
                                {{ data.checked_date ?? "-" }}
                            </p>
                            <a
                                v-if="data.pool_type === 'keberangkatan'"
                                class="bg-primary text-white text-xs px-1.5 py-1 rounded-sm hover:bg-primary-hover"
                                :href="`https://www.google.com/maps/place/${data.location_pool.latitude},${data.location_pool.longitude}`"
                                target="_blank"
                            >
                                Lihat Map
                            </a>
                            <a
                                v-if="
                                    data.status &&
                                    data.pool_type !== 'keberangkatan'
                                "
                                class="bg-primary text-white text-xs px-1.5 py-1 rounded-sm hover:bg-primary-hover"
                                :href="`https://www.google.com/maps/place/${data.trailer_checks.latitude},${data.trailer_checks.longitude}`"
                                target="_blank"
                            >
                                Lihat Map
                            </a>

                            <span
                                v-if="!data.status"
                                class="text-lg font-semibold text-danger"
                            >
                                O
                            </span>
                        </td>
                        <td class="h-16 px-4 text-sm capitalize">
                            <Link
                                v-if="
                                    data.trailer_checks &&
                                    data.pool_type != 'keberangkatan'
                                "
                                :href="
                                    route(
                                        'deliveries.detail.wac-monitor.trailer-check',
                                        {
                                            id: props.additional.id,
                                            delivery_trailer_check_id: data.id,
                                        }
                                    )
                                "
                            >
                                <span
                                    class="bg-primary text-white text-xs px-1.5 py-1 rounded-sm hover:bg-primary-hover relative inline-block"
                                >
                                    Lihat
                                    <span
                                        class="absolute flex w-3 h-3 -right-1 -top-1"
                                        v-if="data.isTrailerCheckHaveFalse"
                                    >
                                        <span
                                            class="absolute inline-flex w-full h-full bg-red-400 rounded-full opacity-75 animate-ping"
                                        ></span>
                                        <span
                                            class="relative inline-flex w-3 h-3 bg-red-500 rounded-full"
                                        ></span>
                                    </span>
                                </span>
                            </Link>

                            <span
                                v-else
                                class="text-lg font-semibold text-danger"
                            >
                                O
                            </span>
                        </td>
                        <td class="h-16 px-4 text-sm">
                            <Link
                                v-if="data.car_unit_checks"
                                :href="
                                    route(
                                        'deliveries.detail.wac-monitor.car-unit-check',
                                        {
                                            id: props.additional.id,
                                            delivery_pool_id: data.id,
                                            delivery_check_side_unit_id:
                                                data.car_unit_checks?.id,
                                        }
                                    )
                                "
                            >
                                <span
                                    class="bg-primary text-white text-xs px-1.5 py-1 rounded-sm hover:bg-primary-hover relative inline-block"
                                >
                                    Lihat
                                    <!-- Indikator Merah (yang sudah ada) -->
                                    <span
                                        class="absolute flex w-3 h-3 -left-1 -top-1"
                                        v-if="data.isUnitsEquipmentHaveFalse"
                                    >
                                        <span
                                            class="absolute inline-flex w-full h-full bg-yellow-400 rounded-full opacity-75 animate-ping"
                                        ></span>
                                        <span
                                            class="relative inline-flex w-3 h-3 bg-yellow-500 rounded-full"
                                        ></span>
                                    </span>
                                    <span
                                        class="absolute flex w-3 h-3 -right-1 -top-1"
                                        v-if="data.isUnitsConditionHaveFalse"
                                    >
                                        <span
                                            class="absolute inline-flex w-full h-full bg-red-400 rounded-full opacity-75 animate-ping"
                                        ></span>
                                        <span
                                            class="relative inline-flex w-3 h-3 bg-red-500 rounded-full"
                                        ></span>
                                    </span>
                                </span>
                            </Link>

                            <span
                                v-else
                                class="text-lg font-semibold text-danger"
                            >
                                O
                            </span>
                        </td>
                    </tr>
                </VDataTable>
            </section>
        </div>
    </DetailLayout>
</template>
