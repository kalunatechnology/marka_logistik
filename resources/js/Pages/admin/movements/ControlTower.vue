<script>
export default {
    layout: AppLayout,
};
</script>
<script setup>
import { computed, ref } from "vue";
import axios from "axios";
import { Head, Link, router } from "@inertiajs/vue3";
import { notify } from "notiwind";
import { array, object, string } from "vue-types";
import AppLayout from "@/layouts/apps.vue";

const props = defineProps({
    title: string(),
    trafficLightSummary: object().def({ green: 0, yellow: 0, red: 0, total_monitored: 0, sla_breached_exceptions: 0 }),
    monitoredOrders: array().def([]),
    abnormalCatalog: array().def([]),
    exceptions: array().def([]),
    outboxEvents: array().def([]),
    experience: object().def({}),
});

const activeColorFilter = ref("ALL");

const filteredOrders = computed(() => {
    if (activeColorFilter.value === "ALL") {
        return props.monitoredOrders;
    }
    return props.monitoredOrders.filter((ord) => ord.signal_color === activeColorFilter.value);
});

// Modal Resolve Exception
const resolvingExceptionId = ref(null);
const resolveForm = ref({
    root_cause: "",
    isSubmitting: false,
    errorMessage: "",
});

const openResolveModal = (ex) => {
    resolvingExceptionId.value = ex.id;
    resolveForm.value.root_cause = ex.root_cause || "";
    resolveForm.value.errorMessage = "";
};

const closeResolveModal = () => {
    resolvingExceptionId.value = null;
    resolveForm.value.root_cause = "";
    resolveForm.value.errorMessage = "";
};

const submitResolve = async () => {
    if (!resolveForm.value.root_cause || resolveForm.value.root_cause.trim().length < 5) {
        resolveForm.value.errorMessage = "Kode atau uraian akar masalah (root_cause) wajib diisi minimal 5 karakter.";
        return;
    }

    resolveForm.value.isSubmitting = true;
    resolveForm.value.errorMessage = "";

    try {
        await axios.post(`/admin/movements/exceptions/${resolvingExceptionId.value}/resolve`, {
            root_cause: resolveForm.value.root_cause.trim(),
        });
        notify({ type: "success", group: "top", text: "Tiket insiden berhasil diselesaikan dengan root cause." }, 2500);
        closeResolveModal();
        router.reload();
    } catch (err) {
        resolveForm.value.errorMessage = err.response?.data?.meta?.message || "Gagal menyelesaikan insiden.";
    } finally {
        resolveForm.value.isSubmitting = false;
    }
};

// Modal Laporkan Insiden Baru
const showReportModal = ref(false);
const reportForm = ref({
    order_id: "",
    exception_type: "",
    severity: "MEDIUM",
    title: "",
    description: "",
    isSubmitting: false,
    errorMessage: "",
});

const onCatalogSelected = () => {
    const selected = props.abnormalCatalog.find((c) => c.code === reportForm.value.exception_type);
    if (selected) {
        reportForm.value.title = selected.title;
        reportForm.value.severity = selected.severity;
        reportForm.value.description = selected.description;
    }
};

