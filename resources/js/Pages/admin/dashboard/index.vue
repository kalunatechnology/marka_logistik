<script>
export default {
    layout: AppLayout,
};
</script>

<script setup>
import dayjs from "dayjs";
import "dayjs/locale/id";
import { notify } from "notiwind";

import VEmpty from "@/components/src/icons/VEmpty.vue";
import VDataTable from "@/components/VDataTable/index.vue";
import VLoading from "@/components/VLoading/index.vue";
import debounce from "@/composables/debounce";
import AppLayout from "@/layouts/apps.vue";
import { Head, Link, usePage } from "@inertiajs/vue3";
import axios from "axios";
import { computed, onMounted, ref } from "vue";
import { array, object } from "vue-types";
import CardDashboard from "./CardDashboard.vue";
import VFilter from "./Filter.vue";
import WelcomeBanner from "./WelcomeBanner.vue";
// import BarChartV2 from '@/components/charts/BarChartV2.vue';
import BarChartDeliveries from "./BarChartDeliveries.vue";

// Default: 7 hari ke belakang dari hari ini
const getDefaultDateRange = () => {
    const today = new Date();
    const sevenDaysAgo = new Date();
    sevenDaysAgo.setDate(today.getDate() - 6); // 6 hari ke belakang + hari ini = 7 hari
    return {
        start_date: dayjs(sevenDaysAgo).format("YYYY-MM-DD"),
        end_date: dayjs(today).format("YYYY-MM-DD"),
        type: "custom_date",
    };
};

const filter = ref(getDefaultDateRange());
const props = defineProps({
    filter: object(),
    query: array(),
    modules: array(),
    additional: object(),
});

const heads = ["No", "Driver", "Jumlah"];
const headsTrailer = ["No", "No Polisi", "Type", "Jumlah"];
const headIncident = [
    "No",
    "Tanggal Pelaporan",
    "Judul Pelaporan",
    "No Polisi",
    "Status",
    "",
];
const headDelivery = [
    "No",
    "No Polisi",
    "No SJKB",
    "Tgl Trip",
    "Tujuan",
    "Status",
    "",
];
const headGeneralCheckup = [
    "No",
    "No Polisi",
    "Tanggal Pengecekan Terakhir",
    "Tanggal Pengecekan Selanjutnya",
    "",
];
const headFailedWAC = [
    "No",
    "Tanggal Pengiriman",
    "No Pengiriman",
    "Failed WAC",
    "Driver",
    "Asisten Driver",
    "",
];

const queryDriver = ref([]);
const queryTrailer = ref([]);
const queryExpired = ref([]);
const queryTotal = ref([]);
const queryIncident = ref([]);
const queryFailed = ref([]);
const totalExpired = ref(0);

const isFilter = ref(true); // Default true karena filter 7 hari terakhir sudah aktif
const isLoading = ref(true);
const isLoadingFilter = ref(false);

const periode = ref("");

// Inisialisasi chartData sebagai ref
const chartData = ref({
    labels: [],
    rps: [],
    ngoro: [],
    ctm: [],
});

const getFilterData = debounce(async () => {
    try {
        const response = await axios.get(route("dashboard.tujuandata"), {
            params: {
                start_date: filter.value.start_date,
                end_date: filter.value.end_date,
                type: filter.value.type ?? "last_month",
            },
        });
        const apiData = response.data;
        chartData.value.labels = apiData.labels;
        chartData.value.rps = apiData.rps;
        chartData.value.ngoro = apiData.ngoro;
        chartData.value.ctm = apiData.ctm;
        periode.value = apiData.periode;

        const res = await axios.get(route("dashboard.getDriverCount"), {
            params: {
                start_date: filter.value.start_date,
                end_date: filter.value.end_date,
                type: filter.value.type ?? "last_month",
            },
        });
        queryDriver.value = res.data.data.driver_count;
        queryTrailer.value = res.data.data.trailer_count;
        queryIncident.value = res.data.data.incident_report;
        queryFailed.value = res.data.data.failed_wac;

        const data = await axios.get(route("dashboard.totaldata"), {
            params: {
                start_date: filter.value.start_date,
                end_date: filter.value.end_date,
                type: filter.value.type ?? "last_month",
            },
        });
        queryTotal.value = data.data.data;
    } catch (error) {
        console.error("Error fetching chart data", error);
    } finally {
        isLoadingFilter.value = false;
    }
});

