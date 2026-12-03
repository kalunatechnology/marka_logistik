<script>
export default {
    layout: AppLayout,
};
</script>
<script setup>
import { ref, computed } from "vue";
import axios from "axios";
import { Head, Link, router, usePage } from "@inertiajs/vue3";
import { notify } from "notiwind";
import { object, array, string } from "vue-types";
import AppLayout from "@/layouts/apps.vue";
import VMapRouteEngine from "@/components/VMapRouteEngine/index.vue";

const props = defineProps({
    title: string(),
    order: object(),
    coldChainSummary: object().def({}),
    users: array().def([]),
});

const experience = computed(() => usePage().props.activeAppExperience || {});
const vocab = computed(() => experience.value?.domain_vocabulary || {});
const activeTab = ref("overview");

const handoffForm = ref({
    handoff_type: props.order?.profile?.requires_epod ? "EPOD" : "BAST",
    to_custodian_name: props.order?.recipient_name || "",
    location_label: props.order?.destination_label || "",
    verification_method: "DIGITAL_SIGNATURE",
    delivery_temp_c: null,
    seal_intact: true,
    notes: "",
});

const telemetryForm = ref({
    sensor_id: "REEFER-IOT-01",
    reading_stage: ["DRAFT", "APPROVED"].includes(props.order?.lifecycle_status) ? "PRE_COOLING" : "IN_TRANSIT",
    temperature_c: -18,
    humidity_pct: 65,
    door_open: false,
});

const interventionForms = ref({});
const getInterventionForm = (exId) => {
    if (!interventionForms.value[exId]) {
        interventionForms.value[exId] = { action: "", root_cause: "" };
    }
    return interventionForms.value[exId];
};

const reconItems = ref(
    (props.order?.items || []).map((i) => ({
        item_id: i.id,
        item_code: i.item_code,
        item_name: i.item_name,
        dispatched_qty: i.dispatched_qty,
        received_good_qty: i.dispatched_qty,
        received_damaged_qty: 0,
        shortage_qty: 0,
        remaining_transit_qty: 0,
        loss_cause_code: i.loss_cause_code || "TEMP_EXCURSION",
    }))
);

const orderStops = computed(() => {
    if (props.order?.route_stops && Array.isArray(props.order.route_stops) && props.order.route_stops.length > 0) {
        return props.order.route_stops.map((s, idx) => ({
            ...s,
            latitude: parseFloat(s.latitude ?? s.lat ?? 0),
            longitude: parseFloat(s.longitude ?? s.lng ?? 0),
            lat: parseFloat(s.lat ?? s.latitude ?? 0),
            lng: parseFloat(s.lng ?? s.longitude ?? 0),
            name: s.name || (idx === 0 ? (props.order.origin_label || "Asal") : (props.order.destination_label || "Tujuan")),
            status_pool: s.status_pool ?? (s.stop_status === "completed"),
            stop_status: s.stop_status ?? (s.status_pool ? "completed" : "pending"),
        }));
    }

    const oLat = props.order?.origin_lat || -6.2088;
    const oLng = props.order?.origin_lng || 106.8456;
    const dLat = props.order?.destination_lat || -7.2575;
    const dLng = props.order?.destination_lng || 112.7521;
    const isDispatched = ["DISPATCHED", "IN_TRANSIT", "ARRIVED", "DELIVERED", "COMPLETED", "CLOSED"].includes(props.order?.lifecycle_status);
    const isArrived = ["ARRIVED", "DELIVERED", "COMPLETED", "CLOSED"].includes(props.order?.lifecycle_status);

    return [
        {
            name: props.order?.origin_label || "Asal",
            latitude: parseFloat(oLat),
            longitude: parseFloat(oLng),
            lat: parseFloat(oLat),
            lng: parseFloat(oLng),
            pool_type: "origin",
            status_pool: isDispatched,
            stop_status: isDispatched ? "completed" : "pending",
        },
        {
            name: props.order?.destination_label || "Tujuan",
            latitude: parseFloat(dLat),
            longitude: parseFloat(dLng),
            lat: parseFloat(dLat),
            lng: parseFloat(dLng),
            pool_type: "destination",
            status_pool: isArrived,
            stop_status: isArrived ? "completed" : (props.order?.lifecycle_status === "IN_TRANSIT" ? "active" : "pending"),
        },
    ];
});

const liveVehiclePos = computed(() => {
    const logs = props.order?.telemetry_logs || [];
    const latestLog = logs[logs.length - 1];
    if (latestLog?.latitude && latestLog?.longitude) {
        return {
            latitude: parseFloat(latestLog.latitude),
            longitude: parseFloat(latestLog.longitude),
            heading: latestLog.heading || 0,
        };
    }
    return null;
});

const rmaGrade = ref("GRADE_B");
const rmaDisposition = ref(props.order?.profile?.allowed_dispositions?.[0] || "RESTOCK");

// Multi-Leg Cold Handoff State
const handoffLegModal = ref(null);
const legHandoffForm = ref({
    handoff_temp_c: "",
    next_compartment_id: "",
    isSubmitting: false,
    errorMessage: "",
});

const openCompleteLegModal = (leg) => {
    handoffLegModal.value = leg;
    legHandoffForm.value.handoff_temp_c = "";
    legHandoffForm.value.next_compartment_id = "";
    legHandoffForm.value.errorMessage = "";
};

const submitCompleteLegHandoff = async () => {
    if (legHandoffForm.value.handoff_temp_c === "") {
        legHandoffForm.value.errorMessage = "Suhu serah terima wajib diisi.";
        return;
    }
    legHandoffForm.value.isSubmitting = true;
    try {
        await axios.post(`/admin/cold-chain/legs/${handoffLegModal.value.id}/complete-handoff`, {
            handoff_temp_c: parseFloat(legHandoffForm.value.handoff_temp_c),
            next_compartment_id: legHandoffForm.value.next_compartment_id ? parseInt(legHandoffForm.value.next_compartment_id) : null,
        });
        notify({ type: "success", group: "top", text: "Serah terima dock selesai tercatat" }, 3000);
        handoffLegModal.value = null;
        router.reload();
    } catch (err) {
        legHandoffForm.value.errorMessage = err.response?.data?.meta?.message || "Gagal menyelesaikan serah terima dock.";
    } finally {
        legHandoffForm.value.isSubmitting = false;
    }
};

const startLegHandoff = async (legId) => {
    await runAction(`/admin/cold-chain/legs/${legId}/start-handoff`, {});
};

// Disposisi CAPA QC
const capaForm = ref({
    decision: "RELEASE_WITH_DEVIATION",
    root_cause_category: "REEFER_MECHANICAL",
    root_cause_detail: "",
    corrective_action: "",
    preventive_action: "",
    disposed_qty: 0,
    movement_exception_id: "",
    isSubmitting: false,
    errorMessage: "",
});

const submitCapaDisposition = async () => {
    if (!capaForm.value.root_cause_detail || !capaForm.value.corrective_action || !capaForm.value.preventive_action) {
        capaForm.value.errorMessage = "Uraian akar masalah, tindakan korektif, dan tindakan preventif wajib diisi.";
        return;
    }
    capaForm.value.isSubmitting = true;
    capaForm.value.errorMessage = "";
    try {
        await axios.post(`/admin/cold-chain/shipments/${props.order.id}/capa-disposition`, {
            decision: capaForm.value.decision,
            root_cause_category: capaForm.value.root_cause_category,
            root_cause_detail: capaForm.value.root_cause_detail,
            corrective_action: capaForm.value.corrective_action,
            preventive_action: capaForm.value.preventive_action,
            disposed_qty: parseFloat(capaForm.value.disposed_qty || 0),
            movement_exception_id: capaForm.value.movement_exception_id ? parseInt(capaForm.value.movement_exception_id) : null,
        });
        notify({ type: "success", group: "top", text: "Keputusan disposisi CAPA berhasil dicatat." }, 3000);
        router.reload();
    } catch (err) {
        capaForm.value.errorMessage = err.response?.data?.message || err.response?.data?.meta?.message || "Gagal mencatat disposisi CAPA.";
    } finally {
        capaForm.value.isSubmitting = false;
    }
};

