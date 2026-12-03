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
    chambers: array().def([]),
    experience: object().def({}),
});

// Modal Input / Simulasi Pembacaan Suhu
const selectedChamber = ref(null);
const tempForm = ref({
    temperature_c: "",
    humidity_pct: "",
    isSubmitting: false,
    errorMessage: "",
});

const openTempModal = (chm) => {
    selectedChamber.value = chm;
    tempForm.value.temperature_c = chm.current_temp_c !== null ? chm.current_temp_c : chm.target_min_c;
    tempForm.value.humidity_pct = chm.current_humidity_pct !== null ? chm.current_humidity_pct : 85;
    tempForm.value.errorMessage = "";
};

const closeTempModal = () => {
    selectedChamber.value = null;
    tempForm.value.errorMessage = "";
};

const submitTempReading = async () => {
    if (tempForm.value.temperature_c === "") {
        tempForm.value.errorMessage = "Suhu kamar dingin wajib diisi.";
        return;
    }

    tempForm.value.isSubmitting = true;
    tempForm.value.errorMessage = "";

    try {
        const res = await axios.post(`/admin/cold-chain/chambers/${selectedChamber.value.id}/record-temp`, {
            temperature_c: parseFloat(tempForm.value.temperature_c),
            humidity_pct: tempForm.value.humidity_pct !== "" ? parseFloat(tempForm.value.humidity_pct) : null,
        });

        notify({ type: "success", group: "top", text: res.data.meta.message }, 3000);
        closeTempModal();
        router.reload();
    } catch (err) {
        tempForm.value.errorMessage = err.response?.data?.meta?.message || "Gagal mencatat suhu ruang pendingin.";
    } finally {
        tempForm.value.isSubmitting = false;
    }
};
</script>