// end chart
const getChartData = async () => {
    const params = {
        start_date: filter.value.start_date,
        end_date: filter.value.end_date,
        type: filter.value.type ?? "last_month",
    };

    const [tujuanRes, driverRes, expiredRes, totalRes] = await Promise.allSettled([
        axios.get(route("dashboard.tujuandata"), { params }),
        axios.get(route("dashboard.getDriverCount"), { params }),
        axios.get(route("dashboard.expiredtrailer"), {}),
        axios.get(route("dashboard.totaldata"), { params }),
    ]);

    if (tujuanRes.status === "fulfilled") {
        const apiData = tujuanRes.value.data;
        chartData.value.labels = apiData.labels;
        chartData.value.rps = apiData.rps;
        chartData.value.ngoro = apiData.ngoro;
        chartData.value.ctm = apiData.ctm;
        periode.value = apiData.periode;
    }

    if (driverRes.status === "fulfilled") {
        const d = driverRes.value.data.data;
        queryDriver.value = d.driver_count;
        queryTrailer.value = d.trailer_count;
        queryIncident.value = d.incident_report;
        queryFailed.value = d.failed_wac;
    }

    if (expiredRes.status === "fulfilled") {
        queryExpired.value = expiredRes.value.data.data;
    }

    if (totalRes.status === "fulfilled") {
        queryTotal.value = totalRes.value.data.data;
    }

    isLoading.value = false;
};

const user = computed(() => usePage().props.admin_data);
const applyFilter = (data) => {
    // Mengubah format start_date dan end_date menjadi MM/YYYY
    if (data.type == "custom_month") {
        const formattedStartDate = `${String(
            data.start_date.month + 1
        ).padStart(2, "0")}-${data.start_date.year}`;
        const formattedEndDate = `${String(data.end_date.month + 1).padStart(
            2,
            "0"
        )}-${data.end_date.year}`;

        filter.value = {
            start_date: formattedStartDate,
            end_date: formattedEndDate,
            type: data.type,
        };
    } else {
        filter.value = data;
    }

    // filter.value = data;

    if (filter.value.start_date == null) {
        isFilter.value = false;
    } else {
        isFilter.value = true;
    }

    isLoadingFilter.value = true;
    // getChartData();
    getFilterData();
};

// Mengatur bahasa lokal ke bahasa Indonesia
dayjs.locale("id");

const formattedDateRange = (start_date, end_date) => {
    return `${dayjs(start_date).format("D MMMM YYYY")} - ${dayjs(
        end_date
    ).format("D MMMM YYYY")}`;
};

const formattedDate = (data) => {
    return `${dayjs(data).format("D MMMM YYYY, HH:mm")}`;
};

const capitalizedText = (text) => {
    return text.charAt(0).toUpperCase() + text.slice(1);
};

const clearFilter = (data) => {
    filter.value = data;
    isFilter.value = true; // Tetap true karena filter 7 hari terakhir sudah aktif
    isLoading.value = true;
    getChartData();
};

onMounted(() => {
    getChartData();
});
</script>