const isPublishingAudit = ref(false);
const auditLinkUrl = ref(props.coldChainSummary?.public_audit_token ? `/cold-audit/${props.coldChainSummary.public_audit_token}` : "");

const shareAuditPortal = async () => {
    isPublishingAudit.value = true;
    try {
        const res = await axios.post(`/admin/cold-chain/shipments/${props.order.id}/publish-audit-link`);
        auditLinkUrl.value = res.data.data.portal_url;
        if (navigator.clipboard) {
            await navigator.clipboard.writeText(res.data.data.portal_url);
            notify({ type: "success", group: "top", text: "Link portal audit disalin ke clipboard." }, 3500);
        } else {
            notify({ type: "success", group: "top", text: "Link audit berhasil diterbitkan." }, 3000);
        }
    } catch (e) {
        notify({ type: "error", group: "top", text: e?.response?.data?.message || "Gagal menerbitkan portal audit." }, 3000);
    } finally {
        isPublishingAudit.value = false;
    }
};

const runAction = async (url, payload) => {
    try {
        const res = await axios.post(url, payload);
        notify({ type: "success", group: "top", text: res.data.meta.message }, 2500);
        router.reload();
    } catch (e) {
        notify({ type: "error", group: "top", text: e?.response?.data?.meta?.message || "Aksi gagal dijalankan" }, 3000);
    }
};
</script>

