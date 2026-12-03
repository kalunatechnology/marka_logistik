<script setup>
import { Link } from "@inertiajs/vue3";
import { object } from "vue-types";
import {
    CubeIcon,
    ExclamationCircleIcon,
    CheckBadgeIcon,
    ArrowPathRoundedSquareIcon,
    PlusIcon,
} from "@heroicons/vue/24/outline";

const props = defineProps({
    additional: object(),
});

const exp = props.additional?.experience || {};
const metrics = props.additional?.metrics || {};
const orders = props.additional?.recent_orders || [];
const exceptions = props.additional?.recent_exceptions || [];
</script>

<template>
    <div class="space-y-6">
        <div class="bg-white border border-slate-200 rounded-2xl p-6 flex flex-wrap items-center justify-between gap-4">
            <div>
                <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-[11px] font-bold bg-[#E7F2FF] text-[#163D64] mb-2">
                    {{ exp.blueprint_code }} · Distribusi & Gudang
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
                <Link href="/admin/movements/control-tower" class="px-4 py-2 text-xs font-semibold rounded-full border border-slate-200 bg-white text-slate-700 hover:bg-slate-50">
                    Control Tower Selisih
                </Link>
                <Link href="/admin/movements/create" class="inline-flex items-center gap-1.5 px-4 py-2 text-xs font-bold rounded-full bg-[#163D64] text-white hover:bg-[#0876CD]">
                    <PlusIcon class="w-4 h-4" />
                    {{ exp.domain_vocabulary?.create_cta || "+ Buat Mutasi Stok" }}
                </Link>
            </div>
        </div>

        <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 gap-4">
            <div class="bg-white border border-slate-200 rounded-2xl p-5">
                <div class="flex items-center justify-between">
                    <span class="text-xs font-semibold text-slate-500">Perfect Order Rate (%)</span>
                    <CheckBadgeIcon class="w-5 h-5 text-emerald-600" />
                </div>
                <p class="mt-3 text-2xl font-extrabold text-slate-800">{{ metrics.perfect_order_rate ?? 100 }}%</p>
                <span class="text-[11px] text-slate-400">Pengiriman tepat waktu & tanpa selisih</span>
            </div>

            <div class="bg-white border border-slate-200 rounded-2xl p-5">
                <div class="flex items-center justify-between">
                    <span class="text-xs font-semibold text-slate-500">Order Picking Accuracy (%)</span>
                    <CubeIcon class="w-5 h-5 text-[#163D64]" />
                </div>
                <p class="mt-3 text-2xl font-extrabold text-slate-800">{{ metrics.picking_accuracy ?? 100 }}%</p>
                <span class="text-[11px] text-slate-400">Akurasi pemenuhan SKU & karton</span>
            </div>

            <div class="bg-white border border-slate-200 rounded-2xl p-5">
                <div class="flex items-center justify-between">
                    <span class="text-xs font-semibold text-slate-500">Dock-to-Stock Time (Jam)</span>
                    <ArrowPathRoundedSquareIcon class="w-5 h-5 text-[#0876CD]" />
                </div>
                <p class="mt-3 text-2xl font-extrabold text-slate-800">{{ metrics.dock_to_stock_hours ?? 0 }} jam</p>
                <span class="text-[11px] text-slate-400">Kecepatan put-away dari dock ke rak</span>
            </div>

            <div class="bg-white border border-slate-200 rounded-2xl p-5">
                <div class="flex items-center justify-between">
                    <span class="text-xs font-semibold text-slate-500">Order Fill Rate (%)</span>
                    <CheckBadgeIcon class="w-5 h-5 text-[#163D64]" />
                </div>
                <p class="mt-3 text-2xl font-extrabold text-slate-800">{{ metrics.order_fill_rate ?? 100 }}%</p>
                <span class="text-[11px] text-slate-400">Pemenuhan stok distribusi ritel 24/7</span>
            </div>

            <div class="bg-white border border-slate-200 rounded-2xl p-5">
                <div class="flex items-center justify-between">
                    <span class="text-xs font-semibold text-slate-500">Selisih / Kerusakan Stok</span>
                    <ExclamationCircleIcon class="w-5 h-5 text-amber-600" />
                </div>
                <p class="mt-3 text-2xl font-extrabold text-amber-700">{{ metrics.reconciliation_discrepancy ?? metrics.discrepancy_count ?? 0 }}</p>
                <span class="text-[11px] text-slate-400">Rekonsiliasi 3-event (Shortage / Damaged)</span>
            </div>

            <div class="bg-white border border-slate-200 rounded-2xl p-5">
                <div class="flex items-center justify-between">
                    <span class="text-xs font-semibold text-slate-500">Waiting Time Dock (Menit)</span>
                    <CubeIcon class="w-5 h-5 text-[#0876CD]" />
                </div>
                <p class="mt-3 text-2xl font-extrabold text-slate-800">{{ metrics.waiting_time_min ?? 0 }} mnt</p>
                <span class="text-[11px] text-slate-400">Antrean bongkar muat di loading dock</span>
            </div>
        </div>

        <div class="bg-white border border-slate-200 rounded-2xl p-5 space-y-4">
            <div class="flex items-center justify-between">
                <h2 class="text-sm font-bold text-slate-900">Daftar Mutasi Gudang & Distribusi Terbaru</h2>
                <Link href="/admin/movements" class="text-xs font-semibold text-[#0876CD] hover:underline">Buka Daftar Lengkap →</Link>
            </div>
            <div class="overflow-x-auto">
                <table class="w-full text-left text-xs">
                    <thead class="bg-slate-50 text-[11px] font-bold uppercase text-slate-500 border-b border-slate-200">
                        <tr>
                            <th class="px-4 py-3">Nomor Order</th>
                            <th class="px-4 py-3">Profil Aktivitas</th>
                            <th class="px-4 py-3">{{ exp.domain_vocabulary?.origin_label || "Asal" }} → {{ exp.domain_vocabulary?.destination_label || "Tujuan" }}</th>
                            <th class="px-4 py-3">Lifecycle</th>
                            <th class="px-4 py-3">Resolusi Stok</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100">
                        <tr v-for="ord in orders" :key="ord.id" class="hover:bg-slate-50">
                            <td class="px-4 py-3 font-bold text-[#163D64]">
                                <Link :href="`/admin/movements/${ord.id}`" class="hover:underline">{{ ord.movement_number }}</Link>
                            </td>
                            <td class="px-4 py-3 text-slate-600">{{ ord.profile?.name }}</td>
                            <td class="px-4 py-3 text-slate-700">{{ ord.origin_label }} → {{ ord.destination_label }}</td>
                            <td class="px-4 py-3"><span class="px-2 py-0.5 rounded-full bg-slate-100 text-slate-700 font-semibold">{{ ord.lifecycle_status }}</span></td>
                            <td class="px-4 py-3">
                                <span class="px-2 py-0.5 rounded-full font-semibold" :class="ord.resolution_status === 'DISCREPANCY' ? 'bg-amber-100 text-amber-800' : 'bg-emerald-50 text-emerald-700'">
                                    {{ ord.resolution_status }}
                                </span>
                            </td>
                        </tr>
                    </tbody>
                </table>
            </div>
            <div v-if="exceptions.length > 0" class="p-3 rounded-xl bg-amber-50 border border-amber-200 text-xs text-amber-900">
                <strong>{{ exceptions.length }} Exception Terbuka:</strong> {{ exceptions[0]?.title }}
            </div>
        </div>
    </div>
</template>
