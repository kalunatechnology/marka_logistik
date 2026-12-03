<script>
export default {
    layout: AppLayout,
};
</script>
<script setup>
import axios from "axios";
import dayjs from "dayjs";
import { notify } from "notiwind";
import { Head } from "@inertiajs/vue3";
import { ref, onMounted, computed } from "vue";
import debounce from "@/composables/debounce";
import { object, string } from "vue-types";
import AppLayout from "@/layouts/apps.vue";
import VBreadcrumb from "@/components/VBreadcrumb/index.vue";
import VFilter from "./Filter.vue";
import VButton from "@/components/VButton/Index.vue";
import VDataTable from "@/components/VDataTable/index.vue";
import VEmpty from "@/components/src/icons/VEmpty.vue";
import VLoading from "@/components/VLoading/index.vue";
import VPagination from "@/components/VPagination/index.vue";

const shiftLists = ref([]);
const shiftChoose = ref({});
const query = ref([]);
const count = ref({});
const searchFilter = ref("");
const filter = ref({});
const today = ref(new Date());
const selectedDay = ref(dayjs().add(1, "day").month() === dayjs().month() ? dayjs().add(1, "day").date() : dayjs().date());
const rowSearch = ref("");
const queryReadiness = ref([]);

const breadcrumb = [
    { name: "Dashboard", active: false, to: route("dashboard.index") },
    { name: "Readiness", active: false, to: route("readiness.cc-readiness.index") },
    { name: "CC Readiness", active: true, to: route("readiness.cc-readiness.index") },
];

const pagination = ref({
    count: "",
    current_page: 1,
    per_page: "",
    total: 0,
    total_pages: 1,
});

const isLoading = ref(true);

const props = defineProps({
    additional: object(),
    title: string(),
});

const codeNameMap = computed(() => {
    const map = { ready: { code: "O", name: "Ready / Standby" } };
    (props.additional?.ccReadiness || []).forEach((item) => {
        map[String(item.id)] = { code: item.code, name: item.field_name };
    });
    return map;
});

const getStatusCode = (rawVal) => {
    if (!rawVal) return "O";
    if (rawVal === "ready") return "O";
    if (shiftChoose.value[rawVal]) return shiftChoose.value[rawVal];
    if (codeNameMap.value[String(rawVal)]) return codeNameMap.value[String(rawVal)].code;
    return String(rawVal);
};

const statusBadgeClass = (rawVal) => {
    const code = getStatusCode(rawVal);
    if (code === "O") return "bg-emerald-50 text-emerald-700 border-emerald-200";
    if (code === "U") return "bg-sky-50 text-sky-700 border-sky-200";
    if (["RPR", "MTN", "CRT"].includes(code)) return "bg-amber-50 text-amber-700 border-amber-200";
    if (code === "X") return "bg-rose-50 text-rose-700 border-rose-200";
    return "bg-slate-50 text-slate-600 border-slate-200";
};

const calendarDays = computed(() => {
    const base = dayjs(today.value || new Date());
    const daysInMonth = base.daysInMonth();
    // Monday = 0 ... Sunday = 6
    const firstDayOfWeek = (base.startOf("month").day() + 6) % 7;
    const cells = [];
    for (let i = 0; i < firstDayOfWeek; i++) {
        cells.push({ empty: true });
    }
    for (let d = 1; d <= daysInMonth; d++) {
        const dateObj = base.date(d);
        const isToday = dateObj.isSame(dayjs(), "day");
        const isTomorrow = dateObj.isSame(dayjs().add(1, "day"), "day");
        const isPast = dateObj.startOf("day").isBefore(dayjs().startOf("day"));
        const pct = count.value?.[d] ?? count.value?.[String(d)] ?? null;

        let nonReadyCount = 0;
        Object.values(query.value || {}).forEach((row) => {
            const val = row?.date?.[d] ?? row?.date?.[String(d)];
            if (val && val !== "ready" && getStatusCode(val) !== "O") {
                nonReadyCount++;
            }
        });

        cells.push({
            empty: false,
            day: d,
            dateStr: dateObj.format("YYYY-MM-DD"),
            isToday,
            isTomorrow,
            isPast,
            pct,
            nonReadyCount,
        });
    }
    return cells;
});

const selectedDateInfo = computed(() => {
    const base = dayjs(today.value || new Date()).date(selectedDay.value);
    return {
        label: base.format("DD MMMM YYYY"),
        isPast: base.startOf("day").isBefore(dayjs().startOf("day")),
        isToday: base.isSame(dayjs(), "day"),
        isTomorrow: base.isSame(dayjs().add(1, "day"), "day"),
    };
});

