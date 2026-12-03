<script>
export default {
    layout: AppLayout,
};
</script>
<script setup>
import axios from "axios";
import { notify } from "notiwind";
import { string, object } from "vue-types";
import { Head, Link } from "@inertiajs/vue3";
import { ref, onMounted, reactive, computed } from "vue";
import {
    MagnifyingGlassIcon,
    PlusIcon,
    TruckIcon,
    MapPinIcon,
} from "@heroicons/vue/24/outline";
import AppLayout from "@/layouts/apps.vue";
import debounce from "@/composables/debounce";
import VDataTable from "@/components/VDataTable/index.vue";
import VPagination from "@/components/VPagination/index.vue";
import VBreadcrumb from "@/components/VBreadcrumb/index.vue";
import VLoading from "@/components/VLoading/index.vue";
import VEmpty from "@/components/src/icons/VEmpty.vue";
import VAlert from "@/components/VAlert/index.vue";
import VDrawerDetail from "@/components/VDrawerDetail/index.vue";

const props = defineProps({
    title: string(),
    additional: object(),
});

const query = ref([]);
const searchFilter = ref("");
const sortBy = ref("newest");
const statusTab = ref("all");
const isLoading = ref(true);

const drawerOpen = ref(false);
const selectedDelivery = ref(null);

const openAlert = ref(false);
const itemSelected = ref({});
const alertData = reactive({
    headerLabel: "",
    contentLabel: "",
    closeLabel: "",
    submitLabel: "",
});

const breadcrumb = [
    { name: "Control Tower", active: false, to: route("dashboard.index") },
    { name: "Operasional Pengiriman", active: false },
    { name: "Daftar Pengiriman", active: true },
];

const statusTabs = [
    { key: "all", label: "Semua" },
    { key: "draft", label: "Draft" },
    { key: "on_the_way", label: "Berjalan" },
    { key: "at_risk", label: "Terlambat / At Risk" },
    { key: "completed", label: "Selesai" },
];

const heads = [
    "Pengiriman",
    "Jadwal",
    "Armada & Driver",
    "Posisi Terakhir",
    "Status & SLA",
];

const pagination = ref({
    count: "",
    current_page: 1,
    per_page: "",
    total: 0,
    total_pages: 1,
});

const getData = debounce(async (page = 1) => {
    isLoading.value = true;
    try {
        const res = await axios.get(route("deliveries.actived.getdata"), {
            params: {
                page,
                search: searchFilter.value,
                sort: sortBy.value,
            },
        });
        query.value = res.data.data || [];
        pagination.value = res.data.meta.pagination;
    } catch (e) {
        notify(
            {
                type: "error",
                group: "top",
                text: e?.response?.data?.message || "Gagal memuat data pengiriman",
            },
            2500
        );
    } finally {
        isLoading.value = false;
    }
}, 300);

const filteredRows = computed(() => {
    if (statusTab.value === "all") return query.value;
    return query.value.filter((row) => {
        if (statusTab.value === "draft") return row.status === "assigned";
        if (statusTab.value === "on_the_way") return row.status === "on_the_way";
        if (statusTab.value === "at_risk") {
            return (
                row.sla_status === "at_risk" ||
                row.sla_status === "delayed" ||
                row.last_position_pool_type === "pulang"
            );
        }
        if (statusTab.value === "completed") return row.status === "completed";
        return true;
    });
});

const getSlaBadge = (row) => {
    if (row.status === "completed") {
        return { label: "Selesai", cls: "bg-emerald-50 text-emerald-700 border-emerald-200" };
    }
    if (row.sla_status === "delayed" || row.has_incident) {
        return { label: "Delayed / SOS", cls: "bg-rose-50 text-rose-700 border-rose-200" };
    }
    if (row.sla_status === "at_risk" || row.last_position_pool_type === "pulang") {
        return { label: "At Risk", cls: "bg-amber-50 text-amber-700 border-amber-200" };
    }
    return { label: "On Time", cls: "bg-emerald-50 text-emerald-700 border-emerald-200" };
};