<template>
    <Head :title="props.title" />

    <div class="space-y-6">
        <!-- Header & 4 Status Dimensions -->
        <div class="bg-white border border-slate-200 rounded-2xl p-6 space-y-4">
            <div class="flex flex-wrap items-start justify-between gap-4">
                <div>
                    <div class="flex items-center gap-2.5">
                        <h1 class="text-2xl font-extrabold text-slate-900">{{ order.movement_number }}</h1>
                        <span class="px-2.5 py-0.5 rounded-full text-xs font-bold bg-[#E7F2FF] text-[#163D64]">
                            {{ order.profile?.name }}
                        </span>
                    </div>
                    <p class="text-xs text-slate-500 mt-1">
                        {{ vocab.origin_label || "Asal" }}: <strong>{{ order.origin_label }}</strong> →
                        {{ vocab.destination_label || "Tujuan" }}: <strong>{{ order.destination_label }}</strong>
                        · {{ vocab.custodian_label || "Kustodi" }}: <strong>{{ order.current_custodian_name || "-" }}</strong>
                    </p>
                </div>
                <Link href="/admin/movements" class="px-4 py-2 text-xs font-semibold rounded-full border border-slate-200 text-slate-700 hover:bg-slate-50">
                    ← Daftar {{ vocab.movement_label || "Order" }}
                </Link>
            </div>

            <!-- 4 Independent Status Dimensions -->
            <div class="grid grid-cols-2 sm:grid-cols-4 gap-3 pt-2">
                <div class="p-3 rounded-xl bg-slate-50 border border-slate-200">
                    <div class="text-[10px] font-bold uppercase text-slate-400">1. Lifecycle</div>
                    <div class="text-xs font-extrabold text-[#163D64] mt-0.5">{{ order.lifecycle_status }}</div>
                </div>
                <div class="p-3 rounded-xl bg-slate-50 border border-slate-200">
                    <div class="text-[10px] font-bold uppercase text-slate-400">2. Transport</div>
                    <div class="text-xs font-extrabold text-slate-800 mt-0.5">{{ order.transport_status }}</div>
                </div>
                <div class="p-3 rounded-xl bg-slate-50 border border-slate-200">
                    <div class="text-[10px] font-bold uppercase text-slate-400">3. Condition</div>
                    <div class="text-xs font-extrabold mt-0.5" :class="order.condition_status === 'NORMAL' ? 'text-emerald-700' : 'text-rose-700'">
                        {{ order.condition_status }}
                    </div>
                </div>
                <div class="p-3 rounded-xl bg-slate-50 border border-slate-200">
                    <div class="text-[10px] font-bold uppercase text-slate-400">4. Resolution</div>
                    <div class="text-xs font-extrabold text-slate-800 mt-0.5">{{ order.resolution_status }}</div>
                </div>
            </div>

            <!-- Stage-Gate Buttons -->
            <div class="flex flex-wrap items-center gap-2 pt-2 border-t border-slate-100">
                <span class="text-[11px] font-bold text-slate-400 mr-1">Stage Gates:</span>
                <button
                    v-for="gate in order.profile?.stage_gates || []"
                    :key="gate"
                    type="button"
                    @click="runAction(`/admin/movements/${order.id}/transition`, { target_status: gate })"
                    class="px-3 py-1 rounded-full text-[11px] font-bold transition"
                    :class="order.lifecycle_status === gate ? 'bg-[#163D64] text-white' : 'bg-slate-100 text-slate-700 hover:bg-[#E7F2FF] hover:text-[#163D64]'"
                >
                    {{ gate }}
                </button>
            </div>

            <!-- Pre-Cooling Gate Banner for Cold Chain -->
            <div
                v-if="order.profile?.requires_temperature_monitoring && ['DRAFT', 'APPROVED'].includes(order.lifecycle_status) && !coldChainSummary?.pre_cooling_passed"
                class="p-3.5 rounded-xl bg-amber-50 border border-amber-200 flex flex-wrap items-center justify-between gap-3 text-xs"
            >
                <div class="text-amber-900">
                    <strong>Menunggu Verifikasi Pre-Cooling Kabin Reefer:</strong>
                    Rekam suhu kabin dalam batas aman dengan pintu tertutup sebelum transisi ke <code>DISPATCHED</code>.
                </div>
                <button
                    type="button"
                    @click="activeTab = 'telemetry'"
                    class="px-3.5 py-1.5 rounded-full text-[11px] font-bold bg-[#163D64] text-white hover:bg-[#0876CD]"
                >
                    Verifikasi Pre-Cooling
                </button>
            </div>
        </div>

        <!-- Tabs -->
        <div class="bg-white border border-slate-200 rounded-2xl p-2 flex flex-wrap gap-1.5">
            <button type="button" @click="activeTab = 'overview'" class="px-4 py-2 rounded-xl text-xs font-bold" :class="activeTab === 'overview' ? 'bg-[#163D64] text-white' : 'text-slate-600 hover:bg-slate-100'">
                Ringkasan & Timeline ({{ (order.tracking_events || []).length }})
            </button>
            <button v-if="order.profile?.requires_custody_bast || order.profile?.requires_epod" type="button" @click="activeTab = 'custody'" class="px-4 py-2 rounded-xl text-xs font-bold" :class="activeTab === 'custody' ? 'bg-[#163D64] text-white' : 'text-slate-600 hover:bg-slate-100'">
                {{ vocab.handoff_label || "Serah Terima Kustodi" }} ({{ (order.custody_logs || []).length }})
            </button>
            <button v-if="order.profile?.requires_stock_reconciliation" type="button" @click="activeTab = 'reconciliation'" class="px-4 py-2 rounded-xl text-xs font-bold" :class="activeTab === 'reconciliation' ? 'bg-[#163D64] text-white' : 'text-slate-600 hover:bg-slate-100'">
                Rekonsiliasi 3-Event
            </button>
            <button v-if="order.profile?.requires_temperature_monitoring" type="button" @click="activeTab = 'telemetry'" class="px-4 py-2 rounded-xl text-xs font-bold" :class="activeTab === 'telemetry' ? 'bg-[#163D64] text-white' : 'text-slate-600 hover:bg-slate-100'">
                Monitor Suhu Cold Chain ({{ (order.telemetry_logs || []).length }})
            </button>
            <button v-if="order.profile?.requires_temperature_monitoring" type="button" @click="activeTab = 'legs'" class="px-4 py-2 rounded-xl text-xs font-bold" :class="activeTab === 'legs' ? 'bg-[#163D64] text-white' : 'text-slate-600 hover:bg-slate-100'">
                Estafet Multi-Leg ({{ (order.cold_chain_shipment?.legs || []).length }})
            </button>
            <button v-if="order.profile?.requires_quarantine_grading" type="button" @click="activeTab = 'rma'" class="px-4 py-2 rounded-xl text-xs font-bold" :class="activeTab === 'rma' ? 'bg-[#163D64] text-white' : 'text-slate-600 hover:bg-slate-100'">
                Karantina & Disposisi RMA
            </button>
            <button type="button" @click="activeTab = 'outbox'" class="px-4 py-2 rounded-xl text-xs font-bold" :class="activeTab === 'outbox' ? 'bg-[#163D64] text-white' : 'text-slate-600 hover:bg-slate-100'">
                ERP Outbox & Exceptions
            </button>
        </div>

        <!-- Tab Content -->
        <div v-if="activeTab === 'overview'" class="space-y-6">
            <!-- Marka GeoControl Live Route & Tracking Map Engine -->
            <div class="bg-white border border-slate-200 rounded-2xl p-5 space-y-3">
                <div class="flex flex-wrap items-center justify-between gap-3">
                    <div class="flex items-center gap-2.5">
                        <span class="w-2.5 h-2.5 rounded-full bg-[#0876CD] animate-pulse"></span>
                        <h2 class="text-sm font-bold text-slate-900">Live Route & Geofence Map (Marka GeoControl)</h2>
                        <span class="px-2 py-0.5 text-[10px] font-bold rounded-full bg-[#E7F2FF] text-[#163D64]">
                            {{ order.lifecycle_status }}
                        </span>
                    </div>
                    <div class="flex flex-wrap items-center gap-2">
                        <span v-if="order.planned_distance_km" class="text-xs font-semibold px-2.5 py-1 rounded-full bg-slate-100 text-slate-700">
                            Rute: {{ order.planned_distance_km }} km
                        </span>
                        <span v-if="order.estimated_duration_min" class="text-xs font-semibold px-2.5 py-1 rounded-full bg-slate-100 text-slate-700">
                            Estimasi: {{ order.estimated_duration_min }} mnt
                        </span>
                        <!-- Cold Chain Temperature Overlay Badge -->
                        <span
                            v-if="coldChainSummary && coldChainSummary.avg_c !== null"
                            class="text-xs font-bold px-2.5 py-1 rounded-full bg-cyan-50 text-cyan-800 border border-cyan-200 flex items-center gap-1.5"
                        >
                            <span>❄️ Rerata Suhu: {{ coldChainSummary.avg_c }}°C</span>
                            <span v-if="coldChainSummary.mkt_c !== null" class="text-slate-300">|</span>
                            <span v-if="coldChainSummary.mkt_c !== null">MKT: {{ coldChainSummary.mkt_c }}°C</span>
                        </span>
                    </div>
                </div>

                <div class="h-[440px] w-full rounded-xl overflow-hidden border border-slate-200">
                    <VMapRouteEngine
                        mode="tracking"
                        :stops="orderStops"
                        :liveVehiclePos="liveVehiclePos"
                        :followCamera="true"
                    />
                </div>
            </div>

            <div class="grid grid-cols-1 lg:grid-cols-12 gap-6">
                <div class="lg:col-span-7 bg-white border border-slate-200 rounded-2xl p-6 space-y-4">
                    <h2 class="text-sm font-bold text-slate-900">Daftar {{ vocab.item_label || "Item" }}</h2>
                    <div class="divide-y divide-slate-100">
                        <div v-for="item in order.items" :key="item.id" class="py-3 flex justify-between gap-3 text-xs">
                            <div>
                                <div class="font-bold text-slate-900">{{ item.item_name }} ({{ item.item_code }})</div>
                                <div class="text-[11px] text-slate-500">
                                    <span v-if="item.batch_lot_number">Batch: {{ item.batch_lot_number }} · </span>
                                    <span v-if="item.serial_number">SN: {{ item.serial_number }} · </span>
                                    <span v-if="item.asset_tag">Tag: {{ item.asset_tag }} · </span>
                                    Qty Rencana: {{ item.planned_qty }} {{ item.uom }}
                                </div>
                            </div>
                            <div class="text-right text-[11px]">
                                <div class="font-bold text-[#163D64]">Dikirim: {{ item.dispatched_qty }}</div>
                                <div class="text-emerald-700">Baik: {{ item.received_good_qty }} · Rusak: {{ item.received_damaged_qty }}</div>
                            </div>
                        </div>
                    </div>
                </div>

                <div class="lg:col-span-5 bg-white border border-slate-200 rounded-2xl p-6 space-y-4">
                    <h2 class="text-sm font-bold text-slate-900">Unified Tracking Timeline (EPCIS)</h2>
                    <div class="space-y-3">
                        <div v-for="ev in order.tracking_events" :key="ev.id" class="p-3 rounded-xl bg-slate-50 border border-slate-200">
                            <div class="flex items-center justify-between text-[10px] font-bold text-[#0876CD]">
                                <span>{{ ev.event_code }}</span>
                                <span>{{ ev.epcis_event_type }}</span>
                            </div>
                            <div class="text-xs font-bold text-slate-900 mt-0.5">{{ ev.title }}</div>
                            <div class="text-[11px] text-slate-500">{{ ev.description }}</div>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <div v-if="activeTab === 'custody'" class="bg-white border border-slate-200 rounded-2xl p-6 space-y-5">
            <h2 class="text-sm font-bold text-slate-900">Catat {{ vocab.handoff_label || "Serah Terima Kustodi" }}</h2>
            <div class="grid grid-cols-1 sm:grid-cols-3 gap-3">
                <input v-model="handoffForm.to_custodian_name" type="text" placeholder="Nama Penerima Kustodi *" class="px-3 py-2 text-xs border border-slate-200 rounded-xl" />
                <input v-model="handoffForm.location_label" type="text" placeholder="Lokasi Serah Terima" class="px-3 py-2 text-xs border border-slate-200 rounded-xl" />
                <select v-model="handoffForm.handoff_type" class="px-3 py-2 text-xs border border-slate-200 rounded-xl">
                    <option value="BAST">BAST 2-Pihak</option>
                    <option value="EPOD">e-POD Pengiriman</option>
                    <option value="WAREHOUSE_SCAN">Scan Gudang</option>
                </select>
            </div>
            <div v-if="order.profile?.requires_temperature_monitoring" class="grid grid-cols-1 sm:grid-cols-2 gap-3 p-3.5 rounded-xl bg-slate-50 border border-slate-200">
                <div>
                    <label class="block text-[11px] font-semibold text-slate-600 mb-1">Suhu Saat Diterima (°C)</label>
                    <input v-model.number="handoffForm.delivery_temp_c" type="number" step="0.1" placeholder="mis. -17.8" class="w-full px-3 py-2 text-xs bg-white border border-slate-200 rounded-xl" />
                </div>
                <label class="inline-flex items-center gap-2 pt-5 cursor-pointer text-xs font-semibold text-slate-700">
                    <input type="checkbox" v-model="handoffForm.seal_intact" class="rounded border-slate-300 text-[#163D64]" />
                    Segel Reefer Utuh (seal_intact)
                </label>
            </div>
            <button type="button" @click="runAction(`/admin/movements/${order.id}/handoff`, handoffForm)" class="px-5 py-2 text-xs font-bold rounded-full bg-[#163D64] text-white hover:bg-[#0876CD]">
                Simpan Serah Terima Kustodi
            </button>
        </div>

        <div v-if="activeTab === 'reconciliation'" class="bg-white border border-slate-200 rounded-2xl p-6 space-y-4">
            <h2 class="text-sm font-bold text-slate-900">Rekonsiliasi Konservasi 3-Event (Dispatched = Good + Damaged + Shortage + Transit)</h2>
            <div v-for="ri in reconItems" :key="ri.item_id" class="p-4 rounded-xl bg-slate-50 border border-slate-200 space-y-3 text-xs">
                <div class="grid grid-cols-2 sm:grid-cols-5 gap-3 items-center">
                    <div>
                        <div class="font-bold">{{ ri.item_name }}</div>
                        <div class="text-[11px] text-slate-500">Dikirim: {{ ri.dispatched_qty }}</div>
                    </div>
                    <div><label class="text-[10px]">Diterima Baik</label><input v-model.number="ri.received_good_qty" type="number" class="w-full px-2 py-1 bg-white border border-slate-200 rounded" /></div>
                    <div><label class="text-[10px]">Rusak</label><input v-model.number="ri.received_damaged_qty" type="number" class="w-full px-2 py-1 bg-white border border-slate-200 rounded" /></div>
                    <div><label class="text-[10px]">Kurang (Shortage)</label><input v-model.number="ri.shortage_qty" type="number" class="w-full px-2 py-1 bg-white border border-slate-200 rounded" /></div>
                    <div><label class="text-[10px]">Sisa Transit</label><input v-model.number="ri.remaining_transit_qty" type="number" class="w-full px-2 py-1 bg-white border border-slate-200 rounded" /></div>
                </div>
                <div v-if="ri.received_damaged_qty > 0" class="pt-2 border-t border-slate-200 flex items-center gap-3">
                    <label class="text-[11px] font-semibold text-rose-700">Penyebab Kerusakan (loss_cause_code):</label>
                    <select v-model="ri.loss_cause_code" class="px-3 py-1.5 text-xs bg-white border border-slate-200 rounded-lg">
                        <option value="TEMP_EXCURSION">TEMP_EXCURSION</option>
                        <option value="EXPIRED_SHELF_LIFE">EXPIRED_SHELF_LIFE</option>
                        <option value="MECHANICAL_DAMAGE">MECHANICAL_DAMAGE</option>
                        <option value="ORDER_ERROR">ORDER_ERROR</option>
                        <option value="UNKNOWN">UNKNOWN</option>
                    </select>
                </div>
            </div>
            <button type="button" @click="runAction(`/admin/movements/${order.id}/reconcile`, { items: reconItems })" class="px-5 py-2 text-xs font-bold rounded-full bg-[#163D64] text-white hover:bg-[#0876CD]">
                Jalankan Rekonsiliasi
            </button>
        </div>

        <div v-if="activeTab === 'telemetry'" class="space-y-6">
            <!-- Thermal Budget & Stability Panel -->
            <div class="bg-white border border-slate-200 rounded-2xl p-6 shadow-sm space-y-4">
                <div class="flex flex-wrap items-center justify-between gap-3">
                    <div>
                        <div class="flex items-center gap-2">
                            <span class="w-2.5 h-2.5 rounded-full bg-cyan-500"></span>
                            <h2 class="text-sm font-black text-slate-900 uppercase tracking-wider">Thermal Budget & Stability Engine (HACCP/CDOB)</h2>
                        </div>
                        <p class="text-xs text-slate-500 mt-0.5">Analisis stabilitas termal kumulatif menit deviasi, degree-minutes & skor risiko ilmiah</p>
                    </div>
                    <div class="flex flex-wrap items-center gap-2">
                        <button
                            type="button"
                            @click="shareAuditPortal()"
                            :disabled="isPublishingAudit"
                            class="px-3 py-1 bg-blue-50 hover:bg-blue-100 text-[#0876CD] font-bold text-xs rounded-full border border-blue-200 transition flex items-center gap-1.5"
                        >
                            <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8.684 13.342C8.886 12.938 9 12.482 9 12c0-.482-.114-.938-.316-1.342m0 2.684a3 3 0 110-2.684m0 2.684l6.632 3.316m-6.632-6l6.632-3.316m0 0a3 3 0 105.367-2.684 3 3 0 00-5.367 2.684zm0 9.316a3 3 0 105.368 2.684 3 3 0 00-5.368-2.684z" />
                            </svg>
                            {{ isPublishingAudit ? 'Menerbitkan...' : 'Bagikan Portal Audit Klien' }}
                        </button>
                        <a
                            v-if="auditLinkUrl"
                            :href="auditLinkUrl"
                            target="_blank"
                            class="px-3 py-1 bg-[#163D64] hover:bg-[#0f2c49] text-white font-bold text-xs rounded-full transition inline-flex items-center gap-1"
                        >
                            Buka Portal
                            <svg class="w-3 h-3" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M10 6H6a2 2 0 00-2 2v10a2 2 0 002 2h10a2 2 0 002-2v-4M14 4h6m0 0v6m0-6L10 14" />
                            </svg>
                        </a>
                        <span
                            class="px-3 py-1 rounded-full text-xs font-black uppercase tracking-wider shadow-2xs"
                            :class="{
                                'bg-emerald-100 text-emerald-800 border border-emerald-300': coldChainSummary?.release_decision === 'SAFE_TO_RELEASE',
                                'bg-amber-100 text-amber-800 border border-amber-300': coldChainSummary?.release_decision === 'HOLD_FOR_QC',
                                'bg-rose-100 text-rose-800 border border-rose-300 animate-pulse': coldChainSummary?.release_decision === 'AUTO_QUARANTINED',
                                'bg-slate-100 text-slate-700': !coldChainSummary?.release_decision || coldChainSummary?.release_decision === 'PENDING',
                            }"
                        >
                            Keputusan: {{ coldChainSummary?.release_decision || "PENDING" }}
                        </span>
                    </div>
                </div>

                <!-- Risk Score Bar -->
                <div class="space-y-1.5">
                    <div class="flex items-center justify-between text-xs font-bold">
                        <span class="text-slate-600">Thermal Risk Score:</span>
                        <span
                            :class="{
                                'text-emerald-700': (coldChainSummary?.thermal_risk_score || 0) < 30,
                                'text-amber-700': (coldChainSummary?.thermal_risk_score || 0) >= 30 && (coldChainSummary?.thermal_risk_score || 0) < 70,
                                'text-rose-700 font-black': (coldChainSummary?.thermal_risk_score || 0) >= 70,
                            }"
                        >
                            {{ coldChainSummary?.thermal_risk_score || 0 }} / 100
                            ({{ (coldChainSummary?.thermal_risk_score || 0) < 30 ? "Risiko Rendah / Aman" : (coldChainSummary?.thermal_risk_score || 0) < 70 ? "Risiko Sedang / Review QC" : "Risiko Kritis / Karantina Otomatis" }})
                        </span>
                    </div>
                    <div class="w-full bg-slate-100 rounded-full h-2.5 overflow-hidden">
                        <div
                            class="h-2.5 rounded-full transition-all duration-500"
                            :class="{
                                'bg-emerald-500': (coldChainSummary?.thermal_risk_score || 0) < 30,
                                'bg-amber-500': (coldChainSummary?.thermal_risk_score || 0) >= 30 && (coldChainSummary?.thermal_risk_score || 0) < 70,
                                'bg-rose-600': (coldChainSummary?.thermal_risk_score || 0) >= 70,
                            }"
                            :style="{ width: `${Math.min(100, coldChainSummary?.thermal_risk_score || 0)}%` }"
                        ></div>
                    </div>
                </div>

                <!-- 4 Thermal Metrics -->
                <div class="grid grid-cols-2 sm:grid-cols-4 gap-3 pt-2 border-t border-slate-100 text-xs">
                    <div class="p-3 rounded-xl bg-slate-50 border border-slate-200">
                        <div class="text-[10px] font-bold text-slate-400 uppercase">Excursion Budget Terpakai</div>
                        <div class="text-base font-extrabold text-slate-800 mt-0.5">
                            {{ coldChainSummary?.cumulative_excursion_min || 0 }} / {{ coldChainSummary?.max_excursion_budget_min || 30 }} m
                        </div>
                    </div>
                    <div class="p-3 rounded-xl bg-slate-50 border border-slate-200">
                        <div class="text-[10px] font-bold text-slate-400 uppercase">Degree-Minutes (°C·min)</div>
                        <div class="text-base font-extrabold text-slate-800 mt-0.5">
                            {{ coldChainSummary?.degree_minutes_exposure || 0 }}
                        </div>
                    </div>
                    <div class="p-3 rounded-xl bg-slate-50 border border-slate-200">
                        <div class="text-[10px] font-bold text-slate-400 uppercase">MKT Hayne-Derived</div>
                        <div class="text-base font-extrabold text-[#0876CD] mt-0.5">
                            {{ coldChainSummary?.mkt_c !== null ? `${coldChainSummary?.mkt_c}°C` : "-" }}
                        </div>
                    </div>
                    <div class="p-3 rounded-xl bg-slate-50 border border-slate-200">
                        <div class="text-[10px] font-bold text-slate-400 uppercase">Insiden Deviasi Terbuka</div>
                        <div class="text-base font-extrabold text-rose-700 mt-0.5">
                            {{ coldChainSummary?.excursion_count || 0 }} Event
                        </div>
                    </div>
                </div>
            </div>

            <!-- Panel Keputusan QC & Disposisi CAPA (Muncul jika HOLD_FOR_QC atau AUTO_QUARANTINED) -->
            <div
                v-if="coldChainSummary?.release_decision === 'HOLD_FOR_QC' || coldChainSummary?.release_decision === 'AUTO_QUARANTINED' || (coldChainSummary?.capa_dispositions && coldChainSummary?.capa_dispositions.length > 0)"
                class="bg-white border-2 border-rose-200 rounded-2xl p-6 shadow-sm space-y-4"
            >
                <div class="flex flex-wrap items-center justify-between gap-3 pb-3 border-b border-rose-100">
                    <div class="flex items-center gap-2.5">
                        <span class="p-2 rounded-xl bg-rose-100 text-rose-700">
                            <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m5.618-4.016A11.955 11.955 0 0112 2.944a11.955 11.955 0 01-8.618 3.04A12.02 12.02 0 003 9c0 5.591 3.824 10.29 9 11.622 5.176-1.332 9-6.03 9-11.622 0-1.042-.133-2.052-.382-3.016z" />
                            </svg>
                        </span>
                        <div>
                            <h2 class="text-sm font-black text-slate-900 uppercase tracking-wider">
                                Keputusan QC & Disposisi CAPA (CDOB / HACCP)
                            </h2>
                            <p class="text-xs text-slate-500">
                                Muatan tertahan: status saat ini <strong class="text-rose-700">{{ coldChainSummary?.release_decision }}</strong>. Disposisi formal wajib dicatat sebelum kargo dilepas.
                            </p>
                        </div>
                    </div>
                    <span
                        class="px-3 py-1 rounded-full text-xs font-black uppercase tracking-wider border"
                        :class="coldChainSummary?.capa_status === 'CLOSED' ? 'bg-emerald-100 text-emerald-800 border-emerald-300' : 'bg-rose-100 text-rose-800 border-rose-300'"
                    >
                        CAPA: {{ coldChainSummary?.capa_status || 'REQUIRED' }}
                    </span>
                </div>

                <!-- Riwayat Sertifikat / Disposisi Tersimpan -->
                <div v-if="coldChainSummary?.capa_dispositions && coldChainSummary?.capa_dispositions.length > 0" class="space-y-3">
                    <h3 class="text-xs font-bold text-slate-700">Riwayat Disposisi Terbit:</h3>
                    <div
                        v-for="disp in coldChainSummary.capa_dispositions"
                        :key="disp.id"
                        class="p-4 rounded-xl border border-slate-200 bg-slate-50 space-y-2 text-xs"
                    >
                        <div class="flex flex-wrap items-center justify-between gap-2">
                            <span class="font-bold px-2.5 py-0.5 rounded-full text-xs" :class="{
                                'bg-emerald-100 text-emerald-800': disp.decision === 'RELEASE_WITH_DEVIATION',
                                'bg-amber-100 text-amber-800': disp.decision === 'RE_INSPECT_LAB',
                                'bg-purple-100 text-purple-800': disp.decision === 'QUARANTINE_HOLD',
                                'bg-rose-100 text-rose-800': disp.decision === 'DESTROY_COD',
                            }">
                                {{ disp.decision }}
                            </span>
                            <span v-if="disp.cod_certificate_number" class="px-2.5 py-0.5 rounded-full text-xs font-mono font-bold bg-rose-600 text-white shadow-2xs">
                                No. Sertifikat: {{ disp.cod_certificate_number }}
                            </span>
                            <span class="text-slate-400 text-[11px]">
                                Oleh: {{ disp.decider?.name || 'Apoteker / QA' }} · {{ new Date(disp.decided_at).toLocaleString('id-ID') }}
                            </span>
                        </div>
                        <div class="grid grid-cols-1 sm:grid-cols-3 gap-2 text-slate-600 text-[11px] pt-1 border-t border-slate-200">
                            <div><strong>Akar Masalah:</strong> {{ disp.root_cause_category }} - {{ disp.root_cause_detail }}</div>
                            <div><strong>Tindakan Korektif:</strong> {{ disp.corrective_action }}</div>
                            <div><strong>Tindakan Preventif:</strong> {{ disp.preventive_action }}</div>
                        </div>
                        <div v-if="disp.disposed_qty > 0" class="text-rose-700 font-semibold text-[11px]">
                            Qty Dimusnahkan / Write-Off: {{ disp.disposed_qty }}
                        </div>
                    </div>
                </div>

                <!-- Form Buat Disposisi Baru -->
                <div v-if="coldChainSummary?.capa_status !== 'CLOSED'" class="pt-3 border-t border-slate-100 space-y-3">
                    <h3 class="text-xs font-bold text-slate-800">Formulir Keputusan Otorisasi QA:</h3>
                    
                    <div v-if="capaForm.errorMessage" class="p-3 bg-rose-50 border border-rose-200 rounded-xl text-rose-700 text-xs font-semibold">
                        {{ capaForm.errorMessage }}
                    </div>

                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-4 text-xs">
                        <div>
                            <label class="block font-semibold text-slate-700 mb-1">Keputusan Disposisi Resmi</label>
                            <select
                                v-model="capaForm.decision"
                                class="w-full border border-slate-300 rounded-xl px-3 py-2 text-xs focus:ring-2 focus:ring-rose-500 font-bold"
                            >
                                <option value="RELEASE_WITH_DEVIATION">RELEASE_WITH_DEVIATION (Lepas dengan Deviasi Terkendali)</option>
                                <option value="RE_INSPECT_LAB">RE_INSPECT_LAB (Kaji Ulang Sampel Laboratorium)</option>
                                <option value="QUARANTINE_HOLD">QUARANTINE_HOLD (Lanjutkan Status Karantina Gudang)</option>
                                <option value="DESTROY_COD">DESTROY_COD (Musnahkan Muatan + Terbitkan Certificate of Destruction)</option>
                            </select>
                        </div>

                        <div>
                            <label class="block font-semibold text-slate-700 mb-1">Kategori Akar Masalah</label>
                            <select
                                v-model="capaForm.root_cause_category"
                                class="w-full border border-slate-300 rounded-xl px-3 py-2 text-xs focus:ring-2 focus:ring-rose-500"
                            >
                                <option value="REEFER_MECHANICAL">Mekanikal Mesin Reefer / Kompresor</option>
                                <option value="DOOR_PROTOCOL">Protokol Buka Pintu / Loading Terbuka</option>
                                <option value="DOCK_DELAY">Keterlambatan Antrean Dock / Thermal Shock</option>
                                <option value="SENSOR_DRIFT">Penyimpangan Akurasi / Kalibrasi Sensor</option>
                                <option value="PACKAGING">Insulasi Kemasan / Gel-pack Tidak Memadai</option>
                                <option value="OTHER">Lainnya / Force Majeure</option>
                            </select>
                        </div>
                    </div>

                    <div class="grid grid-cols-1 sm:grid-cols-3 gap-4 text-xs">
                        <div>
                            <label class="block font-semibold text-slate-700 mb-1">Uraian Akar Masalah (5-Why)</label>
                            <textarea
                                v-model="capaForm.root_cause_detail"
                                rows="2"
                                placeholder="Detail penyebab deviasi suhu / insiden..."
                                class="w-full border border-slate-300 rounded-xl px-3 py-2 text-xs focus:ring-2 focus:ring-rose-500"
                            ></textarea>
                        </div>
                        <div>
                            <label class="block font-semibold text-slate-700 mb-1">Tindakan Korektif (Immediate)</label>
                            <textarea
                                v-model="capaForm.corrective_action"
                                rows="2"
                                placeholder="Tindakan pemulihan langsung..."
                                class="w-full border border-slate-300 rounded-xl px-3 py-2 text-xs focus:ring-2 focus:ring-rose-500"
                            ></textarea>
                        </div>
                        <div>
                            <label class="block font-semibold text-slate-700 mb-1">Tindakan Preventif (Systemic)</label>
                            <textarea
                                v-model="capaForm.preventive_action"
                                rows="2"
                                placeholder="Pencegahan insiden serupa di masa depan..."
                                class="w-full border border-slate-300 rounded-xl px-3 py-2 text-xs focus:ring-2 focus:ring-rose-500"
                            ></textarea>
                        </div>
                    </div>

                    <div v-if="capaForm.decision === 'DESTROY_COD'" class="grid grid-cols-1 sm:grid-cols-2 gap-4 text-xs p-3 bg-rose-50 border border-rose-200 rounded-xl">
                        <div>
                            <label class="block font-semibold text-rose-900 mb-1">Kuantitas Dimusnahkan (Disposed Qty)</label>
                            <input
                                v-model="capaForm.disposed_qty"
                                type="number"
                                step="0.01"
                                placeholder="Contoh: 120"
                                class="w-full border border-rose-300 rounded-xl px-3 py-2 text-xs focus:ring-2 focus:ring-rose-500 bg-white"
                            />
                        </div>
                        <div class="flex items-center text-rose-800 text-[11px] leading-relaxed">
                            Otomatis menerbitkan nomor resmi <strong>Certificate of Destruction (COD-YYYYMMDD-XXXX)</strong> dan mencatat event write-off ke sistem ERP Inventory.
                        </div>
                    </div>

                    <div class="flex justify-end pt-2">
                        <button
                            @click="submitCapaDisposition()"
                            :disabled="capaForm.isSubmitting"
                            class="px-5 py-2.5 bg-rose-700 hover:bg-rose-800 text-white font-bold rounded-xl text-xs shadow-md disabled:opacity-50 transition"
                        >
                            {{ capaForm.isSubmitting ? 'Menyimpan Disposisi...' : 'Simpan & Terapkan Disposisi CAPA' }}
                        </button>
                    </div>
                </div>
            </div>

            <!-- 4 Temperature Summary Cards including MKT -->
            <div class="grid grid-cols-2 sm:grid-cols-4 gap-4">
                <div class="bg-white border border-slate-200 rounded-2xl p-4">
                    <div class="text-[11px] font-semibold text-slate-500">Min (°C)</div>
                    <div class="text-xl font-extrabold text-[#163D64] mt-1">{{ coldChainSummary?.min_c ?? "-" }}°C</div>
                </div>
                <div class="bg-white border border-slate-200 rounded-2xl p-4">
                    <div class="text-[11px] font-semibold text-slate-500">Max (°C)</div>
                    <div class="text-xl font-extrabold text-rose-700 mt-1">{{ coldChainSummary?.max_c ?? "-" }}°C</div>
                </div>
                <div class="bg-white border border-slate-200 rounded-2xl p-4">
                    <div class="text-[11px] font-semibold text-slate-500">Rata-rata (°C)</div>
                    <div class="text-xl font-extrabold text-slate-800 mt-1">{{ coldChainSummary?.avg_c ?? "-" }}°C</div>
                </div>
                <div class="bg-white border border-slate-200 rounded-2xl p-4">
                    <div class="text-[11px] font-semibold text-slate-500">MKT (°C) · HACCP/CDOB</div>
                    <div class="text-xl font-extrabold text-[#0876CD] mt-1">{{ coldChainSummary?.mkt_c ?? "-" }}°C</div>
                </div>
            </div>

            <div class="bg-white border border-slate-200 rounded-2xl p-6 space-y-4">
                <div class="flex flex-wrap items-center justify-between gap-3">
                    <h2 class="text-sm font-bold text-slate-900">Input & Simulasi Sensor Suhu Cold Chain</h2>
                    <div class="flex flex-wrap gap-2">
                        <button
                            type="button"
                            @click="runAction(`/admin/movements/${order.id}/telemetry`, { ...telemetryForm, temperature_c: -18.2, door_open: false })"
                            class="px-3 py-1.5 text-[11px] font-bold rounded-full bg-emerald-50 text-emerald-700 border border-emerald-200 hover:bg-emerald-100"
                        >
                            Simulasi Normal (-18.2°C)
                        </button>
                        <button
                            type="button"
                            @click="runAction(`/admin/movements/${order.id}/telemetry`, { ...telemetryForm, temperature_c: -6.5, door_open: false })"
                            class="px-3 py-1.5 text-[11px] font-bold rounded-full bg-rose-50 text-rose-700 border border-rose-200 hover:bg-rose-100"
                        >
                            Simulasi Excursion (-6.5°C)
                        </button>
                    </div>
                </div>

                <div class="grid grid-cols-1 sm:grid-cols-4 gap-3">
                    <div>
                        <label class="block text-[11px] font-semibold text-slate-600 mb-1">Sensor ID</label>
                        <input v-model="telemetryForm.sensor_id" type="text" placeholder="Sensor ID" class="w-full px-3 py-2 text-xs border border-slate-200 rounded-xl" />
                    </div>
                    <div>
                        <label class="block text-[11px] font-semibold text-slate-600 mb-1">Tahap Pembacaan</label>
                        <select v-model="telemetryForm.reading_stage" class="w-full px-3 py-2 text-xs border border-slate-200 rounded-xl">
                            <option value="PRE_COOLING">PRE_COOLING</option>
                            <option value="LOADING">LOADING</option>
                            <option value="IN_TRANSIT">IN_TRANSIT</option>
                            <option value="UNLOADING">UNLOADING</option>
                            <option value="EPOD_HANDOFF">EPOD_HANDOFF</option>
                        </select>
                    </div>
                    <div>
                        <label class="block text-[11px] font-semibold text-slate-600 mb-1">Suhu (°C)</label>
                        <input v-model.number="telemetryForm.temperature_c" type="number" step="0.1" class="w-full px-3 py-2 text-xs border border-slate-200 rounded-xl" />
                    </div>
                    <div>
                        <label class="block text-[11px] font-semibold text-slate-600 mb-1">Kelembapan (%)</label>
                        <input v-model.number="telemetryForm.humidity_pct" type="number" step="0.1" class="w-full px-3 py-2 text-xs border border-slate-200 rounded-xl" />
                    </div>
                </div>

                <div class="flex flex-wrap items-center justify-between gap-3">
                    <label class="inline-flex items-center gap-2 text-xs font-semibold text-slate-700 cursor-pointer">
                        <input type="checkbox" v-model="telemetryForm.door_open" class="rounded border-slate-300 text-[#163D64]" />
                        Pintu Reefer Terbuka (door_open)
                    </label>
                    <button type="button" @click="runAction(`/admin/movements/${order.id}/telemetry`, telemetryForm)" class="px-5 py-2 text-xs font-bold rounded-full bg-[#163D64] text-white hover:bg-[#0876CD]">
                        Kirim Pembacaan Sensor
                    </button>
                </div>
            </div>

            <!-- CAPA Workflow for Open Temperature / Door Exceptions -->
            <div v-if="(order.exceptions || []).length > 0" class="bg-white border border-slate-200 rounded-2xl p-6 space-y-3">
                <h3 class="text-sm font-bold text-slate-900">Penanganan Anomali & CAPA Cold Chain</h3>
                <div v-for="ex in order.exceptions" :key="ex.id" class="p-4 rounded-xl border border-slate-200 bg-slate-50 space-y-3 text-xs">
                    <div class="flex flex-wrap items-center justify-between gap-2">
                        <div>
                            <span class="font-bold text-rose-800">{{ ex.title }}</span>
                            <span class="ml-2 px-2 py-0.5 rounded-full text-[10px] font-bold bg-white border border-slate-200">{{ ex.status }}</span>
                        </div>
                        <span class="text-[11px] text-slate-500">Severity: {{ ex.severity }}</span>
                    </div>
                    <p class="text-slate-600">{{ ex.description }}</p>
                    <div v-if="ex.status !== 'RESOLVED'" class="space-y-2 pt-2 border-t border-slate-200">
                        <div class="grid grid-cols-1 sm:grid-cols-2 gap-2">
                            <input v-model="getInterventionForm(ex.id).action" type="text" placeholder="Tindakan Intervensi CAPA (mis. Cek kompresor reefer)" class="px-3 py-1.5 text-xs bg-white border border-slate-200 rounded-lg" />
                            <input v-model="getInterventionForm(ex.id).root_cause" type="text" placeholder="Akar Masalah (Root Cause)" class="px-3 py-1.5 text-xs bg-white border border-slate-200 rounded-lg" />
                        </div>
                        <div class="flex flex-wrap gap-2">
                            <button
                                v-if="ex.status === 'OPEN'"
                                type="button"
                                @click="runAction(`/admin/movements/exceptions/${ex.id}/acknowledge`, {})"
                                class="px-3 py-1.5 rounded-full text-[11px] font-bold bg-amber-100 text-amber-800 hover:bg-amber-200"
                            >
                                1. Acknowledge
                            </button>
                            <button
                                v-if="['OPEN', 'ACKNOWLEDGED'].includes(ex.status)"
                                type="button"
                                @click="runAction(`/admin/movements/exceptions/${ex.id}/intervene`, getInterventionForm(ex.id))"
                                class="px-3 py-1.5 rounded-full text-[11px] font-bold bg-[#0876CD] text-white hover:bg-[#163D64]"
                            >
                                2. Catat Intervensi CAPA
                            </button>
                            <button
                                type="button"
                                @click="runAction(`/admin/movements/exceptions/${ex.id}/resolve`, { root_cause: getInterventionForm(ex.id).root_cause })"
                                class="px-3 py-1.5 rounded-full text-[11px] font-bold bg-emerald-600 text-white hover:bg-emerald-700"
                            >
                                3. Resolve
                            </button>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <div v-if="activeTab === 'rma'" class="bg-white border border-slate-200 rounded-2xl p-6 space-y-4">
            <h2 class="text-sm font-bold text-slate-900">Gerbang Karantina, Grading & Disposisi Akhir</h2>
            <div class="flex flex-wrap items-center gap-3">
                <select v-model="rmaGrade" class="px-3 py-2 text-xs border border-slate-200 rounded-xl">
                    <option value="GRADE_A">GRADE_A (Layak Jual)</option>
                    <option value="GRADE_B">GRADE_B (Perlu Perbaikan)</option>
                    <option value="GRADE_C">GRADE_C (Rusak Berat)</option>
                </select>
                <button type="button" @click="runAction(`/admin/movements/${order.id}/quarantine-grade`, { grade: rmaGrade })" class="px-4 py-2 text-xs font-bold rounded-full bg-[#0876CD] text-white">
                    1. Simpan Karantina & Grading
                </button>
                <select v-model="rmaDisposition" class="px-3 py-2 text-xs border border-slate-200 rounded-xl">
                    <option value="RESTOCK">RESTOCK</option>
                    <option value="REPAIR">REPAIR</option>
                    <option value="LIQUIDATE">LIQUIDATE</option>
                    <option value="SCRAP">SCRAP</option>
                </select>
                <button type="button" @click="runAction(`/admin/movements/${order.id}/dispose`, { disposition: rmaDisposition })" class="px-4 py-2 text-xs font-bold rounded-full bg-[#163D64] text-white">
                    2. Tetapkan Disposisi Akhir
                </button>
            </div>
        </div>

        <div v-if="activeTab === 'outbox'" class="grid grid-cols-1 md:grid-cols-2 gap-6">
            <div class="bg-white border border-slate-200 rounded-2xl p-5 space-y-3">
                <h3 class="text-sm font-bold text-slate-900">Exceptions ({{ (order.exceptions || []).length }})</h3>
                <div v-for="ex in order.exceptions" :key="ex.id" class="p-3 rounded-xl border border-rose-200 bg-rose-50/40 text-xs">
                    <div class="font-bold text-rose-800">{{ ex.title }} ({{ ex.severity }})</div>
                    <div class="text-slate-600 mt-0.5">{{ ex.description }}</div>
                </div>
            </div>
            <div class="bg-white border border-slate-200 rounded-2xl p-5 space-y-3">
                <h3 class="text-sm font-bold text-slate-900">Marka ERP Outbox Events ({{ (order.outbox_events || []).length }})</h3>
                <div v-for="ob in order.outbox_events" :key="ob.id" class="p-3 rounded-xl border border-slate-200 bg-slate-50 text-xs">
                    <div class="font-bold text-[#163D64]">{{ ob.event_type }} → {{ ob.target_erp_module }}</div>
                    <div class="text-[11px] text-slate-500">Status: {{ ob.status }}</div>
                </div>
            </div>
        </div>

        <!-- Tab Estafet Multi-Leg (Hub & Cross-Dock) -->
        <div v-if="activeTab === 'legs'" class="bg-white border border-slate-200 rounded-2xl p-6 shadow-sm space-y-6">
            <div class="flex flex-wrap items-center justify-between gap-3">
                <div>
                    <h2 class="text-sm font-black text-slate-900 uppercase tracking-wider">Estafet Multi-Leg Hub-and-Spoke (Cold Transfer)</h2>
                    <p class="text-xs text-slate-500 mt-0.5">Pemantauan pergantian armada, durasi paparan suhu di dock transfer & pencegahan Thermal Shock (&le; 20m)</p>
                </div>
            </div>

            <!-- Leg Timeline List -->
            <div class="space-y-4">
                <div
                    v-for="leg in order.cold_chain_shipment?.legs || []"
                    :key="leg.id"
                    class="p-4 rounded-xl border flex flex-col md:flex-row items-start md:items-center justify-between gap-4 transition"
                    :class="{
                        'border-slate-200 bg-slate-50/50': leg.status === 'PLANNED',
                        'border-blue-300 bg-blue-50/20': leg.status === 'IN_TRANSIT',
                        'border-amber-400 bg-amber-50/30 ring-2 ring-amber-300': leg.status === 'AT_HUB_HANDOFF',
                        'border-emerald-300 bg-emerald-50/20': leg.status === 'COMPLETED',
                    }"
                >
                    <div class="space-y-1">
                        <div class="flex items-center gap-2">
                            <span class="w-6 h-6 rounded-full bg-[#163D64] text-white text-xs font-black flex items-center justify-center">
                                {{ leg.leg_sequence }}
                            </span>
                            <span class="text-xs font-mono font-bold text-slate-700 uppercase">{{ leg.leg_type }}</span>
                            <span
                                class="px-2 py-0.5 rounded-full text-[10px] font-black uppercase"
                                :class="{
                                    'bg-slate-200 text-slate-700': leg.status === 'PLANNED',
                                    'bg-blue-100 text-blue-800': leg.status === 'IN_TRANSIT',
                                    'bg-amber-100 text-amber-800 animate-pulse': leg.status === 'AT_HUB_HANDOFF',
                                    'bg-emerald-100 text-emerald-800': leg.status === 'COMPLETED',
                                }"
                            >
                                {{ leg.status }}
                            </span>
                        </div>

                        <div class="text-sm font-black text-slate-900 pl-8">
                            {{ leg.origin_label }} &rarr; {{ leg.destination_label }}
                        </div>

                        <div class="text-[11px] text-slate-500 pl-8 flex flex-wrap items-center gap-3">
                            <span v-if="leg.compartment">Kompartemen: <strong>{{ leg.compartment.compartment_code }}</strong> ({{ leg.compartment.temp_regime }})</span>
                            <span v-if="leg.handoff_temp_c !== null">Suhu Handoff: <strong>{{ leg.handoff_temp_c }}&deg;C</strong></span>
                            <span v-if="leg.thermal_exposure_min > 0" :class="leg.thermal_exposure_min > 20 ? 'text-rose-600 font-bold' : 'text-slate-600'">
                                Paparan Dock: {{ leg.thermal_exposure_min }} m
                                <strong v-if="leg.thermal_exposure_min > 20" class="text-rose-600">(DOCK THERMAL SHOCK!)</strong>
                            </span>
                        </div>
                    </div>

                    <div class="flex items-center gap-2 self-end md:self-center">
                        <button
                            v-if="['PLANNED', 'IN_TRANSIT'].includes(leg.status)"
                            type="button"
                            @click="startLegHandoff(leg.id)"
                            class="px-4 py-2 text-xs font-bold rounded-xl bg-amber-600 text-white hover:bg-amber-700 shadow-sm transition"
                        >
                            Mulai Handoff Dock
                        </button>
                        <button
                            v-if="leg.status === 'AT_HUB_HANDOFF'"
                            type="button"
                            @click="openCompleteLegModal(leg)"
                            class="px-4 py-2 text-xs font-bold rounded-xl bg-emerald-600 text-white hover:bg-emerald-700 shadow-sm transition"
                        >
                            Selesai Handoff & Rekam Suhu
                        </button>
                        <span v-if="leg.status === 'COMPLETED'" class="px-3 py-1.5 text-xs font-bold text-emerald-700 bg-emerald-100 rounded-xl">
                            Leg Selesai
                        </span>
                    </div>
                </div>

                <div v-if="!(order.cold_chain_shipment?.legs || []).length" class="py-8 text-center text-xs text-slate-400">
                    Belum ada leg estafet yang direncanakan untuk pengiriman ini.
                </div>
            </div>
        </div>

        <!-- Modal Selesai Handoff Leg -->
        <div v-if="handoffLegModal" class="fixed inset-0 z-50 flex items-center justify-center bg-slate-900/50 p-4 backdrop-blur-sm">
            <div class="bg-white rounded-2xl p-6 max-w-md w-full shadow-2xl border border-slate-200 space-y-4">
                <h3 class="text-base font-black text-slate-900">Selesaikan Handoff Dock (Leg {{ handoffLegModal.leg_sequence }})</h3>
                <p class="text-xs text-slate-500">
                    Catat suhu serah terima muatan saat pemindahan armada di dock <strong>{{ handoffLegModal.destination_label }}</strong>.
                </p>

                <div v-if="legHandoffForm.errorMessage" class="p-3 rounded-xl bg-rose-50 text-rose-700 text-xs font-semibold">
                    {{ legHandoffForm.errorMessage }}
                </div>

                <div class="space-y-3">
                    <div>
                        <label class="block text-xs font-bold text-slate-700 mb-1">Suhu Serah Terima / Handoff (&deg;C) *</label>
                        <input
                            type="number"
                            step="0.1"
                            v-model="legHandoffForm.handoff_temp_c"
                            placeholder="Contoh: -18.5"
                            class="w-full text-xs rounded-xl border-slate-300 focus:ring-[#163D64] focus:border-[#163D64]"
                        />
                    </div>
                </div>

                <div class="flex items-center justify-end gap-2 pt-2">
                    <button
                        type="button"
                        @click="handoffLegModal = null"
                        class="px-4 py-2 text-xs font-bold rounded-xl border border-slate-300 text-slate-700 hover:bg-slate-50"
                    >
                        Batal
                    </button>
                    <button
                        type="button"
                        @click="submitCompleteLegHandoff"
                        :disabled="legHandoffForm.isSubmitting"
                        class="px-4 py-2 text-xs font-bold rounded-xl bg-[#163D64] text-white hover:bg-[#0876CD] disabled:opacity-50"
                    >
                        {{ legHandoffForm.isSubmitting ? "Menyimpan..." : "Simpan & Lanjutkan Leg" }}
                    </button>
                </div>
            </div>
        </div>
    </div>
</template>
