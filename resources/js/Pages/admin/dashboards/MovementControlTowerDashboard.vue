<script setup>
import { Link } from "@inertiajs/vue3";
import { object } from "vue-types";
import {
    Squares2X2Icon,
    CheckCircleIcon,
    ExclamationTriangleIcon,
    ServerStackIcon,
    PlusIcon,
} from "@heroicons/vue/24/outline";

const props = defineProps({
    additional: object(),
});

const exp = props.additional?.experience || {};
const metrics = props.additional?.metrics || {};
const orders = props.additional?.recent_orders || [];
</script>

<template>
    <div class="space-y-6">
        <div class="bg-white border border-slate-200 rounded-2xl p-6 flex flex-wrap items-center justify-between gap-4">
            <div>
                <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-[11px] font-bold bg-[#E7F2FF] text-[#163D64] mb-2">
                    {{ exp.blueprint_code }}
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
                <Link href="/admin/movements/create" class="inline-flex items-center gap-1.5 px-4 py-2 text-xs font-bold rounded-full bg-[#163D64] text-white hover:bg-[#0876CD]">
                    <PlusIcon class="w-4 h-4" />
                    {{ exp.domain_vocabulary?.create_cta || "+ Buat Movement Order" }}
                </Link>
            </div>
        </div>

        <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 gap-4">
            <div class="bg-white border border-slate-200 rounded-2xl p-5">
                <div class="flex items-center justify-between">
                    <span class="text-xs font-semibold text-slate-500">Fleet Availability (%)</span>
                    <CheckCircleIcon class="w-5 h-5 text-[#163D64]" />
                </div>
                <p class="mt-3 text-2xl font-extrabold text-slate-800">{{ metrics.fleet_availability ?? 100 }}%</p>
                <span class="text-[11px] text-slate-400">Kesiapan armada operasional 3PL</span>
            </div>
            <div class="bg-white border border-slate-200 rounded-2xl p-5">
                <div class="flex items-center justify-between">
                    <span class="text-xs font-semibold text-slate-500">On-Time In-Full (OTIF)</span>
                    <CheckCircleIcon class="w-5 h-5 text-emerald-600" />
                </div>
                <p class="mt-3 text-2xl font-extrabold text-slate-800">{{ metrics.otif_rate ?? 100 }}%</p>
                <span class="text-[11px] text-slate-400">Ketepatan pengiriman & dokumen penuh</span>
            </div>
            <div class="bg-white border border-slate-200 rounded-2xl p-5">
                <div class="flex items-center justify-between">
                    <span class="text-xs font-semibold text-slate-500">Empty Miles (%)</span>
                    <Squares2X2Icon class="w-5 h-5 text-[#0876CD]" />
                </div>
                <p class="mt-3 text-2xl font-extrabold text-slate-800">{{ metrics.empty_miles_pct ?? 0 }}%</p>
                <span class="text-[11px] text-slate-400">Rasio perjalanan tanpa muatan</span>
            </div>
            <div class="bg-white border border-slate-200 rounded-2xl p-5">
                <div class="flex items-center justify-between">
                    <span class="text-xs font-semibold text-slate-500">Depot / Gate Turnaround (Menit)</span>
                    <Squares2X2Icon class="w-5 h-5 text-[#163D64]" />
                </div>
                <p class="mt-3 text-2xl font-extrabold text-slate-800">{{ metrics.depot_turnaround_min ?? 0 }} mnt</p>
                <span class="text-[11px] text-slate-400">Rata-rata waktu putar di depo/CFS</span>
            </div>
            <div class="bg-white border border-slate-200 rounded-2xl p-5">
                <div class="flex items-center justify-between">
                    <span class="text-xs font-semibold text-slate-500">OCR Menunggu Approval</span>
                    <ExclamationTriangleIcon class="w-5 h-5 text-amber-600" />
                </div>
                <p class="mt-3 text-2xl font-extrabold text-amber-700">{{ metrics.ocr_pending_approval ?? 0 }}</p>
                <span class="text-[11px] text-slate-400">Dokumen SPM–MRC–DO–POD</span>
            </div>
            <div class="bg-white border border-slate-200 rounded-2xl p-5">
                <div class="flex items-center justify-between">
                    <span class="text-xs font-semibold text-slate-500">Cost per Kilometer (Rp/km)</span>
                    <ServerStackIcon class="w-5 h-5 text-[#0876CD]" />
                </div>
                <p class="mt-3 text-2xl font-extrabold text-slate-800">Rp {{ Number(metrics.cost_per_km ?? 0).toLocaleString("id-ID") }}</p>
                <span class="text-[11px] text-slate-400">Efisiensi biaya operasional armada</span>
            </div>
        </div>

        <div class="bg-white border border-slate-200 rounded-2xl p-5 space-y-4">
            <div class="flex items-center justify-between">
                <h2 class="text-sm font-bold text-slate-900">{{ exp.domain_vocabulary?.movement_plural || "Daftar Movement Orders" }}</h2>
                <Link href="/admin/movements" class="text-xs font-semibold text-[#0876CD] hover:underline">Lihat Semua →</Link>
            </div>
            <div class="divide-y divide-slate-100">
                <div v-for="ord in orders" :key="ord.id" class="py-3 flex items-center justify-between">
                    <div>
                        <Link :href="`/admin/movements/${ord.id}`" class="text-xs font-bold text-[#163D64] hover:underline">{{ ord.movement_number }}</Link>
                        <div class="text-[11px] text-slate-500">{{ ord.profile?.name }} · {{ ord.origin_label }} → {{ ord.destination_label }}</div>
                    </div>
                    <span class="px-2.5 py-0.5 rounded-full text-[10px] font-bold bg-slate-100 text-slate-700">{{ ord.lifecycle_status }}</span>
                </div>
            </div>
        </div>
    </div>
</template>
