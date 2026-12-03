<script setup>
import { Link } from "@inertiajs/vue3";
import { object } from "vue-types";
import {
    CheckBadgeIcon,
    TruckIcon,
    DocumentCheckIcon,
    CurrencyDollarIcon,
    BoltIcon,
    ShieldCheckIcon,
    PlusIcon,
} from "@heroicons/vue/24/outline";

const props = defineProps({
    additional: object(),
});

const exp = props.additional?.experience || {};
const metrics = props.additional?.metrics || {};
const orders = props.additional?.recent_orders || [];
const exceptions = props.additional?.recent_exceptions || [];

const formatRupiah = (val) => {
    const num = Number(val || 0);
    return new Intl.NumberFormat("id-ID").format(num);
};

const resolutionBadgeClass = (status) => {
    if (status === "DISCREPANCY") {
        return "bg-rose-100 text-rose-700";
    }
    if (status === "CLEAR" || status === "MATCHED") {
        return "bg-emerald-100 text-emerald-700";
    }
    return "bg-slate-100 text-slate-700";
};

const lifecycleBadgeClass = (status) => {
    if (status === "COMPLETED" || status === "RECONCILED") {
        return "bg-emerald-100 text-emerald-700";
    }
    if (status === "CANCELLED") {
        return "bg-rose-100 text-rose-700";
    }
    return "bg-[#E7F2FF] text-[#163D64]";
};
</script>

