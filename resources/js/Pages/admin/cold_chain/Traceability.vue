<script>
export default {
    layout: AppLayout,
};
</script>
<script setup>
import { ref } from "vue";
import axios from "axios";
import { Head, Link, router } from "@inertiajs/vue3";
import { notify } from "notiwind";
import { array, object, string } from "vue-types";
import AppLayout from "@/layouts/apps.vue";

const props = defineProps({
    title: string().def("Traceability & Recall Radar"),
    initialLot: string().def(""),
    genealogyData: object().def(null),
    activeBatches: array().def([]),
    recentCampaigns: array().def([]),
    experience: object().def({}),
});

const searchLotInput = ref(props.initialLot || "");
const isLoading = ref(false);
const activeGenealogy = ref(props.genealogyData);

const searchLot = (lotToSearch) => {
    const lot = lotToSearch || searchLotInput.value;
    if (!lot) return;

    searchLotInput.value = lot;
    router.get(
        "/admin/cold-chain/traceability",
        { lot: lot },
        {
            preserveState: true,
            preserveScroll: true,
            onSuccess: (page) => {
                activeGenealogy.value = page.props.genealogyData;
            },
        }
    );
};

// Modal Recall 1-Klik
const isRecallModalOpen = ref(false);
const recallForm = ref({
    batch_lot_number: "",
    severity: "CLASS_I_CRITICAL",
    reason: "",
    isSubmitting: false,
});

const openRecallModal = (lotNumber) => {
    recallForm.value.batch_lot_number = lotNumber || searchLotInput.value || "";
    recallForm.value.severity = "CLASS_I_CRITICAL";
    recallForm.value.reason = "";
    isRecallModalOpen.value = true;
};

const submitRecall = async () => {
    if (!recallForm.value.batch_lot_number || !recallForm.value.reason) {
        notify(
            {
                type: "error",
                title: "Validasi Gagal",
                message: "Nomor Lot dan alasan penarikan wajib diisi.",
            },
            4000
        );
        return;
    }

    recallForm.value.isSubmitting = true;
    try {
        const res = await axios.post("/admin/cold-chain/recalls", {
            batch_lot_number: recallForm.value.batch_lot_number,
            severity: recallForm.value.severity,
            reason: recallForm.value.reason,
        });

        notify(
            {
                type: "success",
                title: "Recall Berhasil Diinisiasi",
                message: res.data.message || "Seluruh stok telah diblokir dan order dikarantina.",
            },
            5000
        );

        isRecallModalOpen.value = false;
        searchLot(recallForm.value.batch_lot_number);
    } catch (err) {
        notify(
            {
                type: "error",
                title: "Gagal Inisiasi Recall",
                message: err.response?.data?.message || "Terjadi kesalahan saat memproses penarikan.",
            },
            5000
        );
    } finally {
        recallForm.value.isSubmitting = false;
    }
};

const getSeverityClass = (sev) => {
    if (sev === "CLASS_I_CRITICAL") return "bg-rose-100 text-rose-800 border-rose-300";
    if (sev === "CLASS_II_HIGH") return "bg-amber-100 text-amber-800 border-amber-300";
    return "bg-blue-100 text-blue-800 border-blue-300";
};

const getReleaseDecisionBadge = (decision) => {
    if (decision === "SAFE_TO_RELEASE") return "bg-emerald-100 text-emerald-800 border-emerald-300";
    if (decision === "HOLD_FOR_QC") return "bg-amber-100 text-amber-800 border-amber-300";
    return "bg-rose-100 text-rose-800 border-rose-300";
};
</script>