const filteredRows = computed(() => {
    const term = rowSearch.value.trim().toLowerCase();
    return Object.entries(query.value || {})
        .map(([key, row]) => ({ key, ...row }))
        .filter((row) => !term || (row.name || "").toLowerCase().includes(term));
});

const getData = debounce(async (page) => {
    axios
        .get(route("readiness.cc-readiness.getdata"), {
            params: {
                page: page,
                valid_month: filter.value.valid_month,
            },
        })
        .then((res) => {
            query.value = res.data.data.final.data;
            count.value = res.data.data.count.data;
            today.value = filter.value.valid_month
                ? new Date(filter.value.valid_month)
                : new Date();
            pagination.value = res.data.meta.pagination;
            queryReadiness.value = res.data.data.readinessCount.data;
        })
        .catch((res) => {
            const metaError = res.response?.data?.meta?.error;
            notify(
                {
                    type: "error",
                    group: "top",
                    text: metaError || res.response?.data?.message || "Gagal memuat data",
                },
                2500
            );
        })
        .finally(() => (isLoading.value = false));
}, 300);

const getCcOptions = () => {
    axios.get(route("readiness.cc-readiness.getccoptions")).then((res) => {
        shiftChoose.value = res.data.choose;
    });
};

const searchHandle = (search) => {
    searchFilter.value = search;
    isLoading.value = true;
    getData();
};

const applyFilter = (data) => {
    filter.value = data;
    isLoading.value = true;
    getData();
};

const clearFilter = () => {
    filter.value = {};
    isLoading.value = true;
    getData();
};

const exportExcel = async () => {
    try {
        const res = await axios.get(route("readiness.cc-readiness.export"), {
            params: { valid_month: filter.value.valid_month },
            responseType: "blob",
        });
        const url = window.URL.createObjectURL(new Blob([res.data]));
        const link = document.createElement("a");
        link.href = url;
        link.setAttribute("download", "Daily CC Readiness.xlsx");
        document.body.appendChild(link);
        link.click();
        link.remove();
        notify({ type: "success", group: "top", text: "Berhasil mengunduh file" }, 2500);
    } catch (_) {
        notify({ type: "error", group: "top", text: "Terjadi kesalahan saat mengunduh file" }, 2500);
    } finally {
        isLoading.value = false;
    }
};

const generateExcel = () => {
    isLoading.value = true;
    exportExcel();
};

const handleChangeSchedule = async (trailer_id, day, type) => {
    const base = dayjs(today.value || new Date()).date(day);
    const formattedDate = base.format("YYYY-MM-DD");
    await updateSchedule(trailer_id, {
        date: formattedDate,
        type: type,
    });
    getData();
};

const updateSchedule = async (trailer_id, data) => {
    try {
        const res = await axios.post(
            route("readiness.cc-readiness.update", { trailer_id }),
            data
        );
        notify(
            {
                type: res.data?.meta?.success === false ? "error" : "success",
                group: "top",
                text: res.data?.meta?.message || "Status kesiapan diperbarui",
            },
            2500
        );
    } catch (err) {
        notify(
            {
                type: "error",
                group: "top",
                text: err.response?.data?.meta?.error || err.response?.data?.message || "Gagal memperbarui status",
            },
            2500
        );
    }
};

const changePage = (page) => {
    isLoading.value = true;
    getData(page);
};

const headsReadiness = ["Nomor", "Kode", "Keterangan", "Total"];

onMounted(() => {
    getData();
    getCcOptions();
});
</script>