<template>
    <div class="space-y-6">
        <!-- Header Banner -->
        <div class="bg-white border border-slate-200 rounded-2xl p-6 flex flex-wrap items-center justify-between gap-4">
            <div>
                <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-[11px] font-bold bg-[#E7F2FF] text-[#163D64] mb-2">
                    APP_CORPORATE_ASSET · Dedicated &amp; Corporate Asset Logistics
                </span>
                <h1 class="text-2xl font-extrabold text-slate-900">
                    {{ exp.blueprint_name || "Dedicated Fleet & Corporate Asset Logistics" }}
                </h1>
                <p class="text-xs text-slate-500 mt-1">
                    {{ exp.tagline || "Dedicated B2B Fleet, Green EV Logistics & BAST 2-Pihak Control Tower" }}
                </p>
            </div>
            <div class="flex flex-wrap items-center gap-2.5">
                <a
                    href="/admin/movements/reports/export?range=30d&format=csv"
                    class="px-4 py-2 text-xs font-semibold rounded-full border border-slate-200 bg-white text-slate-700 hover:bg-slate-50"
                >
                    Export Laporan SLA &amp; Aset (CSV)
                </a>
                <Link
                    href="/admin/movements/control-tower"
                    class="px-4 py-2 text-xs font-semibold rounded-full border border-slate-200 bg-white text-slate-700 hover:bg-slate-50"
                >
                    Control Tower Dedicated
                </Link>
                <Link
                    href="/admin/movements/create"
                    class="inline-flex items-center gap-1.5 px-4 py-2 text-xs font-bold rounded-full bg-[#163D64] text-white hover:bg-[#0876CD]"
                >
                    <PlusIcon class="w-4 h-4" />
                    + Buat Order Dedicated / BAST
                </Link>
            </div>
        </div>

        <!-- Grid 6 Kartu KPI -->
        <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 gap-4">
            <div class="bg-white border border-slate-200 rounded-2xl p-5">
                <div class="flex items-center justify-between">
                    <span class="text-xs font-semibold text-slate-500">Dedicated SLA / OTIF Rate (%)</span>
                    <CheckBadgeIcon class="w-5 h-5 text-emerald-600" />
                </div>
                <p class="mt-3 text-2xl font-extrabold text-slate-800">
                    {{ metrics.dedicated_sla_otif_pct ?? 100 }}%
                </p>
                <span class="text-[11px] text-slate-400">Ketepatan waktu &amp; kepatuhan SLA B2B</span>
            </div>

            <div class="bg-white border border-slate-200 rounded-2xl p-5">
                <div class="flex items-center justify-between">
                    <span class="text-xs font-semibold text-slate-500">Fleet &amp; Asset Utilization (%)</span>
                    <TruckIcon class="w-5 h-5 text-[#163D64]" />
                </div>
                <p class="mt-3 text-2xl font-extrabold text-slate-800">
                    {{ metrics.fleet_utilization_pct ?? 100 }}%
                </p>
                <span class="text-[11px] text-slate-400">
                    {{ metrics.active_trailers ?? 0 }} / {{ metrics.total_trailers ?? 0 }} unit armada siap operasi
                </span>
            </div>

            <div class="bg-white border border-slate-200 rounded-2xl p-5">
                <div class="flex items-center justify-between">
                    <span class="text-xs font-semibold text-slate-500">BAST 2-Pihak &amp; e-POD Compliance (%)</span>
                    <DocumentCheckIcon class="w-5 h-5 text-[#0876CD]" />
                </div>
                <p class="mt-3 text-2xl font-extrabold text-slate-800">
                    {{ metrics.bast_compliance_pct ?? 100 }}%
                </p>
                <span class="text-[11px] text-slate-400">Order aktif/selesai dengan log BAST tercatat</span>
            </div>

            <div class="bg-white border border-slate-200 rounded-2xl p-5">
                <div class="flex items-center justify-between">
                    <span class="text-xs font-semibold text-slate-500">Operational Cost per KM</span>
                    <CurrencyDollarIcon class="w-5 h-5 text-[#163D64]" />
                </div>
                <p class="mt-3 text-2xl font-extrabold text-slate-800">
                    Rp {{ formatRupiah(metrics.cost_per_km_idr ?? 0) }}
                </p>
                <span class="text-[11px] text-slate-400">
                    Empty Miles {{ metrics.empty_miles_ratio_pct ?? 0 }}% · OCR Pending {{ metrics.ocr_pending_approval ?? 0 }}
                </span>
            </div>

            <div class="bg-white border border-slate-200 rounded-2xl p-5">
                <div class="flex items-center justify-between">
                    <span class="text-xs font-semibold text-slate-500">Green / EV Fleet Ratio (%)</span>
                    <BoltIcon class="w-5 h-5 text-emerald-600" />
                </div>
                <p class="mt-3 text-2xl font-extrabold text-emerald-700">
                    {{ metrics.green_fleet_pct ?? 0 }}%
                </p>
                <span class="text-[11px] text-slate-400">
                    {{ metrics.ev_trailers ?? 0 }} unit EV Truck
                </span>
            </div>

            <div class="bg-white border border-slate-200 rounded-2xl p-5">
                <div class="flex items-center justify-between">
                    <span class="text-xs font-semibold text-slate-500">Incident Resolution SLA (%)</span>
                    <ShieldCheckIcon class="w-5 h-5 text-[#0876CD]" />
                </div>
                <p class="mt-3 text-2xl font-extrabold text-slate-800">
                    {{ metrics.incident_resolution_sla_pct ?? 100 }}%
                </p>
                <span class="text-[11px] text-slate-400">
                    Insiden terbuka {{ metrics.open_exceptions ?? 0 }} · Discrepancy {{ metrics.discrepancy_count ?? 0 }}
                </span>
            </div>
        </div>

        <!-- Split Panel Bawah -->
        <div class="grid grid-cols-1 lg:grid-cols-12 gap-6">
            <!-- Kiri (7 kolom): Pengiriman Dedicated & Transfer Aset Terbaru -->
            <div class="lg:col-span-7 bg-white border border-slate-200 rounded-2xl p-5 space-y-4">
                <div class="flex items-center justify-between">
                    <h2 class="text-sm font-bold text-slate-900">Pengiriman Dedicated &amp; Transfer Aset Terbaru</h2>
                    <Link href="/admin/movements" class="text-xs font-semibold text-[#0876CD] hover:underline">
                        Lihat Semua →
                    </Link>
                </div>
                <div class="divide-y divide-slate-100">
                    <div
                        v-for="order in orders"
                        :key="order.id"
                        class="py-3 flex flex-wrap items-center justify-between gap-2"
                    >
                        <div class="min-w-0">
                            <Link
                                :href="`/admin/movements/${order.id}`"
                                class="text-xs font-bold text-[#163D64] hover:text-[#0876CD] hover:underline"
                            >
                                {{ order.movement_number }}
                            </Link>
                            <p class="text-[11px] text-slate-500 truncate">
                                {{ order.origin_label || order.origin_name || "-" }} → {{ order.destination_label || order.destination_name || "-" }}
                            </p>
                        </div>
                        <div class="flex items-center gap-1.5">
                            <span
                                class="px-2 py-0.5 rounded-full text-[10px] font-bold"
                                :class="resolutionBadgeClass(order.resolution_status)"
                            >
                                {{ order.resolution_status || "PENDING" }}
                            </span>
                            <span
                                class="px-2 py-0.5 rounded-full text-[10px] font-bold"
                                :class="lifecycleBadgeClass(order.lifecycle_status)"
                            >
                                {{ order.lifecycle_status }}
                            </span>
                        </div>
                    </div>
                    <div v-if="orders.length === 0" class="py-8 text-center text-xs text-slate-400">
                        Belum ada pengiriman dedicated atau transfer aset tercatat.
                    </div>
                </div>
            </div>

            <!-- Kanan (5 kolom): Insiden & Deviasi SLA Terbuka -->
            <div class="lg:col-span-5 bg-white border border-slate-200 rounded-2xl p-5 space-y-4">
                <div class="flex items-center justify-between">
                    <h2 class="text-sm font-bold text-slate-900">Insiden &amp; Deviasi SLA Terbuka</h2>
                    <Link href="/admin/movements/control-tower" class="text-xs font-semibold text-[#0876CD] hover:underline">
                        Buka Control Tower →
                    </Link>
                </div>
                <div class="divide-y divide-slate-100">
                    <div
                        v-for="exc in exceptions"
                        :key="exc.id"
                        class="py-3 space-y-1"
                    >
                        <div class="flex items-center justify-between gap-2">
                            <Link
                                href="/admin/movements/control-tower"
                                class="text-xs font-bold text-slate-800 hover:text-[#0876CD] hover:underline"
                            >
                                {{ exc.exception_type || exc.code || "Insiden SLA" }}
                            </Link>
                            <span class="px-2 py-0.5 rounded-full text-[10px] font-bold bg-amber-100 text-amber-800">
                                {{ exc.severity || exc.status || "OPEN" }}
                            </span>
                        </div>
                        <p class="text-[11px] text-slate-500">
                            {{ exc.order?.movement_number || "-" }} · {{ exc.description || "Perlu tindak lanjut tim operasional." }}
                        </p>
                    </div>
                    <div v-if="exceptions.length === 0" class="py-8 text-center text-xs text-slate-400">
                        Tidak ada insiden atau deviasi SLA yang terbuka.
                    </div>
                </div>
            </div>
        </div>
    </div>
</template>