<template>
    <Head title="Marka Logistik | Dashboard" />
    <WelcomeBanner :user="user" />

    <div class="grid grid-cols-12 gap-6 mb-5">
        <template v-if="isLoading">
            <div
                class="col-span-12 bg-white border rounded-sm shadow-lg border-slate-200"
            >
                <div
                    class="h-[100%] overflow-hidden my-2 py-5 text-center space-y-3"
                >
                    <VLoading />
                    <p>Mengambil data untuk visualisasi, harap tunggu...</p>
                </div>
            </div>
        </template>
        <template v-else class="">
            <div
                class="col-span-12 bg-white border rounded-sm shadow-lg border-slate-200"
                :class="isLoading && 'min-h-[40vh] sm:min-h-[50vh]'"
            >
                <header
                    class="items-center justify-between block px-4 py-6 sm:flex"
                >
                    <h2 class="font-semibold text-slate-800">
                        Total Abnormal ({{ queryIncident.length }})
                        <span class="text-slate-400 !font-medium ml"></span>
                    </h2>
                </header>
                <VDataTable :heads="headIncident" :isLoading="isLoading">
                    <tr v-if="isLoading">
                        <td
                            class="h-[100%] overflow-hidden my-2"
                            :colspan="heads.length"
                        >
                            <VLoading />
                        </td>
                    </tr>
                    <tr v-else-if="queryIncident.length === 0 && !isLoading">
                        <td class="my-2 overflow-hidden" :colspan="5">
                            <div class="flex flex-col items-center w-full p-5">
                                <VEmpty class="p-10" />
                                <div
                                    class="text-xl font-medium text-slate-500 md:text-xl"
                                >
                                    Result not found.
                                </div>
                            </div>
                        </td>
                    </tr>
                    <!-- ["No", "Tanggal Pelaporan", "Judul Laporan", "No Polisi", "Status"] -->
                    <tr
                        v-for="(data, index) in queryIncident"
                        :key="index"
                        v-else
                    >
                        <td class="h-16 px-4 whitespace-nowrap">
                            {{ index + 1 }}
                        </td>
                        <td class="h-16 px-4 whitespace-nowrap">
                            {{ formattedDate(data.created_at) }}
                        </td>
                        <td class="h-16 px-4 whitespace-nowrap">
                            {{ data.title }}
                        </td>

                        <td class="h-16 px-4 whitespace-nowrap">
                            {{ data.trailer.plate_number }}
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
                                {{ capitalizedText(data.status) }}
                            </span>
                        </td>
                        <td class="h-16 px-4 whitespace-nowrap">
                            <Link
                                :href="route(`incidents.detail`, data.id)"
                                class="text-blue-500"
                            >
                                Detail</Link
                            >
                        </td>
                    </tr>
                </VDataTable>
            </div>

            <div class="col-span-12">
                <div
                    class="col-span-6 bg-white border rounded-sm shadow-lg border-slate-200"
                    :class="isLoading && 'min-h-[40vh] sm:min-h-[50vh]'"
                >
                    <header
                        class="items-center justify-between block px-4 py-6 sm:flex"
                    >
                        <h2 class="font-semibold text-slate-800">
                            Trip Terbaru ({{ queryTotal.deliveries.length }})
                            <span class="text-slate-400 !font-medium ml"></span>
                        </h2>
                    </header>
                    <VDataTable :heads="headDelivery" :isLoading="isLoading">
                        <tr v-if="isLoading">
                            <td
                                class="h-[100%] overflow-hidden my-2"
                                :colspan="headDelivery.length"
                            >
                                <VLoading />
                            </td>
                        </tr>
                        <tr
                            v-else-if="
                                queryTotal.deliveries.length === 0 && !isLoading
                            "
                        >
                            <td
                                class="my-2 overflow-hidden"
                                :colspan="headDelivery.length"
                            >
                                <div
                                    class="flex flex-col items-center w-full p-5"
                                >
                                    <VEmpty class="p-10" />
                                    <div
                                        class="text-xl font-medium text-slate-500 md:text-xl"
                                    >
                                        Result not found.
                                    </div>
                                </div>
                            </td>
                        </tr>
                        <tr
                            v-for="(data, index) in queryTotal.deliveries"
                            :key="index"
                            v-else
                        >
                            <td class="h-16 px-4 whitespace-nowrap">
                                {{ index + 1 }}
                            </td>
                            <td class="h-16 px-4 whitespace-nowrap">
                                {{ data.trailer_plate_number }}
                            </td>
                            <td class="h-16 px-4 whitespace-nowrap">
                                {{ data.travel_letter_number }}
                            </td>
                            <td class="h-16 px-4 whitespace-nowrap">
                                {{ data.delivery_date }}
                            </td>
                            <td class="h-16 px-4 whitespace-nowrap">
                                {{ data.destination_unloading }}
                            </td>
                            <td class="h-16 px-4 whitespace-nowrap">
                                <span
                                    class=""
                                    :class="{
                                        'bg-yellow-500 text-white px-2 py-1 rounded-full':
                                            data.status === 'assigned',
                                        'bg-blue-500 text-white px-2 py-1 rounded-full':
                                            data.status === 'on_the_way',
                                        'bg-green-500 text-white px-2 py-1 rounded-full':
                                            data.status === 'completed',
                                    }"
                                >
                                    {{
                                        data.status === "assigned"
                                            ? "Ditugaskan"
                                            : data.status === "on_the_way"
                                            ? "Dalam Perjalanan"
                                            : "Selesai"
                                    }}
                                </span>
                            </td>
                            <td class="h-16 px-4 whitespace-nowrap">
                                <Link
                                    :href="
                                        route(
                                            `deliveries.detail.index`,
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
                </div>
            </div>
            <!-- <div class="col-span-12 bg-white border rounded-sm shadow-lg border-slate-200"> -->

            <div class="col-span-12">
                <header
                    class="flex-col items-center justify-between px-4 sm:flex sm:flex-row"
                >
                    <h2 class="text-xl font-semibold text-slate-800">
                        <template v-if="isFilter">
                            Data {{ periode }}
                        </template>
                        <template v-else> Data {{ periode }} </template>
                    </h2>
                    <div class="flex justify-end">
                        <VFilter
                            class=""
                            @apply="applyFilter"
                            @clear="clearFilter"
                        />
                    </div>
                </header>
            </div>

            <template v-if="isLoadingFilter">
                <div
                    class="col-span-12 bg-white border rounded-sm shadow-lg border-slate-200"
                >
                    <div class="h-[100%] overflow-hidden my-2 py-5">
                        <VLoading />
                    </div>
                </div>
            </template>
            <template v-else>
                <div class="col-span-12 sm:col-span-6 md:col-span-4">
                    <CardDashboard
                        title="Total Pengiriman Penugasan"
                        :value="queryTotal.assigned"
                    />
                </div>
                <div class="col-span-12 sm:col-span-6 md:col-span-4">
                    <CardDashboard
                        title="Total Pengiriman Berjalan"
                        :value="queryTotal.on_the_way"
                    />
                </div>
                <div class="col-span-12 sm:col-span-6 md:col-span-4">
                    <CardDashboard
                        title="Total Pengiriman Selesai"
                        :value="queryTotal.completed"
                    />
                </div>
                <div class="col-span-12 sm:col-span-6 md:col-span-4">
                    <CardDashboard
                        title="Total Pengiriman RPS"
                        :value="queryTotal.rps.total"
                        :semi="queryTotal.rps.trailer.semi_trailer"
                        :tansya="queryTotal.rps.trailer.tansya"
                        :triple="queryTotal.rps.trailer.triple_carrier"
                        :single="queryTotal.rps.trailer.single_carrier"
                        :customValue="true"
                    />
                </div>
                <div class="col-span-12 sm:col-span-6 md:col-span-4">
                    <CardDashboard
                        title="Total Pengiriman Ngoro"
                        :value="queryTotal.ngoro.total"
                        :semi="queryTotal.ngoro.trailer.semi_trailer"
                        :tansya="queryTotal.ngoro.trailer.tansya"
                        :triple="queryTotal.ngoro.trailer.triple_carrier"
                        :single="queryTotal.ngoro.trailer.single_carrier"
                        :customValue="true"
                    />
                </div>
                <div class="col-span-12 sm:col-span-6 md:col-span-4">
                    <CardDashboard
                        title="Total Pengiriman Custom"
                        :value="queryTotal.ctm.total"
                        :semi="queryTotal.ctm.trailer.semi_trailer"
                        :tansya="queryTotal.ctm.trailer.tansya"
                        :triple="queryTotal.ctm.trailer.triple_carrier"
                        :single="queryTotal.ctm.trailer.single_carrier"
                        :customValue="true"
                    />
                </div>

                <BarChartDeliveries
                    :labels="chartData.labels"
                    :rps="chartData.rps"
                    :ngoro="chartData.ngoro"
                    :ctm="chartData.ctm"
                />

                <div
                    class="col-span-6 bg-white border rounded-sm shadow-lg border-slate-200"
                    :class="isLoading && 'min-h-[40vh] sm:min-h-[50vh]'"
                >
                    <header
                        class="items-center justify-between block px-4 py-6 sm:flex"
                    >
                        <h2 class="font-semibold text-slate-800">
                            Total Pengiriman Driver ({{ queryDriver.length }})
                            <span class="text-slate-400 !font-medium ml"></span>
                        </h2>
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
                        <tr v-else-if="queryDriver.length === 0 && !isLoading">
                            <td
                                class="my-2 overflow-hidden"
                                :colspan="heads.length"
                            >
                                <div
                                    class="flex flex-col items-center w-full p-5"
                                >
                                    <VEmpty class="p-10" />
                                    <div
                                        class="text-xl font-medium text-slate-500 md:text-xl"
                                    >
                                        Result not found.
                                    </div>
                                </div>
                            </td>
                        </tr>
                        <tr
                            v-for="(data, index) in queryDriver"
                            :key="index"
                            v-else
                        >
                            <td class="h-16 px-4 whitespace-nowrap">
                                {{ index + 1 }}
                            </td>
                            <td class="h-16 px-4 whitespace-nowrap">
                                {{ data.name }}
                            </td>
                            <td class="h-16 px-4 whitespace-nowrap">
                                {{ data.jumlah }}
                            </td>
                        </tr>
                    </VDataTable>
                </div>

                <div
                    class="col-span-6 bg-white border rounded-sm shadow-lg border-slate-200"
                    :class="isLoading && 'min-h-[40vh] sm:min-h-[50vh]'"
                >
                    <header
                        class="items-center justify-between block px-4 py-6 sm:flex"
                    >
                        <h2 class="font-semibold text-slate-800">
                            Total Pengiriman Trailer ({{ queryTrailer.length }})
                            <span class="text-slate-400 !font-medium ml"></span>
                        </h2>
                    </header>
                    <VDataTable :heads="headsTrailer" :isLoading="isLoading">
                        <tr v-if="isLoading">
                            <td
                                class="h-[100%] overflow-hidden my-2"
                                :colspan="heads.length"
                            >
                                <VLoading />
                            </td>
                        </tr>
                        <tr v-else-if="queryTrailer.length === 0 && !isLoading">
                            <td
                                class="my-2 overflow-hidden"
                                :colspan="heads.length"
                            >
                                <div
                                    class="flex flex-col items-center w-full p-5"
                                >
                                    <VEmpty class="p-10" />
                                    <div
                                        class="text-xl font-medium text-slate-500 md:text-xl"
                                    >
                                        Result not found.
                                    </div>
                                </div>
                            </td>
                        </tr>
                        <tr
                            v-for="(data, index) in queryTrailer"
                            :key="index"
                            v-else
                        >
                            <td class="h-16 px-4 whitespace-nowrap">
                                {{ index + 1 }}
                            </td>
                            <td class="h-16 px-4 whitespace-nowrap">
                                {{ data.plate_number }}
                            </td>
                            <td class="h-16 px-4 whitespace-nowrap">
                                {{ data.type }}
                            </td>
                            <td class="h-16 px-4 whitespace-nowrap">
                                {{ data.delivery_count }}
                            </td>
                        </tr>
                    </VDataTable>
                </div>
            </template>

            <div class="col-span-12">
                <hr class="border-2 border-slate-300" />
            </div>

            <div class="col-span-12">
                <div
                    class="col-span-6 bg-white border rounded-sm shadow-lg border-slate-200"
                    :class="isLoading && 'min-h-[40vh] sm:min-h-[50vh]'"
                >
                    <header
                        class="items-center justify-between block px-4 py-6 sm:flex"
                    >
                        <h2 class="font-semibold text-slate-800">
                            General Checkups ({{
                                queryTotal.general_checkups.length
                            }})
                            <span class="text-slate-400 !font-medium ml"></span>
                        </h2>
                    </header>
                    <VDataTable
                        :heads="headGeneralCheckup"
                        :isLoading="isLoading"
                    >
                        <tr v-if="isLoading">
                            <td
                                class="h-[100%] overflow-hidden my-2"
                                :colspan="headGeneralCheckup.length"
                            >
                                <VLoading />
                            </td>
                        </tr>
                        <tr
                            v-else-if="
                                queryTotal.deliveries.length === 0 && !isLoading
                            "
                        >
                            <td
                                class="my-2 overflow-hidden"
                                :colspan="headGeneralCheckup.length"
                            >
                                <div
                                    class="flex flex-col items-center w-full p-5"
                                >
                                    <VEmpty class="p-10" />
                                    <div
                                        class="text-xl font-medium text-slate-500 md:text-xl"
                                    >
                                        Result not found.
                                    </div>
                                </div>
                            </td>
                        </tr>
                        <tr
                            v-for="(data, index) in queryTotal.general_checkups"
                            :key="index"
                            v-else
                        >
                            <td class="h-16 px-4 whitespace-nowrap">
                                {{ index + 1 }}
                            </td>
                            <td class="h-16 px-4 whitespace-nowrap">
                                {{ data.plate_number }}
                            </td>
                            <td class="h-16 px-4 whitespace-nowrap">
                                {{ formattedDate(data.general_checkup) }}
                            </td>
                            <td class="h-16 px-4 whitespace-nowrap">
                                {{ formattedDate(data.after_2_month) }}
                            </td>
                            <td class="h-16 px-4 whitespace-nowrap">
                                <Link
                                    :href="
                                        route(`trailers.trailer.edit`, data.id)
                                    "
                                    class="text-blue-500"
                                >
                                    Detail</Link
                                >
                            </td>
                        </tr>
                    </VDataTable>
                </div>
            </div>

            <div class="col-span-12 sm:col-span-6 md:col-span-3">
                <CardDashboard
                    title="STNK Expired"
                    :value="queryExpired.stnk_expired"
                    visit="notification.stnk"
                />
            </div>
            <div class="col-span-12 sm:col-span-6 md:col-span-3">
                <CardDashboard
                    title="STNK Hampir Expired"
                    :value="queryExpired.stnk_almost_expired"
                    visit="notification.stnk"
                />
            </div>
            <div class="col-span-12 sm:col-span-6 md:col-span-3">
                <CardDashboard
                    title="KIR Expired"
                    :value="queryExpired.kir_expired"
                    visit="notification.kir"
                />
            </div>
            <div class="col-span-12 sm:col-span-6 md:col-span-3">
                <CardDashboard
                    title="KIR Hampir Expired"
                    :value="queryExpired.kir_almost_expired"
                    visit="notification.kir"
                />
            </div>

            <div class="col-span-12 sm:col-span-6 md:col-span-3">
                <CardDashboard
                    title="Plat Nomor Expired"
                    :value="queryExpired.bpkb_expired"
                    visit="notification.bpkb"
                />
            </div>
            <div class="col-span-12 sm:col-span-6 md:col-span-3">
                <CardDashboard
                    title="Plat Nomor Hampir Expired"
                    :value="queryExpired.bpkb_almost_expired"
                    visit="notification.bpkb"
                />
            </div>
            <div class="col-span-12 sm:col-span-6 md:col-span-3">
                <CardDashboard
                    title="CC Asuransi Expired"
                    :value="queryExpired.cc_expired"
                    visit="notification.cc"
                />
            </div>
            <div class="col-span-12 sm:col-span-6 md:col-span-3">
                <CardDashboard
                    title="CC Asuransi Hampir Expired"
                    :value="queryExpired.cc_almost_expired"
                    visit="notification.cc"
                />
            </div>

            <div class="col-span-12 md:col-span-6">
                <CardDashboard
                    title="SIM Expired"
                    :value="queryExpired.driver_expired"
                    visit="notification.sim"
                />
            </div>
            <div class="col-span-12 md:col-span-6">
                <CardDashboard
                    title="SIM Hampir Expired"
                    :value="queryExpired.driver_almost_expired"
                    visit="notification.sim"
                />
            </div>
            <div class="col-span-12">
                <div
                    class="col-span-6 bg-white border rounded-sm shadow-lg border-slate-200"
                    :class="isLoading && 'min-h-[40vh] sm:min-h-[50vh]'"
                >
                    <header
                        class="items-center justify-between block px-4 py-6 sm:flex"
                    >
                        <h2 class="font-semibold text-slate-800">
                            Data WAC
                            <span class="text-slate-400 !font-medium ml"></span>
                        </h2>
                    </header>
                    <VDataTable :heads="headFailedWAC" :isLoading="isLoading">
                        <tr v-if="isLoading">
                            <td
                                class="h-[100%] overflow-hidden my-2"
                                :colspan="headFailedWAC.length"
                            >
                                <VLoading />
                            </td>
                        </tr>
                        <tr v-else-if="queryFailed.length === 0 && !isLoading">
                            <td
                                class="my-2 overflow-hidden"
                                :colspan="headFailedWAC.length"
                            >
                                <div
                                    class="flex flex-col items-center w-full p-5"
                                >
                                    <VEmpty class="p-10" />
                                    <div
                                        class="text-xl font-medium text-slate-500 md:text-xl"
                                    >
                                        Result not found.
                                    </div>
                                </div>
                            </td>
                        </tr>
                        <tr
                            v-for="(data, index) in queryFailed"
                            :key="index"
                            v-else
                        >
                            <td class="h-16 px-4 whitespace-nowrap">
                                {{ index + 1 }}
                            </td>
                            <td class="h-16 px-4 whitespace-nowrap">
                                {{ data.delivery_date }}
                            </td>
                            <td class="h-16 px-4 whitespace-nowrap">
                                {{ data.delivery_number }}
                            </td>
                            <td class="h-16 px-4 whitespace-nowrap">
                                {{
                                    data.question_name +
                                    " " +
                                    data.question +
                                    " " +
                                    data.answer_text
                                }}
                            </td>
                            <td class="h-16 px-4 whitespace-nowrap">
                                {{ data.driver }}
                            </td>
                            <td class="h-16 px-4 whitespace-nowrap">
                                {{ data.assistantDriver }}
                            </td>
                            <td class="h-16 px-4 whitespace-nowrap">
                                <Link
                                    :href="
                                        route(
                                            `deliveries.detail.wac-monitor.index`,
                                            data.delivery_id
                                        )
                                    "
                                    class="text-blue-500"
                                >
                                    Detail</Link
                                >
                            </td>
                        </tr>
                    </VDataTable>
                </div>
            </div>
        </template>
    </div>
</template>
