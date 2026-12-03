<script>
export default {
    layout: AppLayout,
};
</script>
<script setup>
import { ref, onMounted, onUnmounted } from "vue";
import axios from "axios";
import { Head, Link } from "@inertiajs/vue3";
import { notify } from "notiwind";
import { object } from "vue-types";
import AppLayout from "@/layouts/apps.vue";

const props = defineProps({
    title: { type: String, default: "24/7 Thermal Command Center" },
    initialFeed: object().def({}),
});

const feed = ref(props.initialFeed || {});
const isAutoRefresh = ref(true);
const isRefreshing = ref(false);
const selectedOrder = ref(null);
const timerId = ref(null);

const fetchFeed = async (showNotification = false) => {
    isRefreshing.value = true;
    try {
        const res = await axios.get("/admin/cold-chain/command-center/feed");
        if (res.data.success) {
            feed.value = res.data.data;
            if (showNotification) {
                notify({ type: "success", title: "Feed Diperbarui", message: "Data suhu live berhasil disinkronkan." }, 2000);
            }
            if (selectedOrder.value) {
                const refreshedOrder = feed.value.active_orders?.find(o => o.id === selectedOrder.value.id);
                if (refreshedOrder) selectedOrder.value = refreshedOrder;
            }
        }
    } catch (e) {
        console.error("Gagal memperbarui feed", e);
    } finally {
        isRefreshing.value = false;
    }
};

const toggleAutoRefresh = () => {
    isAutoRefresh.value = !isAutoRefresh.value;
    if (isAutoRefresh.value) {
        timerId.value = setInterval(() => fetchFeed(false), 30000);
    } else if (timerId.value) {
        clearInterval(timerId.value);
        timerId.value = null;
    }
};

onMounted(() => {
    if (feed.value.active_orders?.length > 0) {
        selectedOrder.value = feed.value.active_orders[0];
    }
    if (isAutoRefresh.value) {
        timerId.value = setInterval(() => fetchFeed(false), 30000);
    }
});

onUnmounted(() => {
    if (timerId.value) clearInterval(timerId.value);
});

// Aksi Publish / Salin Link Portal Audit Publik
const isPublishingLink = ref(false);
const publishedLinkData = ref(null);

const publishAndCopyLink = async (orderId) => {
    isPublishingLink.value = true;
    try {
        const res = await axios.post(`/admin/cold-chain/shipments/${orderId}/publish-audit-link`);
        publishedLinkData.value = res.data.data;

        if (navigator.clipboard) {
            await navigator.clipboard.writeText(res.data.data.portal_url);
            notify({
                type: "success",
                title: "Tautan Disalin ke Clipboard",
                message: `Portal Klien: ${res.data.data.portal_url}`,
            }, 4000);
        } else {
            notify({
                type: "success",
                title: "Tautan Berhasil Diterbitkan",
                message: res.data.data.portal_url,
            }, 4000);
        }

        if (selectedOrder.value && selectedOrder.value.id === orderId) {
            selectedOrder.value.public_audit_token = res.data.data.token;
            selectedOrder.value.certificate_number = res.data.data.certificate_number;
        }
    } catch (err) {
        notify({
            type: "error",
            title: "Gagal Menerbitkan Link",
            message: err.response?.data?.message || "Terjadi kesalahan pada sistem.",
        }, 4000);
    } finally {
        isPublishingLink.value = false;
    }
};

const selectOrder = (ord) => {
    selectedOrder.value = ord;
};
</script>