<template>
    <Head :title="props.title" />

    <div class="space-y-6 max-w-7xl mx-auto pb-12">
        <!-- Header Banner -->
        <div class="bg-white border border-slate-200 rounded-2xl p-6 shadow-sm flex flex-wrap items-center justify-between gap-4">
            <div>
                <div class="flex items-center gap-2">
                    <span class="w-3 h-3 rounded-full bg-rose-500 animate-pulse"></span>
                    <h1 class="text-2xl font-black text-slate-900 tracking-tight">Lot Genealogy & 1-Click Recall Radar</h1>
                </div>
                <p class="text-xs text-slate-500 mt-1">
                    Pelacakan Silsilah Batch Hulu-ke-Hilir, Isolasi Kontaminasi Serentak & Manajemen CAPA CDOB / HACCP
                </p>
            </div>
            <div class="flex items-center gap-3">
                <button
                    @click="openRecallModal(searchLotInput)"
                    class="px-4 py-2.5 bg-rose-600 hover:bg-rose-700 text-white font-bold text-xs rounded-xl shadow-md flex items-center gap-2 transition"
                >
                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-3L13.732 4c-.77-1.333-2.694-1.333-3.464 0L3.34 16c-.77 1.333.192 3 1.732 3z" />
                    </svg>
                    Eksekusi Hold & Recall 1-Klik
                </button>
            </div>
        </div>

        <!-- Search Radar Card -->
        <div class="bg-slate-900 text-white rounded-2xl p-6 shadow-md border border-slate-800 space-y-4">
            <div class="flex flex-col md:flex-row items-center gap-3">
                <div class="relative flex-1 w-full">
                    <span class="absolute inset-y-0 left-0 flex items-center pl-3 pointer-events-none text-slate-400">
                        <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z" />
                        </svg>
                    </span>
                    <input
                        v-model="searchLotInput"
                        @keydown.enter="searchLot()"
                        type="text"
                        placeholder="Ketik Nomor Batch / Lot (contoh: LOT-VAX-202611-001, BATCH-FRZ-001)..."
                        class="w-full bg-slate-800 border border-slate-700 text-white pl-10 pr-4 py-2.5 rounded-xl text-sm focus:ring-2 focus:ring-rose-500 focus:border-rose-500"
                    />
                </div>
                <button
                    @click="searchLot()"
                    class="w-full md:w-auto px-6 py-2.5 bg-blue-600 hover:bg-blue-700 font-semibold text-sm rounded-xl transition flex items-center justify-center gap-2"
                >
                    Lacak Silsilah Lot
                </button>
            </div>

            <!-- Quick click batch suggestions -->
            <div v-if="activeBatches && activeBatches.length > 0" class="flex flex-wrap items-center gap-2 pt-1 text-xs">
                <span class="text-slate-400">Batch Aktif Cepat:</span>
                <button
                    v-for="b in activeBatches"
                    :key="b.batch_lot_number"
                    @click="searchLot(b.batch_lot_number)"
                    class="px-2.5 py-1 bg-slate-800 hover:bg-slate-700 border border-slate-700 text-slate-200 rounded-lg transition"
                >
                    {{ b.batch_lot_number }}
                    <span v-if="b.qc_status === 'RECALLED'" class="text-rose-400 font-bold ml-1">(RECALLED)</span>
                </button>
            </div>
        </div>

        <!-- 3-Kolom Silsilah Lot (Genealogy Radar) -->
        <div v-if="activeGenealogy" class="space-y-4">
            <!-- Lot Summary Banner -->
            <div class="bg-blue-50 border border-blue-200 rounded-xl p-4 flex flex-wrap items-center justify-between gap-4">
                <div>
                    <span class="text-xs font-bold uppercase tracking-wider text-blue-600">Hasil Pelacakan Lot Terverifikasi</span>
                    <h2 class="text-xl font-black text-slate-900 mt-0.5">
                        {{ activeGenealogy.batch_lot_number }}
                        <span class="text-sm font-normal text-slate-600">({{ activeGenealogy.sku_code }} - {{ activeGenealogy.sku_name }})</span>
                    </h2>
                </div>
                <div class="flex items-center gap-3">
                    <span class="text-xs px-3 py-1 rounded-full font-bold bg-white border border-slate-300 text-slate-700">
                        Total Gudang: {{ activeGenealogy.hulu?.total_qty_on_hand ?? 0 }}
                    </span>
                    <span class="text-xs px-3 py-1 rounded-full font-bold bg-white border border-slate-300 text-slate-700">
                        In-Transit: {{ activeGenealogy.hilir?.qty_in_transit ?? 0 }}
                    </span>
                    <button
                        @click="openRecallModal(activeGenealogy.batch_lot_number)"
                        class="px-3 py-1.5 bg-rose-600 hover:bg-rose-700 text-white font-bold text-xs rounded-lg transition"
                    >
                        Tarik Lot Ini
                    </button>
                </div>
            </div>

            <!-- 3 Columns Grid -->
            <div class="grid grid-cols-1 lg:grid-cols-3 gap-6">
                <!-- Kolom 1: Hulu (Cold Storage & Stok Batch) -->
                <div class="bg-white border border-slate-200 rounded-2xl p-5 shadow-sm space-y-4">
                    <div class="flex items-center justify-between pb-3 border-b border-slate-100">
                        <div class="flex items-center gap-2">
                            <span class="p-2 bg-blue-100 text-blue-700 rounded-lg">
                                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 21V5a2 2 0 00-2-2H7a2 2 0 00-2 2v16m14 0h2m-2 0h-5m-9 0H3m2 0h5M9 7h1m-1 4h1m4-4h1m-1 4h1m-5 10v-5a1 1 0 011-1h2a1 1 0 011 1v5m-4 0h4" />
                                </svg>
                            </span>
                            <div>
                                <h3 class="font-bold text-slate-900 text-sm">1. Hulu: Cold Storage & Stok</h3>
                                <p class="text-xs text-slate-500">Penyimpanan Kamar Dingin</p>
                            </div>
                        </div>
                        <span class="text-xs font-bold text-blue-600">
                            {{ activeGenealogy.hulu?.chambers_count ?? 0 }} Ruang
                        </span>
                    </div>

                    <div v-if="!activeGenealogy.hulu?.batches || activeGenealogy.hulu.batches.length === 0" class="text-xs text-slate-400 text-center py-6">
                        Tidak ada stok tercatat di Cold Storage saat ini.
                    </div>
                    <div v-else class="space-y-3">
                        <div
                            v-for="b in activeGenealogy.hulu.batches"
                            :key="b.batch_id"
                            class="p-3 rounded-xl border border-slate-100 bg-slate-50 space-y-2 text-xs"
                        >
                            <div class="flex items-center justify-between">
                                <span class="font-bold text-slate-800">{{ b.chamber_code }} · {{ b.chamber_name }}</span>
                                <span
                                    :class="b.qc_status === 'RECALLED' ? 'bg-rose-100 text-rose-700 font-bold' : 'bg-emerald-100 text-emerald-700 font-bold'"
                                    class="px-2 py-0.5 rounded-full text-[10px]"
                                >
                                    {{ b.qc_status }}
                                </span>
                            </div>
                            <div class="grid grid-cols-2 gap-2 text-slate-600">
                                <div>Stok: <strong class="text-slate-900">{{ b.qty_on_hand }}</strong></div>
                                <div>Reserved: <strong class="text-slate-900">{{ b.qty_reserved }}</strong></div>
                                <div>Rezim: <span class="text-slate-800">{{ b.temp_regime }}</span></div>
                                <div>Expired: <span class="text-slate-800">{{ b.expired_at || '-' }}</span></div>
                            </div>
                            <div v-if="b.coa_number" class="text-[10px] text-slate-500 pt-1 border-t border-slate-200">
                                CoA: {{ b.coa_number }}
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Kolom 2: Tengah (Armada Reefer & Thermal Risk) -->
                <div class="bg-white border border-slate-200 rounded-2xl p-5 shadow-sm space-y-4">
                    <div class="flex items-center justify-between pb-3 border-b border-slate-100">
                        <div class="flex items-center gap-2">
                            <span class="p-2 bg-indigo-100 text-indigo-700 rounded-lg">
                                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13 10V3L4 14h7v7l9-11h-7z" />
                                </svg>
                            </span>
                            <div>
                                <h3 class="font-bold text-slate-900 text-sm">2. Tengah: Armada & Suhu</h3>
                                <p class="text-xs text-slate-500">Perjalanan & Stabilitas Termal</p>
                            </div>
                        </div>
                        <span class="text-xs font-bold text-indigo-600">
                            {{ activeGenealogy.tengah?.total_orders ?? 0 }} Pengiriman
                        </span>
                    </div>

                    <div v-if="!activeGenealogy.tengah?.orders || activeGenealogy.tengah.orders.length === 0" class="text-xs text-slate-400 text-center py-6">
                        Belum ada order pengiriman untuk lot ini.
                    </div>
                    <div v-else class="space-y-3">
                        <div
                            v-for="ord in activeGenealogy.tengah.orders"
                            :key="ord.order_id"
                            class="p-3 rounded-xl border border-slate-100 bg-slate-50 space-y-2 text-xs"
                        >
                            <div class="flex items-center justify-between">
                                <Link
                                    :href="`/admin/movements/${ord.order_id}`"
                                    class="font-bold text-blue-600 hover:underline"
                                >
                                    {{ ord.movement_number }}
                                </Link>
                                <span class="px-2 py-0.5 rounded-full text-[10px] font-bold bg-slate-200 text-slate-700">
                                    {{ ord.lifecycle_status }}
                                </span>
                            </div>
                            <div class="grid grid-cols-2 gap-2 text-slate-600">
                                <div>Muatan Lot: <strong>{{ ord.allocated_qty }}</strong></div>
                                <div>Risk Score: <strong :class="ord.thermal_risk_score >= 70 ? 'text-rose-600' : 'text-slate-900'">{{ ord.thermal_risk_score }}/100</strong></div>
                                <div>MKT: <span>{{ ord.mkt_celsius !== null ? ord.mkt_celsius + '°C' : '-' }}</span></div>
                                <div>Insiden: <span :class="ord.exceptions_count > 0 ? 'text-rose-600 font-bold' : ''">{{ ord.exceptions_count }} tiket</span></div>
                            </div>
                            <div class="flex items-center justify-between pt-1 border-t border-slate-200">
                                <span class="text-[10px] text-slate-500">Status Pelepasan:</span>
                                <span
                                    :class="getReleaseDecisionBadge(ord.release_decision)"
                                    class="px-2 py-0.5 rounded-full text-[10px] font-bold border"
                                >
                                    {{ ord.release_decision }}
                                </span>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Kolom 3: Hilir (Tujuan / Toko Penerima) -->
                <div class="bg-white border border-slate-200 rounded-2xl p-5 shadow-sm space-y-4">
                    <div class="flex items-center justify-between pb-3 border-b border-slate-100">
                        <div class="flex items-center gap-2">
                            <span class="p-2 bg-emerald-100 text-emerald-700 rounded-lg">
                                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17.657 16.657L13.414 20.9a1.998 1.998 0 01-2.827 0l-4.244-4.243a8 8 0 1111.314 0z" />
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 11a3 3 0 11-6 0 3 3 0 016 0z" />
                                </svg>
                            </span>
                            <div>
                                <h3 class="font-bold text-slate-900 text-sm">3. Hilir: Titik Penerima</h3>
                                <p class="text-xs text-slate-500">Toko & Konsumen Terdampak</p>
                            </div>
                        </div>
                        <span class="text-xs font-bold text-emerald-600">
                            {{ activeGenealogy.hilir?.destinations?.length ?? 0 }} Titik
                        </span>
                    </div>

                    <div v-if="!activeGenealogy.hilir?.destinations || activeGenealogy.hilir.destinations.length === 0" class="text-xs text-slate-400 text-center py-6">
                        Belum ada data tujuan/penerima.
                    </div>
                    <div v-else class="space-y-3">
                        <div
                            v-for="(dest, idx) in activeGenealogy.hilir.destinations"
                            :key="idx"
                            class="p-3 rounded-xl border border-slate-100 bg-slate-50 space-y-1 text-xs"
                        >
                            <div class="font-bold text-slate-800">{{ dest }}</div>
                            <div class="text-[11px] text-slate-500">
                                Penerima: {{ activeGenealogy.hilir.recipients?.[idx] || 'Store PIC' }}
                            </div>
                        </div>

                        <div class="pt-2 border-t border-slate-200 text-xs space-y-1">
                            <div class="flex justify-between text-slate-600">
                                <span>Total Diterima / Sampai:</span>
                                <strong class="text-emerald-700">{{ activeGenealogy.hilir?.qty_completed ?? 0 }}</strong>
                            </div>
                            <div class="flex justify-between text-slate-600">
                                <span>Sedang Perjalanan:</span>
                                <strong class="text-blue-700">{{ activeGenealogy.hilir?.qty_in_transit ?? 0 }}</strong>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <!-- Panel Riwayat Kampanye Recall Aktif -->
        <div class="bg-white border border-slate-200 rounded-2xl p-6 shadow-sm space-y-4">
            <div class="flex items-center justify-between">
                <div class="flex items-center gap-2">
                    <span class="w-2.5 h-2.5 rounded-full bg-rose-500"></span>
                    <h3 class="font-bold text-slate-900 text-base">Riwayat Kampanye Penarikan (Cold Recall Campaigns)</h3>
                </div>
                <span class="text-xs text-slate-500">Standar Penarikan Pangan HACCP / BPOM</span>
            </div>

            <div v-if="!recentCampaigns || recentCampaigns.length === 0" class="text-xs text-slate-400 text-center py-8">
                Belum ada kampanye penarikan lot yang aktif.
            </div>
            <div v-else class="overflow-x-auto">
                <table class="w-full text-left text-xs text-slate-600">
                    <thead class="bg-slate-50 text-slate-700 uppercase font-bold text-[10px] tracking-wider border-y border-slate-200">
                        <tr>
                            <th class="py-3 px-4">Kode Recall</th>
                            <th class="py-3 px-4">Nomor Batch / Lot</th>
                            <th class="py-3 px-4">Severity</th>
                            <th class="py-3 px-4">Chambers</th>
                            <th class="py-3 px-4">Orders</th>
                            <th class="py-3 px-4">Total Qty</th>
                            <th class="py-3 px-4">Status</th>
                            <th class="py-3 px-4">Alasan Penarikan</th>
                            <th class="py-3 px-4">Waktu</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100">
                        <tr v-for="c in recentCampaigns" :key="c.id" class="hover:bg-slate-50">
                            <td class="py-3 px-4 font-bold text-slate-900">{{ c.recall_code }}</td>
                            <td class="py-3 px-4 font-mono font-semibold text-blue-600 cursor-pointer" @click="searchLot(c.batch_lot_number)">
                                {{ c.batch_lot_number }}
                            </td>
                            <td class="py-3 px-4">
                                <span :class="getSeverityClass(c.severity)" class="px-2 py-0.5 rounded-full text-[10px] font-bold border">
                                    {{ c.severity }}
                                </span>
                            </td>
                            <td class="py-3 px-4 font-semibold text-slate-800">{{ c.affected_chambers_count }}</td>
                            <td class="py-3 px-4 font-semibold text-slate-800">{{ c.affected_orders_count }}</td>
                            <td class="py-3 px-4 font-bold text-slate-900">{{ c.total_affected_qty }}</td>
                            <td class="py-3 px-4">
                                <span class="px-2 py-0.5 rounded-full text-[10px] font-bold bg-rose-100 text-rose-800">
                                    {{ c.status }}
                                </span>
                            </td>
                            <td class="py-3 px-4 max-w-xs truncate text-slate-500" :title="c.reason">{{ c.reason }}</td>
                            <td class="py-3 px-4 text-slate-400 text-[11px]">{{ new Date(c.created_at).toLocaleString('id-ID') }}</td>
                        </tr>
                    </tbody>
                </table>
            </div>
        </div>

        <!-- Modal Eksekusi Hold & Recall 1-Klik -->
        <div v-if="isRecallModalOpen" class="fixed inset-0 z-50 bg-slate-900/60 backdrop-blur-sm flex items-center justify-center p-4">
            <div class="bg-white rounded-2xl max-w-lg w-full p-6 shadow-2xl border border-slate-200 space-y-4">
                <div class="flex items-center justify-between pb-3 border-b border-slate-100">
                    <div class="flex items-center gap-2">
                        <span class="p-2 bg-rose-100 text-rose-600 rounded-lg">
                            <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-3L13.732 4c-.77-1.333-2.694-1.333-3.464 0L3.34 16c-.77 1.333.192 3 1.732 3z" />
                            </svg>
                        </span>
                        <div>
                            <h3 class="text-base font-bold text-slate-900">Eksekusi Hold & Recall 1-Klik</h3>
                            <p class="text-xs text-slate-500">Karantina Serentak Seluruh Gudang & Armada Reefer</p>
                        </div>
                    </div>
                    <button @click="isRecallModalOpen = false" class="text-slate-400 hover:text-slate-600">✕</button>
                </div>

                <div class="space-y-3 text-xs">
                    <div>
                        <label class="block font-semibold text-slate-700 mb-1">Nomor Batch / Lot</label>
                        <input
                            v-model="recallForm.batch_lot_number"
                            type="text"
                            placeholder="Contoh: LOT-VAX-202611-001"
                            class="w-full border border-slate-300 rounded-xl px-3 py-2 text-xs font-mono focus:ring-2 focus:ring-rose-500"
                        />
                    </div>

                    <div>
                        <label class="block font-semibold text-slate-700 mb-1">Tingkat Kegawatan (Severity Class)</label>
                        <select
                            v-model="recallForm.severity"
                            class="w-full border border-slate-300 rounded-xl px-3 py-2 text-xs focus:ring-2 focus:ring-rose-500"
                        >
                            <option value="CLASS_I_CRITICAL">CLASS I CRITICAL (Resiko Kesehatan Berat / Kontaminasi Fatal)</option>
                            <option value="CLASS_II_HIGH">CLASS II HIGH (Penyimpangan Mutu Signifikan / Suhu Ekstrem)</option>
                            <option value="CLASS_III_ADVISORY">CLASS III ADVISORY (Ketidaksesuaian Label / Administrasi)</option>
                        </select>
                    </div>

                    <div>
                        <label class="block font-semibold text-slate-700 mb-1">Uraian Alasan Penarikan (Mandatori)</label>
                        <textarea
                            v-model="recallForm.reason"
                            rows="3"
                            placeholder="Jelaskan temuan investigasi laboratorium, laporan suplier, atau insiden suhu yang mendasari penarikan..."
                            class="w-full border border-slate-300 rounded-xl px-3 py-2 text-xs focus:ring-2 focus:ring-rose-500"
                        ></textarea>
                    </div>

                    <div class="p-3 bg-rose-50 border border-rose-200 rounded-xl text-rose-800 text-[11px] leading-relaxed">
                        <strong>Dampak Eksekusi Otomatis:</strong>
                        <ul class="list-disc pl-4 mt-1 space-y-0.5">
                            <li>Seluruh stok lot di cold storage diubah ke status <code>RECALLED</code> dan diblokir dari FEFO.</li>
                            <li>Seluruh order pengiriman aktif yang membawa lot ini diubah ke <code>AUTO_QUARANTINED</code>.</li>
                            <li>Tiket insiden <code>PRODUCT_RECALL</code> otomatis dibuat untuk dispatcher dan tim armada.</li>
                            <li>Event outbox ERP diterbitkan ke <code>Inventory V2</code>.</li>
                        </ul>
                    </div>
                </div>

                <div class="flex items-center justify-end gap-3 pt-3 border-t border-slate-100">
                    <button
                        @click="isRecallModalOpen = false"
                        class="px-4 py-2 border border-slate-300 text-slate-700 rounded-xl text-xs hover:bg-slate-50 transition"
                    >
                        Batal
                    </button>
                    <button
                        @click="submitRecall()"
                        :disabled="recallForm.isSubmitting"
                        class="px-5 py-2 bg-rose-600 hover:bg-rose-700 text-white font-bold rounded-xl text-xs shadow-md disabled:opacity-50 transition"
                    >
                        {{ recallForm.isSubmitting ? 'Memproses Karantina...' : 'Konfirmasi Eksekusi Recall' }}
                    </button>
                </div>
            </div>
        </div>
    </div>
</template>