const openDrawer = (row) => {
    selectedDelivery.value = row;
    drawerOpen.value = true;
};

const nextPaginate = () => {
    pagination.value.current_page += 1;
    getData(pagination.value.current_page);
};

const previousPaginate = () => {
    pagination.value.current_page -= 1;
    getData(pagination.value.current_page);
};

const closeAlert = () => {
    itemSelected.value = {};
    openAlert.value = false;
};

const deleteHandle = async () => {
    try {
        const res = await axios.delete(
            route("deliveries.actived.delete", { id: itemSelected.value.id })
        );
        notify({ type: "success", group: "top", text: res.data.meta.message }, 2500);
        openAlert.value = false;
        getData(pagination.value.current_page);
    } catch (e) {
        notify(
            {
                type: "error",
                group: "top",
                text: e?.response?.data?.message || "Gagal menghapus pengiriman",
            },
            2500
        );
    }
};

onMounted(() => {
    getData(1);
});
</script>

<template>
    <Head :title="props.title" />
    <VBreadcrumb :routes="breadcrumb" />

    <!-- ERP Page Header -->
    <div class="flex flex-wrap items-center justify-between gap-3 mb-5">
        <div>
            <h1 class="text-xl sm:text-2xl font-bold text-slate-900">
                Operasional Pengiriman
            </h1>
            <p class="text-xs text-slate-500 mt-0.5">
                Klik baris pengiriman untuk melihat ringkasan rute, SLA, dan aksi cepat tanpa meninggalkan halaman.
            </p>
        </div>
        <Link
            :href="route('deliveries.assigned.create')"
            class="inline-flex items-center gap-1.5 px-3.5 py-2 text-xs font-semibold text-white bg-[#0876CD] hover:bg-[#163D64] rounded-lg shadow-xs transition"
        >
            <PlusIcon class="w-4 h-4" />
            Buat Pengiriman
        </Link>
    </div>

    <!-- Main ERP Workspace Card -->
    <div class="w-full overflow-hidden bg-white border border-slate-200 rounded-xl shadow-xs">
        <!-- Toolbar: Search + Horizontal Status Filter Pills + Sort -->
        <div class="p-4 border-b border-slate-200 flex flex-col lg:flex-row lg:items-center lg:justify-between gap-3">
            <div class="flex flex-wrap items-center gap-1.5">
                <button
                    v-for="tab in statusTabs"
                    :key="tab.key"
                    type="button"
                    @click="statusTab = tab.key"
                    class="px-3 py-1.5 text-xs font-medium rounded-lg transition"
                    :class="
                        statusTab === tab.key
                            ? 'bg-slate-900 text-white'
                            : 'bg-slate-100 text-slate-600 hover:bg-slate-200/70'
                    "
                >
                    {{ tab.label }}
                </button>
            </div>

            <div class="flex items-center gap-2">
                <div class="relative flex-1 sm:w-64">
                    <MagnifyingGlassIcon class="w-4 h-4 text-slate-400 absolute left-3 top-1/2 -translate-y-1/2 pointer-events-none" />
                    <input
                        v-model="searchFilter"
                        @input="getData(1)"
                        type="text"
                        placeholder="Cari no. pengiriman, armada, driver..."
                        class="w-full pl-9 pr-3 py-1.5 text-xs bg-slate-50 border border-slate-200 rounded-lg focus:bg-white focus:outline-none focus:ring-2 focus:ring-[#0876CD]/20 focus:border-[#0876CD]"
                    />
                </div>
                <select
                    v-model="sortBy"
                    @change="getData(1)"
                    class="px-2.5 py-1.5 text-xs bg-white border border-slate-200 rounded-lg text-slate-600 focus:outline-none focus:border-[#0876CD]"
                >
                    <option value="newest">Terbaru</option>
                    <option value="oldest">Terlama</option>
                </select>
            </div>
        </div>

        <!-- Clean 5-Column ERP Table -->
        <VDataTable :heads="heads" :isLoading="isLoading" wrapperClass="!px-0">
            <tr v-if="isLoading">
                <td class="py-12" :colspan="heads.length">
                    <VLoading />
                </td>
            </tr>
            <tr v-else-if="filteredRows.length === 0">
                <td class="py-16" :colspan="heads.length">
                    <div class="flex flex-col items-center justify-center text-center px-4">
                        <VEmpty />
                        <p class="mt-4 text-sm font-semibold text-slate-700">
                            Belum ada data pengiriman pada filter ini
                        </p>
                        <p class="mt-1 text-xs text-slate-400">
                            Mulai jadwalkan pengiriman baru atau ubah filter status di atas.
                        </p>
                        <Link
                            :href="route('deliveries.assigned.create')"
                            class="mt-4 inline-flex items-center gap-1.5 px-3.5 py-2 text-xs font-semibold text-white bg-[#0876CD] hover:bg-[#163D64] rounded-lg transition"
                        >
                            <PlusIcon class="w-4 h-4" />
                            Buat Pengiriman Baru
                        </Link>
                    </div>
                </td>
            </tr>
            <tr
                v-else
                v-for="row in filteredRows"
                :key="row.id"
                @click="openDrawer(row)"
                class="cursor-pointer hover:bg-slate-50/90 transition-colors"
            >
                <td class="py-3.5 px-4 whitespace-nowrap">
                    <div class="font-semibold text-slate-900">
                        {{ row.delivery_number }}
                    </div>
                    <div class="text-[11px] text-slate-400 mt-0.5">
                        {{ row.operation_profile_code || row.operation_profile || "CAR_CARRIER" }}
                    </div>
                </td>
                <td class="py-3.5 px-4 whitespace-nowrap text-xs text-slate-600">
                    <div>{{ row.delivery_date || "-" }}</div>
                    <div class="text-slate-400 mt-0.5">
                        Mulai: {{ row.start_date || "-" }}
                    </div>
                </td>
                <td class="py-3.5 px-4 whitespace-nowrap">
                    <div class="inline-flex items-center gap-1.5 text-xs font-medium text-slate-800">
                        <TruckIcon class="w-3.5 h-3.5 text-slate-400" />
                        {{ row.trailer_plate_number || "-" }}
                    </div>
                    <div class="text-xs text-slate-500 mt-0.5">
                        {{ row.driver || "-" }}
                    </div>
                </td>
                <td class="py-3.5 px-4 whitespace-nowrap">
                    <div class="inline-flex items-center gap-1.5 text-xs text-slate-700">
                        <MapPinIcon class="w-3.5 h-3.5 text-slate-400" />
                        {{ row.last_position_pool || "Belum check-in" }}
                    </div>
                    <div class="text-[11px] text-slate-400 mt-0.5">
                        {{ row.last_position_pool_checked_date || "-" }}
                    </div>
                </td>
                <td class="py-3.5 px-4 whitespace-nowrap">
                    <span
                        class="inline-flex items-center px-2.5 py-0.5 text-[11px] font-medium rounded-full border"
                        :class="getSlaBadge(row).cls"
                    >
                        {{ getSlaBadge(row).label }}
                    </span>
                </td>
            </tr>
        </VDataTable>

        <div class="px-4 py-3 border-t border-slate-200 bg-slate-50/40">
            <VPagination
                :pagination="pagination"
                @next="nextPaginate"
                @previous="previousPaginate"
            />
        </div>
    </div>

    <!-- Frappe-style Slide-Over Detail Drawer -->
    <VDrawerDetail
        :open="drawerOpen"
        :delivery="selectedDelivery"
        @close="drawerOpen = false"
        @updated="getData(pagination.current_page)"
    />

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