<template>
    <Head :title="props.title" />

    <div class="space-y-6 max-w-7xl mx-auto pb-12">
        <!-- Top Status Bar & KPI Metrics -->
        <div class="bg-white border border-slate-200 rounded-2xl p-5 shadow-sm space-y-4">
            <div class="flex flex-wrap items-center justify-between gap-4">
                <div class="flex items-center gap-3">
                    <span class="w-3.5 h-3.5 rounded-full bg-emerald-500 animate-pulse"></span>
                    <div>
                        <h1 class="text-xl font-black text-slate-900 tracking-tight">24/7 Thermal Command Center</h1>
                        <p class="text-xs text-slate-500">Pemantauan Telemetri Ruang Pendingin & Armada Reefer Kontinu CDOB</p>
                    </div>
                </div>

                <div class="flex items-center gap-3">
                    <button
                        @click="toggleAutoRefresh()"
                        class="px-3 py-1.5 rounded-xl text-xs font-bold border transition flex items-center gap-2"
                        :class="isAutoRefresh ? 'bg-emerald-50 text-emerald-800 border-emerald-300' : 'bg-slate-100 text-slate-600 border-slate-300'"
                    >
                        <span class="w-2 h-2 rounded-full" :class="isAutoRefresh ? 'bg-emerald-500 animate-ping' : 'bg-slate-400'"></span>
                        {{ isAutoRefresh ? 'Auto-Refresh (30s) ON' : 'Auto-Refresh PAUSED' }}
                    </button>

                    <button
                        @click="fetchFeed(true)"
                        :disabled="isRefreshing"
                        class="px-3.5 py-1.5 bg-[#163D64] hover:bg-[#0f2c49] text-white text-xs font-bold rounded-xl shadow-xs transition flex items-center gap-1.5 disabled:opacity-50"
                    >
                        <svg class="w-3.5 h-3.5" :class="{ 'animate-spin': isRefreshing }" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 4v5h.582m15.356 2A8.001 8.001 0 004.582 9m0 0H9m11 11v-5h-.581m0 0a8.003 8.003 0 01-15.357-2m15.357 2H15" />
                        </svg>
                        Sinkronisasi
                    </button>
                </div>
            </div>

            <!-- 5 Quick Metrics -->
            <div class="grid grid-cols-2 sm:grid-cols-5 gap-3 pt-2 border-t border-slate-100 text-xs">
                <div class="p-3 bg-slate-50 border border-slate-200 rounded-xl">
                    <span class="text-[10px] uppercase font-bold text-slate-400">Total Kamar Pendingin</span>
                    <div class="text-lg font-black text-slate-800 mt-0.5">{{ feed.stats?.total_chambers ?? 0 }} Unit</div>
                </div>
                <div class="p-3 bg-emerald-50 border border-emerald-200 rounded-xl">
                    <span class="text-[10px] uppercase font-bold text-emerald-700">Chamber Suhu Normal</span>
                    <div class="text-lg font-black text-emerald-800 mt-0.5">{{ feed.stats?.normal_chambers ?? 0 }} Unit</div>
                </div>
                <div class="p-3 bg-rose-50 border border-rose-200 rounded-xl">
                    <span class="text-[10px] uppercase font-bold text-rose-700">Chamber Warning/Excursion</span>
                    <div class="text-lg font-black text-rose-800 mt-0.5">{{ feed.stats?.excursion_chambers ?? 0 }} Alert</div>
                </div>
                <div class="p-3 bg-blue-50 border border-blue-200 rounded-xl">
                    <span class="text-[10px] uppercase font-bold text-[#0876CD]">Armada Reefer Aktif</span>
                    <div class="text-lg font-black text-slate-900 mt-0.5">{{ feed.stats?.active_orders_count ?? 0 }} Pengiriman</div>
                </div>
                <div class="p-3 bg-purple-50 border border-purple-200 rounded-xl">
                    <span class="text-[10px] uppercase font-bold text-purple-700">Antrean Karantina CAPA</span>
                    <div class="text-lg font-black text-purple-800 mt-0.5">{{ feed.stats?.open_capa_count ?? 0 }} Kasus</div>
                </div>
            </div>
        </div>

        <!-- Split Layout (7 : 5) -->
        <div class="grid grid-cols-1 lg:grid-cols-12 gap-6 items-start">
            <!-- Kolom Kiri (7 Kolom): Live Thermal Map & Snapshot Panel -->
            <div class="lg:col-span-7 space-y-6">
                <!-- Live Map Visual Container -->
                <div class="bg-slate-900 rounded-2xl p-5 border border-slate-800 shadow-md text-white space-y-4">
                    <div class="flex items-center justify-between pb-3 border-b border-slate-800">
                        <div class="flex items-center gap-2">
                            <span class="w-2.5 h-2.5 rounded-full bg-cyan-400"></span>
                            <h2 class="text-sm font-bold uppercase tracking-wider text-slate-200">Peta Live Koridor Suhu & Armada</h2>
                        </div>
                        <span class="text-[11px] text-slate-400 font-mono">MAPLIBRE GEO-ENGINE ACTIVE</span>
                    </div>

                    <!-- Schematic Map / Interactive Corridor -->
                    <div class="relative bg-slate-800/80 rounded-xl border border-slate-700 p-4 min-h-[300px] flex flex-col justify-between overflow-hidden">
                        <div class="absolute inset-0 opacity-15 pointer-events-none bg-[radial-gradient(#38bdf8_1px,transparent_1px)] [background-size:16px_16px]"></div>

                        <!-- Hub Asal & Tujuan Visual Line -->
                        <div class="relative z-10 flex items-center justify-between px-6 py-4">
                            <div class="text-center space-y-1">
                                <span class="px-2 py-0.5 rounded bg-blue-900/60 border border-blue-600 text-[10px] font-bold text-blue-300">HUB MARUNDA DC</span>
                                <div class="w-3.5 h-3.5 mx-auto rounded-full bg-blue-500 shadow-lg shadow-blue-500/50"></div>
                                <span class="text-[10px] text-slate-400 block">-20°C Central Freezers</span>
                            </div>

                            <div class="flex-1 mx-4 border-t-2 border-dashed border-slate-600 relative">
                                <span class="absolute top-1/2 left-1/2 -translate-x-1/2 -translate-y-1/2 bg-slate-900 px-2 text-[10px] font-mono text-cyan-400">
                                    TRANSIT KORIDOR PANTURA / CIPALI
                                </span>
                            </div>

                            <div class="text-center space-y-1">
                                <span class="px-2 py-0.5 rounded bg-emerald-900/60 border border-emerald-600 text-[10px] font-bold text-emerald-300">HUB PASTEUR BANDUNG</span>
                                <div class="w-3.5 h-3.5 mx-auto rounded-full bg-emerald-500 shadow-lg shadow-emerald-500/50"></div>
                                <span class="text-[10px] text-slate-400 block">+4°C Ante-Room Receiving</span>
                            </div>
                        </div>

                        <!-- Active Armada Pins Grid -->
                        <div class="relative z-10 space-y-2 pt-4">
                            <span class="text-xs font-bold text-slate-400 uppercase tracking-wider block">Armada Berjalan (Pilih untuk Snapshot):</span>
                            <div class="grid grid-cols-1 sm:grid-cols-2 gap-2">
                                <div
                                    v-for="ord in feed.active_orders"
                                    :key="ord.id"
                                    @click="selectOrder(ord)"
                                    class="p-2.5 rounded-xl border cursor-pointer transition text-xs flex items-center justify-between"
                                    :class="selectedOrder?.id === ord.id ? 'bg-[#163D64] border-cyan-400 text-white' : 'bg-slate-800/90 border-slate-700 text-slate-300 hover:bg-slate-700'"
                                >
                                    <div class="space-y-0.5">
                                        <div class="font-bold font-mono">{{ ord.movement_number }}</div>
                                        <div class="text-[11px] text-slate-400 truncate max-w-[160px]">{{ ord.destination_label }}</div>
                                    </div>
                                    <div class="text-right">
                                        <span
                                            class="px-2 py-0.5 rounded text-[10px] font-bold"
                                            :class="ord.release_decision === 'SAFE_TO_RELEASE' ? 'bg-emerald-900 text-emerald-300' : (ord.release_decision === 'HOLD_FOR_QC' ? 'bg-amber-900 text-amber-300' : 'bg-rose-900 text-rose-300')"
                                        >
                                            {{ ord.release_decision }}
                                        </span>
                                        <div class="text-[10px] text-slate-400 mt-0.5">Risk: {{ ord.thermal_risk_score }}/100</div>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Selected Order Thermal Snapshot Panel -->
                <div v-if="selectedOrder" class="bg-white border border-slate-200 rounded-2xl p-6 shadow-sm space-y-4">
                    <div class="flex flex-wrap items-center justify-between gap-3 pb-3 border-b border-slate-100">
                        <div>
                            <span class="text-[10px] uppercase font-bold text-[#0876CD]">Thermal Snapshot Panel</span>
                            <h3 class="text-lg font-black text-slate-900 mt-0.5 font-mono">
                                {{ selectedOrder.movement_number }}
                            </h3>
                            <p class="text-xs text-slate-500">
                                {{ selectedOrder.origin_label }} → {{ selectedOrder.destination_label }}
                            </p>
                        </div>
                        <div class="flex items-center gap-2">
                            <button
                                @click="publishAndCopyLink(selectedOrder.id)"
                                :disabled="isPublishingLink"
                                class="px-3.5 py-1.5 bg-blue-50 hover:bg-blue-100 text-[#0876CD] font-bold text-xs rounded-xl border border-blue-200 transition flex items-center gap-1.5"
                            >
                                <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8 16H6a2 2 0 01-2-2V6a2 2 0 012-2h8a2 2 0 012 2v2m-6 12h8a2 2 0 002-2v-8a2 2 0 00-2-2h-8a2 2 0 00-2 2v8a2 2 0 002 2z" />
                                </svg>
                                {{ isPublishingLink ? 'Menerbitkan...' : 'Salin Link Portal Klien' }}
                            </button>

                            <a
                                v-if="selectedOrder.public_audit_token"
                                :href="`/cold-audit/${selectedOrder.public_audit_token}`"
                                target="_blank"
                                class="px-3 py-1.5 bg-[#163D64] hover:bg-[#0f2c49] text-white text-xs font-bold rounded-xl transition inline-flex items-center gap-1"
                            >
                                Buka Portal
                                <svg class="w-3 h-3" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M10 6H6a2 2 0 00-2 2v10a2 2 0 002 2h10a2 2 0 002-2v-4M14 4h6m0 0v6m0-6L10 14" />
                                </svg>
                            </a>
                        </div>
                    </div>

                    <!-- Snapshot Stats Grid -->
                    <div class="grid grid-cols-2 sm:grid-cols-4 gap-3 text-xs">
                        <div class="p-3 bg-slate-50 border border-slate-200 rounded-xl">
                            <span class="text-slate-400 block text-[10px] uppercase font-bold">MKT Hayne</span>
                            <strong class="text-base font-black text-[#0876CD]">
                                {{ selectedOrder.mkt_celsius !== null ? selectedOrder.mkt_celsius + '°C' : '-' }}
                            </strong>
                        </div>
                        <div class="p-3 bg-slate-50 border border-slate-200 rounded-xl">
                            <span class="text-slate-400 block text-[10px] uppercase font-bold">Risk Score</span>
                            <strong
                                class="text-base font-black"
                                :class="selectedOrder.thermal_risk_score >= 70 ? 'text-rose-600' : 'text-slate-800'"
                            >
                                {{ selectedOrder.thermal_risk_score }} / 100
                            </strong>
                        </div>
                        <div class="p-3 bg-slate-50 border border-slate-200 rounded-xl">
                            <span class="text-slate-400 block text-[10px] uppercase font-bold">Rezim Target</span>
                            <strong class="text-base font-black text-slate-800">
                                {{ selectedOrder.temp_regime }}
                            </strong>
                        </div>
                        <div class="p-3 bg-slate-50 border border-slate-200 rounded-xl">
                            <span class="text-slate-400 block text-[10px] uppercase font-bold">Tiket Insiden</span>
                            <strong class="text-base font-black" :class="selectedOrder.exceptions_count > 0 ? 'text-rose-600' : 'text-emerald-700'">
                                {{ selectedOrder.exceptions_count }} Kasus
                            </strong>
                        </div>
                    </div>

                    <div class="flex items-center justify-between text-xs pt-2">
                        <Link :href="`/admin/movements/${selectedOrder.id}`" class="text-blue-600 hover:underline font-bold">
                            Lihat Detail Mutasi Penuh →
                        </Link>
                        <span v-if="selectedOrder.certificate_number" class="text-slate-400 font-mono text-[11px]">
                            No. Sertifikat: {{ selectedOrder.certificate_number }}
                        </span>
                    </div>
                </div>
            </div>

            <!-- Kolom Kanan (5 Kolom): Live Chamber Grid & Excursion SLA Queue -->
            <div class="lg:col-span-5 space-y-6">
                <!-- Live Chamber Grid -->
                <div class="bg-white border border-slate-200 rounded-2xl p-5 shadow-sm space-y-3">
                    <div class="flex items-center justify-between pb-2 border-b border-slate-100">
                        <div class="flex items-center gap-2">
                            <span class="w-2.5 h-2.5 rounded-full bg-blue-500"></span>
                            <h3 class="text-xs font-bold text-slate-900 uppercase tracking-wider">Live Chambers Telemetry</h3>
                        </div>
                        <Link href="/admin/cold-chain/chambers" class="text-[11px] text-blue-600 hover:underline">
                            Kelola Master →
                        </Link>
                    </div>

                    <div class="space-y-2 max-h-[340px] overflow-y-auto pr-1">
                        <div
                            v-for="c in feed.chambers"
                            :key="c.id"
                            class="p-3 rounded-xl border border-slate-100 bg-slate-50 space-y-1.5 text-xs"
                        >
                            <div class="flex items-center justify-between">
                                <span class="font-bold text-slate-800">{{ c.code }} · {{ c.name }}</span>
                                <span
                                    class="px-2 py-0.5 rounded-full text-[10px] font-bold"
                                    :class="c.status === 'NORMAL' ? 'bg-emerald-100 text-emerald-800' : 'bg-rose-100 text-rose-800 animate-pulse'"
                                >
                                    {{ c.status }}
                                </span>
                            </div>
                            <div class="grid grid-cols-2 gap-2 text-slate-600 text-[11px]">
                                <div>Suhu: <strong class="text-slate-900">{{ c.current_temp_c !== null ? c.current_temp_c + '°C' : '-' }}</strong></div>
                                <div>Target: <span>{{ c.target_min_c }}°C s/d {{ c.target_max_c }}°C</span></div>
                                <div>Kelembapan: <span>{{ c.current_humidity_pct !== null ? c.current_humidity_pct + '%' : '-' }}</span></div>
                                <div>Okupansi: <strong>{{ c.occupied_pallets }}/{{ c.capacity_pallets }} ({{ c.occupancy_pct }}%)</strong></div>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Excursion SLA Queue -->
                <div class="bg-white border border-slate-200 rounded-2xl p-5 shadow-sm space-y-3">
                    <div class="flex items-center justify-between pb-2 border-b border-slate-100">
                        <div class="flex items-center gap-2">
                            <span class="w-2.5 h-2.5 rounded-full bg-rose-500 animate-pulse"></span>
                            <h3 class="text-xs font-bold text-slate-900 uppercase tracking-wider">Antrean SLA Deviasi Suhu</h3>
                        </div>
                        <span class="text-[10px] text-rose-600 font-bold">
                            {{ feed.sla_queue?.length ?? 0 }} Tiket Aktif
                        </span>
                    </div>

                    <div v-if="!feed.sla_queue || feed.sla_queue.length === 0" class="py-8 text-center text-xs text-slate-400">
                        Tidak ada deviasi suhu terbuka. Seluruh rantai dingin normal.
                    </div>
                    <div v-else class="space-y-2.5 max-h-[380px] overflow-y-auto pr-1">
                        <div
                            v-for="ticket in feed.sla_queue"
                            :key="ticket.id"
                            class="p-3 rounded-xl border border-rose-100 bg-rose-50/50 space-y-2 text-xs"
                        >
                            <div class="flex items-center justify-between">
                                <span class="font-bold text-rose-900">{{ ticket.exception_type }}</span>
                                <span class="px-2 py-0.5 rounded text-[10px] font-bold bg-rose-600 text-white">
                                    {{ ticket.severity }}
                                </span>
                            </div>
                            <p class="text-[11px] text-slate-700 font-semibold">{{ ticket.title }}</p>
                            <div class="flex items-center justify-between text-[10px] text-slate-500 pt-1 border-t border-rose-100">
                                <span>Order: <strong>{{ ticket.movement_number }}</strong></span>
                                <span>Elapsed: <strong>{{ ticket.elapsed_minutes }}m</strong></span>
                                <span
                                    class="font-bold"
                                    :class="ticket.ack_sla_status === 'BREACHED' ? 'text-rose-700' : 'text-slate-700'"
                                >
                                    SLA Ack: {{ ticket.ack_sla_status }}
                                </span>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</template>