const submitNewIncident = async () => {
    if (!reportForm.value.order_id) {
        reportForm.value.errorMessage = "Pilih Movement Order yang mengalami insiden.";
        return;
    }
    if (!reportForm.value.exception_type) {
        reportForm.value.errorMessage = "Pilih jenis abnormalitas dari katalog.";
        return;
    }

    reportForm.value.isSubmitting = true;
    reportForm.value.errorMessage = "";

    try {
        await axios.post(`/admin/movements/${reportForm.value.order_id}/exceptions/report`, {
            exception_type: reportForm.value.exception_type,
            severity: reportForm.value.severity,
            title: reportForm.value.title,
            description: reportForm.value.description,
        });
        notify({ type: "success", group: "top", text: "Insiden abnormalitas berhasil dilaporkan ke Control Tower." }, 2500);
        showReportModal.value = false;
        reportForm.value = { order_id: "", exception_type: "", severity: "MEDIUM", title: "", description: "", isSubmitting: false, errorMessage: "" };
        router.reload();
    } catch (err) {
        reportForm.value.errorMessage = err.response?.data?.meta?.message || "Gagal melaporkan insiden.";
    } finally {
        reportForm.value.isSubmitting = false;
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
                    <span class="w-3 h-3 rounded-full bg-emerald-500 animate-pulse"></span>
                    <h1 class="text-2xl font-black text-slate-900 tracking-tight">Movement Control Tower</h1>
                </div>
                <p class="text-xs text-slate-500 mt-1">
                    {{ experience.blueprint_name }} · Pemantauan Anomali Real-Time, SLA Eskalasi & Sinkronisasi ERP
                </p>
            </div>
            <div class="flex items-center gap-2">
                <button
                    type="button"
                    @click="showReportModal = true"
                    class="px-4 py-2.5 text-xs font-bold rounded-xl bg-rose-600 text-white hover:bg-rose-700 shadow-sm transition"
                >
                    + Laporkan Insiden Baru
                </button>
                <Link
                    href="/admin/movements"
                    class="px-4 py-2.5 text-xs font-bold rounded-xl bg-[#163D64] text-white hover:bg-[#0876CD] shadow-sm transition"
                >
                    Daftar Order
                </Link>
            </div>
        </div>

        <!-- 3 Traffic Light Summary Cards -->
        <div class="grid grid-cols-1 md:grid-cols-4 gap-4">
            <!-- Hijau (Normal) -->
            <button
                type="button"
                @click="activeColorFilter = activeColorFilter === 'GREEN' ? 'ALL' : 'GREEN'"
                class="p-5 rounded-2xl border text-left transition relative overflow-hidden"
                :class="activeColorFilter === 'GREEN' ? 'border-emerald-500 bg-emerald-50/60 ring-2 ring-emerald-500' : 'border-slate-200 bg-white hover:border-emerald-300'"
            >
                <div class="flex items-center justify-between">
                    <span class="text-xs font-extrabold text-emerald-800 uppercase tracking-wider">Hijau — Normal</span>
                    <span class="w-3.5 h-3.5 rounded-full bg-emerald-500"></span>
                </div>
                <div class="text-3xl font-black text-emerald-700 mt-2">{{ trafficLightSummary.green }}</div>
                <p class="text-[11px] text-emerald-600/90 mt-1">Sesuai jadwal ETA & bebas deviasi</p>
            </button>

            <!-- Kuning (Peringatan) -->
            <button
                type="button"
                @click="activeColorFilter = activeColorFilter === 'YELLOW' ? 'ALL' : 'YELLOW'"
                class="p-5 rounded-2xl border text-left transition relative overflow-hidden"
                :class="activeColorFilter === 'YELLOW' ? 'border-amber-500 bg-amber-50/60 ring-2 ring-amber-500' : 'border-slate-200 bg-white hover:border-amber-300'"
            >
                <div class="flex items-center justify-between">
                    <span class="text-xs font-extrabold text-amber-800 uppercase tracking-wider">Kuning — Peringatan</span>
                    <span class="w-3.5 h-3.5 rounded-full bg-amber-500"></span>
                </div>
                <div class="text-3xl font-black text-amber-700 mt-2">{{ trafficLightSummary.yellow }}</div>
                <p class="text-[11px] text-amber-600/90 mt-1">Antre dock / free-time / anomali minor</p>
            </button>

            <!-- Merah (Kritis) -->
            <button
                type="button"
                @click="activeColorFilter = activeColorFilter === 'RED' ? 'ALL' : 'RED'"
                class="p-5 rounded-2xl border text-left transition relative overflow-hidden"
                :class="activeColorFilter === 'RED' ? 'border-rose-500 bg-rose-50/60 ring-2 ring-rose-500' : 'border-slate-200 bg-white hover:border-rose-300'"
            >
                <div class="flex items-center justify-between">
                    <span class="text-xs font-extrabold text-rose-800 uppercase tracking-wider">Merah — Kritis</span>
                    <span class="w-3.5 h-3.5 rounded-full bg-rose-500 animate-ping"></span>
                </div>
                <div class="text-3xl font-black text-rose-700 mt-2">{{ trafficLightSummary.red }}</div>
                <p class="text-[11px] text-rose-600/90 mt-1">Insiden aktif / demurrage / breakdown</p>
            </button>

            <!-- SLA Breached -->
            <div class="p-5 rounded-2xl border border-slate-200 bg-white">
                <div class="flex items-center justify-between">
                    <span class="text-xs font-extrabold text-slate-700 uppercase tracking-wider">Pelanggaran SLA</span>
                    <span class="text-[10px] font-bold px-2 py-0.5 rounded-full bg-rose-100 text-rose-700">Ack 15m / Int 60m</span>
                </div>
                <div class="text-3xl font-black text-slate-800 mt-2">{{ trafficLightSummary.sla_breached_exceptions }}</div>
                <p class="text-[11px] text-slate-500 mt-1">Tiket terlewat batas SLA respons</p>
            </div>
        </div>

        <!-- Filter State Indicator -->
        <div v-if="activeColorFilter !== 'ALL'" class="flex items-center justify-between bg-slate-100 px-4 py-2.5 rounded-xl text-xs">
            <span class="text-slate-700">Menampilkan filter warna: <strong>{{ activeColorFilter }}</strong></span>
            <button @click="activeColorFilter = 'ALL'" class="text-xs font-bold text-[#163D64] hover:underline">Reset Filter (Tampilkan Semua)</button>
        </div>

        <!-- Monitored Movement Orders Grid -->
        <div class="bg-white border border-slate-200 rounded-2xl p-5 shadow-sm space-y-4">
            <div class="flex items-center justify-between">
                <div>
                    <h2 class="text-base font-extrabold text-slate-900">Armada & Movement Terpantau ({{ filteredOrders.length }})</h2>
                    <p class="text-xs text-slate-500">Klasifikasi otomatis status fisik, keterlambatan, toleransi dock, dan suhu</p>
                </div>
            </div>

            <div v-if="filteredOrders.length > 0" class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-4">
                <div
                    v-for="ord in filteredOrders"
                    :key="ord.id"
                    class="p-4 rounded-xl border flex flex-col justify-between space-y-3 transition"
                    :class="{
                        'border-emerald-300 bg-emerald-50/20': ord.signal_color === 'GREEN',
                        'border-amber-300 bg-amber-50/20': ord.signal_color === 'YELLOW',
                        'border-rose-300 bg-rose-50/20': ord.signal_color === 'RED',
                    }"
                >
                    <div class="space-y-2">
                        <div class="flex items-center justify-between">
                            <span
                                class="px-2.5 py-0.5 rounded-full text-[10px] font-black uppercase tracking-wider"
                                :class="{
                                    'bg-emerald-100 text-emerald-800': ord.signal_color === 'GREEN',
                                    'bg-amber-100 text-amber-800': ord.signal_color === 'YELLOW',
                                    'bg-rose-100 text-rose-800': ord.signal_color === 'RED',
                                }"
                            >
                                {{ ord.signal_color }}
                            </span>
                            <span class="text-[11px] font-mono text-slate-400">{{ ord.lifecycle_status }}</span>
                        </div>

                        <div>
                            <Link :href="`/admin/movements/${ord.id}`" class="text-sm font-black text-[#163D64] hover:underline">
                                {{ ord.movement_number }}
                            </Link>
                            <div class="text-xs text-slate-600 mt-0.5 font-medium">
                                {{ ord.origin_label }} → {{ ord.destination_label }}
                            </div>
                        </div>

                        <!-- Signal Reasons -->
                        <div class="space-y-1">
                            <div
                                v-for="(reason, idx) in ord.signal_reasons"
                                :key="idx"
                                class="text-[11px] flex items-start gap-1.5"
                                :class="{
                                    'text-emerald-700': ord.signal_color === 'GREEN',
                                    'text-amber-800 font-semibold': ord.signal_color === 'YELLOW',
                                    'text-rose-700 font-bold': ord.signal_color === 'RED',
                                }"
                            >
                                <span class="shrink-0 mt-0.5">•</span>
                                <span>{{ reason }}</span>
                            </div>
                        </div>
                    </div>

                    <div class="pt-2 border-t border-slate-200/60 flex items-center justify-between text-[11px]">
                        <span class="text-slate-500">Profil: <strong>{{ ord.profile?.code || "UNIVERSAL" }}</strong></span>
                        <Link :href="`/admin/movements/${ord.id}`" class="text-[#0876CD] font-bold hover:underline">Detail →</Link>
                    </div>
                </div>
            </div>

            <div v-else class="py-10 text-center text-xs text-slate-400">
                Tidak ada order aktif yang sesuai dengan kriteria filter.
            </div>
        </div>

        <!-- Exception Tower & ERP Outbox -->
        <div class="grid grid-cols-1 lg:grid-cols-2 gap-6">
            <!-- Exception Escalation Tower -->
            <div class="bg-white border border-slate-200 rounded-2xl p-5 shadow-sm space-y-4">
                <div class="flex items-center justify-between">
                    <div>
                        <h2 class="text-sm font-black text-slate-900 uppercase tracking-wider">Exception & SLA Tower ({{ exceptions.length }})</h2>
                        <p class="text-[11px] text-slate-500">Monitoring respons dan tindakan pemulihan insiden</p>
                    </div>
                </div>

                <div class="space-y-3">
                    <div
                        v-for="ex in exceptions"
                        :key="ex.id"
                        class="p-4 rounded-xl border border-slate-200 bg-slate-50/50 space-y-2.5"
                    >
                        <div class="flex items-start justify-between gap-3">
                            <div>
                                <div class="flex items-center gap-2">
                                    <span
                                        class="px-2 py-0.5 rounded-full text-[10px] font-black"
                                        :class="ex.severity === 'CRITICAL' ? 'bg-rose-100 text-rose-700' : 'bg-amber-100 text-amber-800'"
                                    >
                                        {{ ex.severity }}
                                    </span>
                                    <span class="text-[11px] font-bold text-slate-600 font-mono">{{ ex.exception_type }}</span>
                                    <Link v-if="ex.order" :href="`/admin/movements/${ex.order.id}`" class="text-xs font-bold text-[#163D64] hover:underline">
                                        {{ ex.order.movement_number }}
                                    </Link>
                                </div>
                                <div class="text-xs font-bold text-slate-900 mt-1">{{ ex.title }}</div>
                                <div class="text-[11px] text-slate-500 mt-0.5">{{ ex.description || "-" }}</div>
                            </div>

                            <button
                                v-if="ex.status !== 'RESOLVED'"
                                type="button"
                                @click="openResolveModal(ex)"
                                class="px-3 py-1.5 rounded-xl text-xs font-bold bg-[#163D64] text-white hover:bg-[#0876CD] shrink-0 transition"
                            >
                                Resolve
                            </button>
                            <span v-else class="px-2.5 py-0.5 rounded-full text-[10px] font-bold bg-emerald-100 text-emerald-800 shrink-0">
                                RESOLVED
                            </span>
                        </div>

                        <!-- SLA Monitoring Indicator -->
                        <div v-if="ex.sla_status" class="flex flex-wrap items-center gap-2 pt-2 border-t border-slate-200 text-[10px]">
                            <span
                                class="px-2 py-0.5 rounded font-semibold"
                                :class="ex.sla_status.ack_breached ? 'bg-rose-100 text-rose-700 font-bold' : 'bg-slate-200/80 text-slate-700'"
                            >
                                Ack: {{ ex.sla_status.ack_minutes }}m (SLA ≤ 15m)
                            </span>
                            <span
                                class="px-2 py-0.5 rounded font-semibold"
                                :class="ex.sla_status.intervention_breached ? 'bg-rose-100 text-rose-700 font-bold' : 'bg-slate-200/80 text-slate-700'"
                            >
                                Intervensi: {{ ex.sla_status.intervention_minutes }}m (SLA ≤ 60m)
                            </span>
                            <span v-if="ex.sla_status.any_breached" class="text-rose-600 font-black">
                                ⚠ SLA BREACHED
                            </span>
                        </div>

                        <div v-if="ex.root_cause" class="text-[11px] bg-emerald-50 text-emerald-800 px-3 py-1.5 rounded-lg border border-emerald-200">
                            <strong>Root Cause:</strong> {{ ex.root_cause }}
                        </div>
                    </div>

                    <div v-if="exceptions.length === 0" class="py-8 text-center text-xs text-slate-400">
                        Tidak ada exception aktif.
                    </div>
                </div>
            </div>

            <!-- Marka ERP Outbox Events -->
            <div class="bg-white border border-slate-200 rounded-2xl p-5 shadow-sm space-y-4">
                <div class="flex items-center justify-between">
                    <div>
                        <h2 class="text-sm font-black text-slate-900 uppercase tracking-wider">Marka ERP Outbox Events ({{ outboxEvents.length }})</h2>
                        <p class="text-[11px] text-slate-500">Status antrean sinkronisasi modul ERP logistik</p>
                    </div>
                </div>

                <div class="space-y-3">
                    <div
                        v-for="ob in outboxEvents"
                        :key="ob.id"
                        class="p-3.5 rounded-xl border border-slate-200 bg-slate-50/50 text-xs flex items-center justify-between gap-3"
                    >
                        <div>
                            <div class="font-bold text-[#163D64]">{{ ob.event_type }}</div>
                            <div class="text-[11px] text-slate-500 mt-0.5">
                                Target: {{ ob.target_erp_module || "MARKA_CORE" }} · {{ ob.order?.movement_number || "-" }}
                            </div>
                        </div>
                        <span
                            class="px-2.5 py-0.5 rounded-full text-[10px] font-black uppercase"
                            :class="{
                                'bg-emerald-100 text-emerald-800': ob.status === 'DISPATCHED',
                                'bg-amber-100 text-amber-800': ob.status === 'PENDING',
                                'bg-rose-100 text-rose-800': ob.status === 'FAILED',
                            }"
                        >
                            {{ ob.status }}
                        </span>
                    </div>

                    <div v-if="outboxEvents.length === 0" class="py-8 text-center text-xs text-slate-400">
                        Belum ada event outbox ERP tercatat.
                    </div>
                </div>
            </div>
        </div>

        <!-- Modal Resolve Exception (Wajib Root Cause) -->
        <div v-if="resolvingExceptionId" class="fixed inset-0 z-50 flex items-center justify-center bg-slate-900/50 p-4 backdrop-blur-sm">
            <div class="bg-white rounded-2xl p-6 max-w-md w-full shadow-2xl border border-slate-200 space-y-4">
                <h3 class="text-base font-black text-slate-900">Selesaikan Tiket Insiden (Resolve)</h3>
                <p class="text-xs text-slate-500">
                    Sesuai SOP Governance, Anda <strong>wajib mengisi kode atau uraian akar masalah (root_cause)</strong> sebelum tiket ditutup.
                </p>

                <div v-if="resolveForm.errorMessage" class="p-3 rounded-xl bg-rose-50 text-rose-700 text-xs font-semibold">
                    {{ resolveForm.errorMessage }}
                </div>

                <div>
                    <label class="block text-xs font-bold text-slate-700 mb-1">Akar Masalah (Root Cause) *</label>
                    <textarea
                        v-model="resolveForm.root_cause"
                        rows="3"
                        placeholder="Contoh: Kerusakan kompresor reefer akibat kabel sekring putus, unit cadangan dimobilisasi."
                        class="w-full text-xs rounded-xl border-slate-300 focus:ring-[#163D64] focus:border-[#163D64]"
                    ></textarea>
                </div>

                <div class="flex items-center justify-end gap-2 pt-2">
                    <button
                        type="button"
                        @click="closeResolveModal"
                        class="px-4 py-2 text-xs font-bold rounded-xl border border-slate-300 text-slate-700 hover:bg-slate-50"
                    >
                        Batal
                    </button>
                    <button
                        type="button"
                        @click="submitResolve"
                        :disabled="resolveForm.isSubmitting"
                        class="px-4 py-2 text-xs font-bold rounded-xl bg-[#163D64] text-white hover:bg-[#0876CD] disabled:opacity-50"
                    >
                        {{ resolveForm.isSubmitting ? "Menyimpan..." : "Simpan & Resolve" }}
                    </button>
                </div>
            </div>
        </div>

        <!-- Modal Laporkan Insiden Baru -->
        <div v-if="showReportModal" class="fixed inset-0 z-50 flex items-center justify-center bg-slate-900/50 p-4 backdrop-blur-sm">
            <div class="bg-white rounded-2xl p-6 max-w-lg w-full shadow-2xl border border-slate-200 space-y-4">
                <h3 class="text-base font-black text-slate-900">Laporkan Insiden Abnormalitas Baru</h3>
                <p class="text-xs text-slate-500">Pilih dari 10 skenario abnormalitas baku operasional atau skenario rantai dingin.</p>

                <div v-if="reportForm.errorMessage" class="p-3 rounded-xl bg-rose-50 text-rose-700 text-xs font-semibold">
                    {{ reportForm.errorMessage }}
                </div>

                <div class="space-y-3">
                    <div>
                        <label class="block text-xs font-bold text-slate-700 mb-1">Pilih Movement Order *</label>
                        <select
                            v-model="reportForm.order_id"
                            class="w-full text-xs rounded-xl border-slate-300 focus:ring-[#163D64] focus:border-[#163D64]"
                        >
                            <option value="">-- Pilih Order Terkait --</option>
                            <option v-for="ord in monitoredOrders" :key="ord.id" :value="ord.id">
                                {{ ord.movement_number }} ({{ ord.origin_label }} → {{ ord.destination_label }})
                            </option>
                        </select>
                    </div>

                    <div>
                        <label class="block text-xs font-bold text-slate-700 mb-1">Jenis Abnormalitas *</label>
                        <select
                            v-model="reportForm.exception_type"
                            @change="onCatalogSelected"
                            class="w-full text-xs rounded-xl border-slate-300 focus:ring-[#163D64] focus:border-[#163D64]"
                        >
                            <option value="">-- Pilih Skenario Baku --</option>
                            <option v-for="cat in abnormalCatalog" :key="cat.code" :value="cat.code">
                                [{{ cat.severity }}] {{ cat.title }} ({{ cat.code }})
                            </option>
                        </select>
                    </div>

                    <div>
                        <label class="block text-xs font-bold text-slate-700 mb-1">Judul Insiden *</label>
                        <input
                            type="text"
                            v-model="reportForm.title"
                            class="w-full text-xs rounded-xl border-slate-300 focus:ring-[#163D64] focus:border-[#163D64]"
                        />
                    </div>

                    <div>
                        <label class="block text-xs font-bold text-slate-700 mb-1">Deskripsi Tambahan</label>
                        <textarea
                            v-model="reportForm.description"
                            rows="2"
                            class="w-full text-xs rounded-xl border-slate-300 focus:ring-[#163D64] focus:border-[#163D64]"
                        ></textarea>
                    </div>
                </div>

                <div class="flex items-center justify-end gap-2 pt-2">
                    <button
                        type="button"
                        @click="showReportModal = false"
                        class="px-4 py-2 text-xs font-bold rounded-xl border border-slate-300 text-slate-700 hover:bg-slate-50"
                    >
                        Batal
                    </button>
                    <button
                        type="button"
                        @click="submitNewIncident"
                        :disabled="reportForm.isSubmitting"
                        class="px-4 py-2 text-xs font-bold rounded-xl bg-rose-600 text-white hover:bg-rose-700 disabled:opacity-50"
                    >
                        {{ reportForm.isSubmitting ? "Mengirim..." : "Laporkan ke Control Tower" }}
                    </button>
                </div>
            </div>
        </div>
    </div>
</template>
