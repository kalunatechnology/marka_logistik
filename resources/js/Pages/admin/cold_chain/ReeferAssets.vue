<script>
export default {
    layout: AppLayout,
};
</script>
<script setup>
import { Head, Link } from "@inertiajs/vue3";
import { array, object, string } from "vue-types";
import AppLayout from "@/layouts/apps.vue";

const props = defineProps({
    title: string(),
    trailers: array().def([]),
    sensors: array().def([]),
    experience: object().def({}),
});
</script>

<template>
    <Head :title="props.title" />

    <div class="space-y-6 max-w-7xl mx-auto">
        <!-- Header Banner -->
        <div class="bg-white border border-slate-200 rounded-2xl p-6 shadow-sm flex flex-wrap items-center justify-between gap-4">
            <div>
                <div class="flex items-center gap-2">
                    <span class="w-3 h-3 rounded-full bg-blue-500 animate-pulse"></span>
                    <h1 class="text-2xl font-black text-slate-900 tracking-tight">Reefer Multi-Compartment & Kalibrasi Sensor</h1>
                </div>
                <p class="text-xs text-slate-500 mt-1">
                    {{ experience.blueprint_name }} · Armada Dual-Temp, Multi-Zone & Kepatuhan Sertifikat Kalibrasi BPOM CDOB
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
                    href="/admin/cold-chain/inventory-fefo"
                    class="px-4 py-2.5 text-xs font-bold rounded-xl bg-[#163D64] text-white hover:bg-[#0876CD] shadow-sm transition"
                >
                    Stok Batch & FEFO →
                </Link>
            </div>
        </div>

        <!-- 1. Armada Reefer Multi-Compartment Grid -->
        <div class="bg-white border border-slate-200 rounded-2xl p-5 shadow-sm space-y-4">
            <div>
                <h2 class="text-sm font-black text-slate-900 uppercase tracking-wider">Armada Reefer Multi-Kompartemen (Dual-Temp)</h2>
                <p class="text-xs text-slate-500">Konfigurasi zona suhu terpisah (Front / Rear) dalam 1 unit truk box pendingin</p>
            </div>

            <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                <div
                    v-for="t in trailers"
                    :key="t.id"
                    class="p-5 rounded-2xl border border-slate-200 bg-slate-50/40 space-y-3.5"
                >
                    <div class="flex items-center justify-between">
                        <div>
                            <span class="font-mono text-xs font-black text-slate-800">{{ t.plate_number }}</span>
                            <h3 class="text-sm font-black text-[#163D64] mt-0.5">{{ t.name }}</h3>
                        </div>
                        <span class="px-2.5 py-0.5 rounded-full text-[10px] font-black bg-blue-100 text-blue-800">
                            {{ t.compartments.length }} Kompartemen
                        </span>
                    </div>

                    <!-- Compartments Sub-List -->
                    <div class="space-y-2">
                        <div
                            v-for="c in t.compartments"
                            :key="c.id"
                            class="p-3 bg-white rounded-xl border border-slate-200 flex items-center justify-between gap-3 text-xs"
                        >
                            <div class="space-y-0.5">
                                <div class="flex items-center gap-2">
                                    <span class="font-mono font-bold text-slate-800">{{ c.compartment_code }}</span>
                                    <span
                                        class="px-2 py-0.2 rounded-full text-[9px] font-bold"
                                        :class="c.temp_regime === 'FROZEN' ? 'bg-cyan-100 text-cyan-800' : 'bg-emerald-100 text-emerald-800'"
                                    >
                                        {{ c.temp_regime }}
                                    </span>
                                </div>
                                <div class="text-[11px] text-slate-500">
                                    Target: {{ c.min_temp_c }}°C s/d {{ c.max_temp_c }}°C · Max: {{ c.max_pallets || "-" }} Palet
                                </div>
                            </div>

                            <div class="text-right">
                                <span v-if="c.sensor" class="text-[10px] font-mono text-slate-500 block">
                                    Sensor: {{ c.sensor.sensor_code }}
                                </span>
                                <span v-else class="text-[10px] font-bold text-rose-600 block">
                                    Sensor Belum Terpasang
                                </span>
                            </div>
                        </div>
                    </div>
                </div>

                <div v-if="trailers.length === 0" class="col-span-2 py-8 text-center text-xs text-slate-400">
                    Belum ada armada reefer dengan kompartemen terdaftar.
                </div>
            </div>
        </div>

        <!-- 2. Registry Sensor IoT & Kalibrasi CDOB -->
        <div class="bg-white border border-slate-200 rounded-2xl p-5 shadow-sm space-y-4">
            <div>
                <h2 class="text-sm font-black text-slate-900 uppercase tracking-wider">Registry Sensor IoT & Sertifikat Kalibrasi (BPOM CDOB)</h2>
                <p class="text-xs text-slate-500">Validasi otomatis sertifikat kalibrasi sebelum kompartemen reefer diizinkan berangkat</p>
            </div>

            <div class="overflow-x-auto">
                <table class="w-full text-xs text-left">
                    <thead class="bg-slate-50 text-slate-600 font-black uppercase text-[10px] tracking-wider border-b border-slate-200">
                        <tr>
                            <th class="p-3">Kode Sensor</th>
                            <th class="p-3">Tipe Perangkat</th>
                            <th class="p-3">No. Sertifikat Kalibrasi</th>
                            <th class="p-3">Tgl Kalibrasi</th>
                            <th class="p-3">Jatuh Tempo Kalibrasi</th>
                            <th class="p-3">Status Kalibrasi (CDOB)</th>
                            <th class="p-3">Baterai</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100">
                        <tr v-for="s in sensors" :key="s.id" class="hover:bg-slate-50/80 transition">
                            <td class="p-3 font-mono font-bold text-[#163D64]">{{ s.sensor_code }}</td>
                            <td class="p-3 font-semibold text-slate-700">{{ s.device_type }}</td>
                            <td class="p-3 font-mono text-slate-600">{{ s.calibration_cert_no || "-" }}</td>
                            <td class="p-3 font-mono text-slate-600">{{ s.calibrated_at || "-" }}</td>
                            <td class="p-3 font-mono font-bold text-slate-900">{{ s.calibration_due_at || "-" }}</td>
                            <td class="p-3">
                                <span
                                    class="px-2.5 py-0.5 rounded-full text-[10px] font-black uppercase tracking-wider"
                                    :class="{
                                        'bg-emerald-100 text-emerald-800': s.calibration_status === 'VALID',
                                        'bg-amber-100 text-amber-800': s.calibration_status === 'EXPIRING_SOON',
                                        'bg-rose-100 text-rose-800': s.calibration_status === 'EXPIRED',
                                    }"
                                >
                                    {{ s.calibration_status }}
                                    <span v-if="s.days_until_calibration_due !== null" class="font-normal text-[9px]">
                                        ({{ s.days_until_calibration_due }}h)
                                    </span>
                                </span>
                            </td>
                            <td class="p-3">
                                <span class="font-bold text-slate-700">{{ s.battery_pct !== null ? `${s.battery_pct}%` : "-" }}</span>
                            </td>
                        </tr>
                        <tr v-if="sensors.length === 0">
                            <td colspan="7" class="p-8 text-center text-slate-400">Belum ada sensor IoT terdaftar.</td>
                        </tr>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</template>
