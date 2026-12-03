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
    title: string(),
    batches: object().def({ data: [] }),
    filters: object().def({}),
    experience: object().def({}),
});

// Simulator FEFO
const simForm = ref({
    sku_code: "",
    requested_qty: "",
    temp_regime: "FROZEN",
    isCalculating: false,
    result: null,
    errorMessage: "",
});

const calculateFefo = async () => {
    if (!simForm.value.sku_code || !simForm.value.requested_qty) {
        simForm.value.errorMessage = "Pilih SKU dan masukkan kuantitas yang dibutuhkan.";
        return;
    }

    simForm.value.isCalculating = true;
    simForm.value.errorMessage = "";
    simForm.value.result = null;

    try {
        const res = await axios.post("/admin/cold-chain/fefo/suggest", {
            sku_code: simForm.value.sku_code,
            requested_qty: parseFloat(simForm.value.requested_qty),
            temp_regime: simForm.value.temp_regime,
        });

        simForm.value.result = res.data.data;
    } catch (err) {
        simForm.value.errorMessage = err.response?.data?.meta?.message || "Gagal menghitung alokasi FEFO.";
    } finally {
        simForm.value.isCalculating = false;
    }
};

const setSimSku = (batch) => {
    simForm.value.sku_code = batch.sku_code;
    simForm.value.temp_regime = batch.temp_regime;
    simForm.value.requested_qty = batch.qty_on_hand;
};
</script>

