<script setup>
import { Link } from "@inertiajs/vue3";
import { object } from "vue-types";
import {
    ExclamationTriangleIcon,
    ClockIcon,
    TruckIcon,
    CheckCircleIcon,
    PlusIcon,
} from "@heroicons/vue/24/outline";

const props = defineProps({
    additional: object(),
});

const exp = props.additional?.experience || {};
const metrics = props.additional?.metrics || {};
const orders = props.additional?.recent_orders || [];
const telemetry = props.additional?.recent_telemetry || [];
const exceptions = props.additional?.recent_exceptions || [];
</script>

<template>
    <div class="space-y-6">
        <!-- Header Banner -->
        <div class="bg-white border border-slate-200 rounded-2xl p-6 flex flex-wrap items-center justify-between gap-4">
            <div>
                <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-[11px] font-bold bg-[#E7F2FF] text-[#163D64] mb-2">
                    {{ exp.blueprint_code }} · Rantai Dingin
                </span>
                <h1 class="text-2xl font-extrabold text-slate-900">{{ exp.blueprint_name }}</h1>
                <p class="text-xs text-slate-500 mt-1">{{ exp.tagline }}</p>
            </div>
            <div class="flex flex-wrap items-center gap-2.5">
                <a
                    href="/admin/movements/reports/export?range=30d&format=csv"
                    class="px-4 py-2 text-xs font-semibold rounded-full border border-slate-200 bg-white text-slate-700 hover:bg-slate-50"
                >
                    Export Laporan Audit (CSV)
                </a>
                <Link
                    href="/admin/movements/control-tower"
                    class="px-4 py-2 text-xs font-semibold rounded-full border border-slate-200 bg-white text-slate-700 hover:bg-slate-50"
                >
                    Monitor Telemetry & Excursion
                </Link>
                <Link
                    href="/admin/movements/create"
                    class="inline-flex items-center gap-1.5 px-4 py-2 text-xs font-bold rounded-full bg-[#163D64] text-white hover:bg-[#0876CD]"
                >
                    <PlusIcon class="w-4 h-4" />
                    {{ exp.domain_vocabulary?.create_cta || "+ Buat Transfer Pangan" }}
                </Link>
            </div>
        </div>

        <!-- 6 KPI Cards (Marka 85:10:5) -->
        <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 gap-4">
            <div class="bg-white border border-slate-200 rounded-2xl p-5">
                <div class="flex items-center justify-between">
                    <span class="text-xs font-semibold text-slate-500">Temperature Compliance (%)</span>
                    <CheckCircleIcon class="w-5 h-5 text-emerald-600" />
                </div>
                <p class="mt-3 text-2xl font-extrabold text-slate-800">{{ metrics.temp_compliance_pct ?? 100 }}%</p>
                <span class="text-[11px] text-slate-400">Kepatuhan ambang suhu HACCP / CDOB</span>
            </div>

            <div class="bg-white border border-slate-200 rounded-2xl p-5">
                <div class="flex items-center justify-between">
                    <span class="text-xs font-semibold text-slate-500">Telemetry Record Coverage (%)</span>
                    <TruckIcon class="w-5 h-5 text-[#0876CD]" />
                </div>
                <p class="mt-3 text-2xl font-extrabold text-slate-800">{{ metrics.record_coverage_pct ?? 0 }}%</p>
                <span class="text-[11px] text-slate-400">Cakupan rekaman sensor reefer & pintu</span>
            </div>

            <div class="bg-white border border-slate-200 rounded-2xl p-5">
                <div class="flex items-center justify-between">
                    <span class="text-xs font-semibold text-slate-500">Excursion Response Time (Menit)</span>
                    <ExclamationTriangleIcon class="w-5 h-5 text-rose-600" />
                </div>
                <p class="mt-3 text-2xl font-extrabold text-rose-700">{{ metrics.excursion_response_min ?? 0 }} mnt</p>
                <span class="text-[11px] text-slate-400">Rata-rata respon anomali suhu</span>
            </div>

            <div class="bg-white border border-slate-200 rounded-2xl p-5">
                <div class="flex items-center justify-between">
                    <span class="text-xs font-semibold text-slate-500">FEFO Compliance Rate (%)</span>
                    <CheckCircleIcon class="w-5 h-5 text-[#163D64]" />
                </div>
                <p class="mt-3 text-2xl font-extrabold text-slate-800">{{ metrics.fefo_compliance_pct ?? 100 }}%</p>
                <span class="text-[11px] text-slate-400">Kepatuhan pengeluaran First-Expired First-Out</span>
            </div>

            <div class="bg-white border border-slate-200 rounded-2xl p-5">
                <div class="flex items-center justify-between">
                    <span class="text-xs font-semibold text-slate-500">Cold Spoilage / Product Loss (%)</span>
                    <ExclamationTriangleIcon class="w-5 h-5 text-amber-600" />
                </div>
                <p class="mt-3 text-2xl font-extrabold text-amber-700">{{ metrics.spoilage_loss_pct ?? 0 }}%</p>
                <span class="text-[11px] text-slate-400">Persentase kerusakan produk rantai dingin</span>
            </div>

            <div class="bg-white border border-slate-200 rounded-2xl p-5">
                <div class="flex items-center justify-between">
                    <span class="text-xs font-semibold text-slate-500">Batch Mendekati Kadaluarsa (FEFO)</span>
                    <ClockIcon class="w-5 h-5 text-amber-600" />
                </div>
                <p class="mt-3 text-2xl font-extrabold text-slate-800">{{ metrics.expiring_batches ?? 0 }}</p>
                <span class="text-[11px] text-slate-400">Kedaluwarsa dalam ≤ 30 hari</span>
            </div>
        </div>

        <!-- Split Panel: Recent Cold Chain Transfers & Live Sensor Telemetry -->
        <div class="grid grid-cols-1 lg:grid-cols-12 gap-6">
            <div class="lg:col-span-7 bg-white border border-slate-200 rounded-2xl p-5 space-y-4">
                <div class="flex items-center justify-between">
                    <h2 class="text-sm font-bold text-slate-900">Distribusi Pangan & Batch Terbaru</h2>
                    <Link href="/admin/movements" class="text-xs font-semibold text-[#0876CD] hover:underline">Lihat Semua →</Link>
                </div>
                <div class="divide-y divide-slate-100">
                    <div v-for="ord in orders" :key="ord.id" class="py-3 flex items-center justify-between gap-3">
                        <div class="min-w-0">
                            <Link :href="`/admin/movements/${ord.id}`" class="text-xs font-bold text-[#163D64] hover:underline">
                                {{ ord.movement_number }}
                            </Link>
                            <div class="text-[11px] text-slate-500 truncate">{{ ord.origin_label }} → {{ ord.destination_label }}</div>
                        </div>
                        <div class="flex items-center gap-2 shrink-0">
                            <!-- Thermal Risk Score & Decision Badges -->
                            <span
                                v-if="ord.cold_chain_shipment?.release_decision"
                                class="px-2 py-0.5 rounded-full text-[10px] font-black uppercase"
                                :class="{
                                    'bg-emerald-100 text-emerald-800': ord.cold_chain_shipment.release_decision === 'SAFE_TO_RELEASE',
                                    'bg-amber-100 text-amber-800': ord.cold_chain_shipment.release_decision === 'HOLD_FOR_QC',
                                    'bg-rose-100 text-rose-800': ord.cold_chain_shipment.release_decision === 'AUTO_QUARANTINED',
                                    'bg-slate-100 text-slate-600': ord.cold_chain_shipment.release_decision === 'PENDING',
                                }"
                            >
                                {{ ord.cold_chain_shipment.release_decision }}
                                <span v-if="ord.cold_chain_shipment.thermal_risk_score !== null" class="font-mono ml-0.5">
                                    ({{ ord.cold_chain_shipment.thermal_risk_score }}/100)
                                </span>
                            </span>
                            <span
                                class="px-2 py-0.5 rounded-full text-[10px] font-bold"
                                :class="ord.condition_status === 'TEMP_EXCURSION' ? 'bg-rose-100 text-rose-700' : 'bg-emerald-50 text-emerald-700'"
                            >
                                {{ ord.condition_status }}
                            </span>
                            <span class="px-2 py-0.5 rounded-full text-[10px] font-semibold bg-slate-100 text-slate-700">
                                {{ ord.lifecycle_status }}
                            </span>
                        </div>
                    </div>
                    <div v-if="orders.length === 0" class="py-8 text-center text-xs text-slate-400">
                        Belum ada transfer cold chain.
                    </div>
                </div>
            </div>

            <div class="lg:col-span-5 bg-white border border-slate-200 rounded-2xl p-5 space-y-4">
                <h2 class="text-sm font-bold text-slate-900">Log Telemetry Sensor Terkini</h2>
                <div class="space-y-2.5">
                    <div v-for="log in telemetry" :key="log.id" class="p-3 rounded-xl border border-slate-200 flex items-center justify-between">
                        <div>
                            <div class="text-xs font-bold text-slate-800">{{ log.sensor_id }} · {{ log.order?.movement_number }}</div>
                            <div class="text-[11px] text-slate-500">Kelembapan: {{ log.humidity_pct ?? '-' }}%</div>
                        </div>
                        <span
                            class="px-2.5 py-1 rounded-full text-xs font-extrabold"
                            :class="log.is_excursion ? 'bg-rose-100 text-rose-700' : 'bg-[#E7F2FF] text-[#163D64]'"
                        >
                            {{ log.temperature_c }}°C
                        </span>
                    </div>
                    <div v-if="telemetry.length === 0" class="py-8 text-center text-xs text-slate-400">
                        Belum ada log sensor suhu.
                    </div>
                </div>
                <div v-if="exceptions.length > 0" class="pt-3 border-t border-slate-100">
                    <div class="text-[11px] font-bold text-rose-700 mb-1">Peringatan Terbuka ({{ exceptions.length }})</div>
                    <div v-for="ex in exceptions" :key="ex.id" class="text-[11px] text-slate-600 truncate">• {{ ex.title }}</div>
                </div>
            </div>
        </div>
    </div>
</template>