<template>
    <Head :title="props.title" />

    <div class="space-y-6 max-w-7xl mx-auto">
        <!-- Header Banner -->
        <div class="bg-white border border-slate-200 rounded-2xl p-6 shadow-sm flex flex-wrap items-center justify-between gap-4">
            <div>
                <div class="flex items-center gap-2">
                    <span class="w-3 h-3 rounded-full bg-cyan-500 animate-pulse"></span>
                    <h1 class="text-2xl font-black text-slate-900 tracking-tight">Cold Storage Chambers & Ante-Rooms</h1>
                </div>
                <p class="text-xs text-slate-500 mt-1">
                    {{ experience.blueprint_name }} · Pemantauan Ruang Pendingin, Ante-Room & Kapasitas Palet (Standar BPOM CDOB)
                </p>
            </div>
            <div class="flex items-center gap-2">
                <Link
                    href="/admin/cold-chain/inventory-fefo"
                    class="px-4 py-2.5 text-xs font-bold rounded-xl border border-slate-200 text-slate-700 bg-white hover:bg-slate-50 shadow-sm transition"
                >
                    Stok Batch & FEFO →
                </Link>
                <Link
                    href="/admin/cold-chain/reefer-assets"
                    class="px-4 py-2.5 text-xs font-bold rounded-xl bg-[#163D64] text-white hover:bg-[#0876CD] shadow-sm transition"
                >
                    Armada Reefer & Sensor →
                </Link>
            </div>
        </div>

        <!-- Chambers Grid -->
        <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-4 gap-5">
            <div
                v-for="chm in chambers"
                :key="chm.id"
                class="bg-white border rounded-2xl p-5 shadow-sm flex flex-col justify-between space-y-4 transition"
                :class="{
                    'border-emerald-300 ring-1 ring-emerald-200': chm.status === 'NORMAL',
                    'border-amber-300 ring-1 ring-amber-200 bg-amber-50/10': chm.status === 'WARNING',
                    'border-rose-400 ring-2 ring-rose-200 bg-rose-50/20': chm.status === 'EXCURSION',
                    'border-slate-300': chm.status === 'MAINTENANCE',
                }"
            >
                <div class="space-y-3">
                    <div class="flex items-center justify-between">
                        <span class="font-mono text-xs font-black text-[#163D64] px-2.5 py-1 rounded-lg bg-slate-100">
                            {{ chm.code }}
                        </span>
                        <span
                            class="px-2.5 py-0.5 rounded-full text-[10px] font-black uppercase tracking-wider"
                            :class="{
                                'bg-emerald-100 text-emerald-800': chm.status === 'NORMAL',
                                'bg-amber-100 text-amber-800': chm.status === 'WARNING',
                                'bg-rose-100 text-rose-800 animate-pulse': chm.status === 'EXCURSION',
                                'bg-slate-100 text-slate-600': chm.status === 'MAINTENANCE',
                            }"
                        >
                            {{ chm.status }}
                        </span>
                    </div>

                    <div>
                        <h3 class="text-sm font-black text-slate-900">{{ chm.name }}</h3>
                        <p class="text-[11px] text-slate-500 mt-0.5">{{ chm.location_pool?.name || "Hub Utama" }}</p>
                    </div>

                    <!-- Temp Display -->
                    <div class="p-4 rounded-xl bg-slate-50 border border-slate-100 flex items-center justify-between">
                        <div>
                            <span class="text-[10px] font-bold text-slate-400 uppercase tracking-wider">Suhu Terbaca</span>
                            <div class="text-2xl font-black text-slate-900 mt-0.5">
                                {{ chm.current_temp_c !== null ? `${chm.current_temp_c}°C` : "-" }}
                            </div>
                        </div>
                        <div class="text-right">
                            <span class="text-[10px] font-bold text-slate-400 uppercase tracking-wider">Target Standar</span>
                            <div class="text-xs font-bold text-slate-700 mt-1">
                                {{ chm.target_min_c }}°C s/d {{ chm.target_max_c }}°C
                            </div>
                            <div class="text-[10px] text-slate-500 font-semibold">{{ chm.temp_regime }}</div>
                        </div>
                    </div>

                    <!-- Pallet Occupancy -->
                    <div class="space-y-1.5 text-xs">
                        <div class="flex justify-between text-[11px] font-bold text-slate-600">
                            <span>Okupansi Palet:</span>
                            <span>{{ chm.occupied_pallets }} / {{ chm.capacity_pallets }} Palet</span>
                        </div>
                        <div class="w-full bg-slate-100 rounded-full h-2 overflow-hidden">
                            <div
                                class="bg-[#163D64] h-2 rounded-full transition-all"
                                :style="{ width: `${Math.min(100, (chm.occupied_pallets / (chm.capacity_pallets || 1)) * 100)}%` }"
                            ></div>
                        </div>
                    </div>
                </div>

                <div class="pt-3 border-t border-slate-100 flex items-center justify-between">
                    <span class="text-[10px] text-slate-400">
                        {{ chm.last_ping_at ? `Ping: ${new Date(chm.last_ping_at).toLocaleTimeString()}` : "Belum ada ping" }}
                    </span>
                    <button
                        type="button"
                        @click="openTempModal(chm)"
                        class="px-3 py-1.5 text-xs font-bold rounded-xl bg-[#163D64] text-white hover:bg-[#0876CD] transition"
                    >
                        Catat Suhu
                    </button>
                </div>
            </div>
        </div>

        <!-- Modal Catat Suhu -->
        <div v-if="selectedChamber" class="fixed inset-0 z-50 flex items-center justify-center bg-slate-900/50 p-4 backdrop-blur-sm">
            <div class="bg-white rounded-2xl p-6 max-w-md w-full shadow-2xl border border-slate-200 space-y-4">
                <h3 class="text-base font-black text-slate-900">Catat Pembacaan Sensor Ruang Dingin</h3>
                <p class="text-xs text-slate-500">
                    Input pembacaan probe sensor untuk <strong>{{ selectedChamber.name }} ({{ selectedChamber.code }})</strong>.
                    Target: {{ selectedChamber.target_min_c }}°C s/d {{ selectedChamber.target_max_c }}°C.
                </p>

                <div v-if="tempForm.errorMessage" class="p-3 rounded-xl bg-rose-50 text-rose-700 text-xs font-semibold">
                    {{ tempForm.errorMessage }}
                </div>

                <div class="space-y-3">
                    <div>
                        <label class="block text-xs font-bold text-slate-700 mb-1">Suhu Ruang (°C) *</label>
                        <input
                            type="number"
                            step="0.1"
                            v-model="tempForm.temperature_c"
                            class="w-full text-xs rounded-xl border-slate-300 focus:ring-[#163D64] focus:border-[#163D64]"
                        />
                    </div>
                    <div>
                        <label class="block text-xs font-bold text-slate-700 mb-1">Kelembaban Relatif (%)</label>
                        <input
                            type="number"
                            step="0.1"
                            v-model="tempForm.humidity_pct"
                            placeholder="Contoh: 85.0"
                            class="w-full text-xs rounded-xl border-slate-300 focus:ring-[#163D64] focus:border-[#163D64]"
                        />
                    </div>
                </div>

                <div class="flex items-center justify-end gap-2 pt-2">
                    <button
                        type="button"
                        @click="closeTempModal"
                        class="px-4 py-2 text-xs font-bold rounded-xl border border-slate-300 text-slate-700 hover:bg-slate-50"
                    >
                        Batal
                    </button>
                    <button
                        type="button"
                        @click="submitTempReading"
                        :disabled="tempForm.isSubmitting"
                        class="px-4 py-2 text-xs font-bold rounded-xl bg-[#163D64] text-white hover:bg-[#0876CD] disabled:opacity-50"
                    >
                        {{ tempForm.isSubmitting ? "Menyimpan..." : "Simpan Pembacaan" }}
                    </button>
                </div>
            </div>
        </div>
    </div>
</template>