<template>
    <Head :title="props.title" />

    <div class="space-y-6 max-w-7xl mx-auto">
        <!-- Header Banner -->
        <div class="bg-white border border-slate-200 rounded-2xl p-6 shadow-sm flex flex-wrap items-center justify-between gap-4">
            <div>
                <div class="flex items-center gap-2">
                    <span class="w-3 h-3 rounded-full bg-emerald-500 animate-pulse"></span>
                    <h1 class="text-2xl font-black text-slate-900 tracking-tight">Stok Batch & FEFO Allocation Engine</h1>
                </div>
                <p class="text-xs text-slate-500 mt-1">
                    {{ experience.blueprint_name }} · Urutan Otomatis First Expired First Out, Masa Simpan & Status QC
                </p>
            </div>
            <div class="flex items-center gap-2">
                <Link
                    href="/admin/cold-chain/chambers"
                    class="px-4 py-2.5 text-xs font-bold rounded-xl border border-slate-200 text-slate-700 bg-white hover:bg-slate-50 shadow-sm transition"
                >
                    ← Cold Storage Chambers
                </Link>
                <Link
                    href="/admin/cold-chain/reefer-assets"
                    class="px-4 py-2.5 text-xs font-bold rounded-xl bg-[#163D64] text-white hover:bg-[#0876CD] shadow-sm transition"
                >
                    Armada Reefer & Sensor →
                </Link>
            </div>
        </div>

        <!-- Simulator FEFO Card -->
        <div class="bg-white border border-slate-200 rounded-2xl p-6 shadow-sm space-y-4">
            <div class="flex items-center justify-between">
                <div>
                    <h2 class="text-sm font-black text-slate-900 uppercase tracking-wider">Kalkulator Simulasi FEFO Auto-Allocate</h2>
                    <p class="text-xs text-slate-500">Hitung pemenuhan order secara otomatis dari batch stok dengan kadaluarsa terdekat</p>
                </div>
            </div>

            <div v-if="simForm.errorMessage" class="p-3 rounded-xl bg-rose-50 text-rose-700 text-xs font-semibold">
                {{ simForm.errorMessage }}
            </div>

            <div class="grid grid-cols-1 md:grid-cols-4 gap-4">
                <div>
                    <label class="block text-xs font-bold text-slate-700 mb-1">Kode SKU *</label>
                    <input
                        type="text"
                        v-model="simForm.sku_code"
                        placeholder="Contoh: BEEF-WAGYU-A5"
                        class="w-full text-xs rounded-xl border-slate-300 focus:ring-[#163D64] focus:border-[#163D64]"
                    />
                </div>
                <div>
                    <label class="block text-xs font-bold text-slate-700 mb-1">Kuantitas Dibutuhkan *</label>
                    <input
                        type="number"
                        step="0.01"
                        v-model="simForm.requested_qty"
                        placeholder="Contoh: 150"
                        class="w-full text-xs rounded-xl border-slate-300 focus:ring-[#163D64] focus:border-[#163D64]"
                    />
                </div>
                <div>
                    <label class="block text-xs font-bold text-slate-700 mb-1">Rezim Suhu *</label>
                    <select
                        v-model="simForm.temp_regime"
                        class="w-full text-xs rounded-xl border-slate-300 focus:ring-[#163D64] focus:border-[#163D64]"
                    >
                        <option value="FROZEN">FROZEN (&lt; -18°C)</option>
                        <option value="CHILLED">CHILLED (0°C s/d 4°C)</option>
                        <option value="COOL_ROOM">COOL ROOM (&lt; 15°C)</option>
                    </select>
                </div>
                <div class="flex items-end">
                    <button
                        type="button"
                        @click="calculateFefo"
                        :disabled="simForm.isCalculating"
                        class="w-full py-2.5 px-4 text-xs font-black rounded-xl bg-[#163D64] text-white hover:bg-[#0876CD] transition disabled:opacity-50"
                    >
                        {{ simForm.isCalculating ? "Menghitung..." : "Jalankan Algoritma FEFO" }}
                    </button>
                </div>
            </div>

            <!-- Hasil Alokasi FEFO -->
            <div v-if="simForm.result" class="mt-4 p-4 rounded-xl border border-emerald-200 bg-emerald-50/40 space-y-3">
                <div class="flex flex-wrap items-center justify-between gap-2">
                    <div class="text-xs">
                        <span class="font-extrabold text-slate-900">Hasil FEFO: </span>
                        <span class="font-bold text-emerald-800">{{ simForm.result.allocated_total_qty }}</span> dari
                        <span class="font-bold text-slate-700">{{ simForm.result.requested_qty }}</span> berhasil dipenuhi
                        <span v-if="simForm.result.is_fully_satisfied" class="px-2 py-0.5 rounded-full text-[10px] font-black bg-emerald-100 text-emerald-800 ml-2">
                            TERPENUHI LENGKAP
                        </span>
                        <span v-else class="px-2 py-0.5 rounded-full text-[10px] font-black bg-amber-100 text-amber-800 ml-2">
                            KURANG {{ simForm.result.shortage_qty }}
                        </span>
                    </div>
                </div>

                <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-3">
                    <div
                        v-for="b in simForm.result.batches"
                        :key="b.batch_id"
                        class="p-3 bg-white rounded-xl border border-slate-200 shadow-2xs space-y-1.5 text-xs"
                    >
                        <div class="flex items-center justify-between">
                            <span class="font-mono font-black text-[#163D64]">{{ b.batch_lot_number }}</span>
                            <span
                                class="px-2 py-0.5 rounded-full text-[10px] font-bold"
                                :class="b.is_near_expiry ? 'bg-rose-100 text-rose-700' : 'bg-slate-100 text-slate-700'"
                            >
                                {{ b.days_until_expiration }} hari lagi
                            </span>
                        </div>
                        <div class="text-slate-600 font-medium">{{ b.sku_name }}</div>
                        <div class="flex items-center justify-between pt-1 border-t border-slate-100 text-[11px]">
                            <span class="text-slate-500">Alokasi: <strong class="text-emerald-700">{{ b.allocated_qty }} {{ b.uom }}</strong></span>
                            <span class="text-slate-400">Exp: {{ b.expired_at }}</span>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <!-- Tabel Batch Stok FEFO -->
        <div class="bg-white border border-slate-200 rounded-2xl p-5 shadow-sm space-y-4">
            <div class="flex items-center justify-between">
                <div>
                    <h2 class="text-sm font-black text-slate-900 uppercase tracking-wider">Inventaris Batch & Tanggal Kedaluwarsa</h2>
                    <p class="text-xs text-slate-500">Diurutkan otomatis dari tanggal kedaluwarsa terdekat (FEFO Priority)</p>
                </div>
            </div>

            <div class="overflow-x-auto">
                <table class="w-full text-xs text-left">
                    <thead class="bg-slate-50 text-slate-600 font-black uppercase text-[10px] tracking-wider border-b border-slate-200">
                        <tr>
                            <th class="p-3">Batch / Lot</th>
                            <th class="p-3">SKU & Nama Produk</th>
                            <th class="p-3">Kamar Dingin</th>
                            <th class="p-3">Stok Tersedia</th>
                            <th class="p-3">Tgl Kedaluwarsa</th>
                            <th class="p-3">Sisa Umur Simpan</th>
                            <th class="p-3">Status QC</th>
                            <th class="p-3 text-right">Aksi</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100">
                        <tr v-for="b in batches.data" :key="b.id" class="hover:bg-slate-50/80 transition">
                            <td class="p-3 font-mono font-bold text-[#163D64]">{{ b.batch_lot_number }}</td>
                            <td class="p-3">
                                <div class="font-bold text-slate-900">{{ b.sku_code }}</div>
                                <div class="text-[11px] text-slate-500">{{ b.sku_name }}</div>
                            </td>
                            <td class="p-3">
                                <span class="font-bold text-slate-700">{{ b.chamber?.code || "-" }}</span>
                                <div class="text-[10px] text-slate-400">{{ b.temp_regime }}</div>
                            </td>
                            <td class="p-3">
                                <span class="font-extrabold text-slate-900">{{ b.available_qty }} {{ b.uom }}</span>
                                <div class="text-[10px] text-slate-400">Total: {{ b.qty_on_hand }} (Rsv: {{ b.qty_reserved }})</div>
                            </td>
                            <td class="p-3 font-mono font-medium text-slate-700">{{ b.expired_at }}</td>
                            <td class="p-3">
                                <span
                                    class="px-2.5 py-0.5 rounded-full text-[10px] font-black"
                                    :class="b.days_until_expiration < 14 ? 'bg-rose-100 text-rose-700' : 'bg-emerald-100 text-emerald-800'"
                                >
                                    {{ b.days_until_expiration }} hari
                                </span>
                            </td>
                            <td class="p-3">
                                <span
                                    class="px-2.5 py-0.5 rounded-full text-[10px] font-black uppercase tracking-wider"
                                    :class="{
                                        'bg-emerald-100 text-emerald-800': b.qc_status === 'RELEASED',
                                        'bg-amber-100 text-amber-800': b.qc_status === 'HOLD_QC',
                                        'bg-rose-100 text-rose-800': b.qc_status === 'QUARANTINED',
                                        'bg-purple-100 text-purple-800': b.qc_status === 'RECALLED',
                                    }"
                                >
                                    {{ b.qc_status }}
                                </span>
                            </td>
                            <td class="p-3 text-right">
                                <button
                                    type="button"
                                    @click="setSimSku(b)"
                                    class="px-3 py-1 text-[11px] font-bold rounded-lg border border-slate-200 text-[#163D64] hover:bg-slate-100"
                                >
                                    Simulasi
                                </button>
                            </td>
                        </tr>
                        <tr v-if="batches.data.length === 0">
                            <td colspan="8" class="p-8 text-center text-slate-400">Belum ada data stok batch tercatat.</td>
                        </tr>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</template>