<template>
    <Head :title="title"></Head>
    <VBreadcrumb :routes="breadcrumb" />
    <div class="flex flex-wrap items-center justify-between gap-3 mb-4">
        <div>
            <h1 class="text-2xl font-bold md:text-3xl text-[#163D64]">
                CC Readiness
            </h1>
            <p class="text-xs text-slate-500 mt-0.5">
                Pilih tanggal pada kalender untuk melihat dan mengubah status kesiapan armada pada hari tersebut.
            </p>
        </div>
        <div class="flex items-center gap-2">
            <VFilter
                @search="searchHandle"
                @apply="applyFilter"
                @clear="clearFilter"
                :additional="additional"
                :shiftList="shiftLists"
            />
            <VButton
                label="Generate Excel"
                type="primary"
                @click="generateExcel"
            />
        </div>
    </div>

    <!-- Compact Legend Bar -->
    <div class="mb-5 p-3.5 bg-white border rounded-xl shadow-sm border-slate-200">
        <div class="flex flex-wrap items-center gap-2">
            <span class="text-[11px] font-bold uppercase tracking-wider text-slate-500 mr-1">Kode Status:</span>
            <span class="inline-flex items-center gap-1.5 px-2.5 py-1 text-xs font-medium rounded-lg border bg-emerald-50 text-emerald-700 border-emerald-200">
                <span class="font-bold">O</span> • Ready
            </span>
            <span
                v-for="(data, index) in props.additional.ccReadiness"
                :key="index"
                class="inline-flex items-center gap-1.5 px-2.5 py-1 text-xs font-medium rounded-lg border"
                :class="statusBadgeClass(data.id)"
            >
                <span class="font-bold">{{ data.code }}</span> • {{ data.field_name }}
            </span>
        </div>
    </div>

    <!-- Calendar-First Workspace -->
    <div v-if="isLoading" class="p-10 bg-white border rounded-xl shadow-sm border-slate-200">
        <VLoading />
    </div>
    <div v-else class="grid grid-cols-1 xl:grid-cols-12 gap-6 mb-8">
        <!-- Left: Monthly Calendar -->
        <div class="xl:col-span-5 bg-white border rounded-xl shadow-sm border-slate-200 p-4 h-fit">
            <div class="flex items-center justify-between mb-3 pb-2.5 border-b border-slate-100">
                <h2 class="text-sm font-bold text-[#163D64]">
                    Kalender {{ dayjs(today).format("MMMM YYYY") }}
                </h2>
                <span class="text-[11px] text-slate-500">Klik tanggal untuk kelola</span>
            </div>

            <div class="grid grid-cols-7 gap-1.5 text-center text-[11px] font-semibold text-slate-500 mb-1.5">
                <div>Sen</div>
                <div>Sel</div>
                <div>Rab</div>
                <div>Kam</div>
                <div>Jum</div>
                <div>Sab</div>
                <div>Min</div>
            </div>

            <div class="grid grid-cols-7 gap-1.5">
                <div v-for="(cell, idx) in calendarDays" :key="idx">
                    <div v-if="cell.empty" class="h-16 rounded-lg bg-slate-50/40"></div>
                    <button
                        v-else
                        type="button"
                        @click="selectedDay = cell.day"
                        class="w-full h-16 p-1.5 rounded-lg border text-left flex flex-col justify-between transition"
                        :class="
                            selectedDay === cell.day
                                ? 'border-[#0876CD] bg-[#E7F2FF] ring-2 ring-[#0876CD]/20'
                                : cell.isPast
                                ? 'border-slate-100 bg-slate-50/70 text-slate-400 hover:border-slate-200'
                                : 'border-slate-200 bg-white hover:border-[#0876CD]/50 hover:bg-slate-50'
                        "
                    >
                        <div class="flex items-center justify-between w-full">
                            <span
                                class="text-xs font-bold"
                                :class="selectedDay === cell.day ? 'text-[#0876CD]' : cell.isToday ? 'text-[#163D64]' : ''"
                            >
                                {{ cell.day }}
                            </span>
                            <span v-if="cell.isToday" class="px-1 text-[9px] font-bold rounded bg-[#163D64] text-white">Hari Ini</span>
                            <span v-else-if="cell.isTomorrow" class="px-1 text-[9px] font-bold rounded bg-[#0876CD] text-white">Besok</span>
                        </div>

                        <div class="flex items-center justify-between w-full">
                            <span
                                v-if="cell.pct !== null"
                                class="text-[10px] font-semibold"
                                :class="parseFloat(cell.pct) <= 60 ? 'text-rose-600' : 'text-emerald-600'"
                            >
                                {{ parseFloat(cell.pct).toFixed(0) }}%
                            </span>
                            <span
                                v-if="cell.nonReadyCount > 0"
                                class="w-2 h-2 rounded-full bg-amber-500"
                                :title="`${cell.nonReadyCount} armada non-ready`"
                            ></span>
                        </div>
                    </button>
                </div>
            </div>
        </div>

        <!-- Right: Daily Fleet List for Selected Date -->
        <div class="xl:col-span-7 bg-white border rounded-xl shadow-sm border-slate-200 p-5">
            <div class="flex flex-wrap items-center justify-between gap-3 pb-4 mb-4 border-b border-slate-100">
                <div>
                    <div class="flex items-center gap-2">
                        <h2 class="text-base font-bold text-[#163D64]">
                            Status Armada — {{ selectedDateInfo.label }}
                        </h2>
                        <span v-if="selectedDateInfo.isToday" class="px-2 py-0.5 text-[10px] font-bold rounded-full bg-[#163D64] text-white">Hari Ini</span>
                        <span v-else-if="selectedDateInfo.isTomorrow" class="px-2 py-0.5 text-[10px] font-bold rounded-full bg-[#0876CD] text-white">Besok</span>
                        <span v-else-if="selectedDateInfo.isPast" class="px-2 py-0.5 text-[10px] font-semibold rounded-full bg-slate-100 text-slate-500">Terkunci (Lampau)</span>
                    </div>
                    <p class="text-xs text-slate-500 mt-0.5">
                        Kesiapan total pada tanggal ini:
                        <span class="font-bold" :class="parseFloat(count[selectedDay] ?? 100) <= 60 ? 'text-rose-600' : 'text-emerald-600'">
                            {{ count[selectedDay] ?? "100.00" }}%
                        </span>
                    </p>
                </div>

                <input
                    v-model="rowSearch"
                    type="text"
                    placeholder="Cari nama / plat armada..."
                    class="w-full sm:w-56 h-9 px-3 text-xs bg-[#F8FAFC] border border-slate-200 rounded-lg focus:outline-none focus:border-[#0876CD]"
                />
            </div>

            <div v-if="filteredRows.length === 0" class="py-12 text-center">
                <VEmpty />
                <div class="mt-4 text-sm font-medium text-slate-500">Tidak ada armada ditemukan.</div>
            </div>

            <div v-else class="divide-y divide-slate-100 max-h-[460px] overflow-y-auto pr-1">
                <div
                    v-for="row in filteredRows"
                    :key="row.key"
                    class="flex flex-wrap items-center justify-between gap-3 py-3 hover:bg-slate-50/70 px-2 rounded-lg transition"
                >
                    <div class="min-w-0">
                        <div class="text-sm font-semibold text-slate-800 truncate">
                            {{ row.name }}
                        </div>
                        <div class="text-[11px] text-slate-400">
                            {{ codeNameMap[String(row.date?.[selectedDay] ?? 'ready')]?.name || 'Ready / Standby' }}
                        </div>
                    </div>

                    <div class="flex items-center gap-2">
                        <span
                            class="px-2.5 py-1 text-xs font-bold rounded-lg border"
                            :class="statusBadgeClass(row.date?.[selectedDay])"
                        >
                            {{ getStatusCode(row.date?.[selectedDay]) }}
                        </span>

                        <select
                            :value="row.date?.[selectedDay] ?? 'ready'"
                            :disabled="selectedDateInfo.isPast"
                            @change="handleChangeSchedule(row.id ?? row.key, selectedDay, $event.target.value)"
                            class="h-9 px-2.5 text-xs font-medium bg-white border border-slate-200 rounded-lg focus:outline-none focus:border-[#0876CD] disabled:opacity-50 disabled:cursor-not-allowed"
                        >
                            <option v-for="(code, optKey) in shiftChoose" :key="optKey" :value="optKey">
                                {{ code }} — {{ codeNameMap[String(optKey)]?.name || code }}
                            </option>
                        </select>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- Recap Daily CC Readiness -->
    <div class="mb-8 bg-white border rounded-xl shadow-sm border-slate-200">
        <div class="grow">
            <section class="px-5 py-5">
                <div class="flex justify-between mb-4">
                    <div class="text-base font-bold text-[#163D64]">
                        Recap Daily CC Readiness
                    </div>
                </div>
                <VDataTable head-center :heads="headsReadiness" wrapperClass="!px-0">
                    <tr v-if="queryReadiness.length === 0">
                        <td class="my-2 overflow-hidden" :colspan="4">
                            <div class="flex flex-col items-center w-full my-16">
                                <VEmpty />
                                <div class="text-base font-medium mt-4 text-slate-500">
                                    Result not found.
                                </div>
                            </div>
                        </td>
                    </tr>
                    <tr v-for="(data, index) in queryReadiness" :key="index" v-else>
                        <td class="h-12 px-4 whitespace-nowrap text-center">{{ index + 1 }}</td>
                        <td class="h-12 px-4 whitespace-nowrap text-center font-bold">{{ data.code }}</td>
                        <td class="h-12 px-4 whitespace-nowrap text-center">{{ data.field_name }}</td>
                        <td class="h-12 px-4 whitespace-nowrap text-center font-semibold">{{ data.total }}</td>
                    </tr>
                </VDataTable>
            </section>
        </div>
    </div>
</template>
