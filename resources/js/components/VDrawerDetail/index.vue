<script setup>
import { computed, ref } from "vue";
import axios from "axios";
import { Link } from "@inertiajs/vue3";
import { notify } from "notiwind";
import {
    Dialog,
    DialogPanel,
    DialogTitle,
    TransitionChild,
    TransitionRoot,
} from "@headlessui/vue";
import {
    XMarkIcon,
    ArrowTopRightOnSquareIcon,
    TruckIcon,
    MapPinIcon,
    ClockIcon,
    CheckCircleIcon,
    ExclamationTriangleIcon,
    DocumentTextIcon,
    PrinterIcon,
} from "@heroicons/vue/24/outline";

const props = defineProps({
    open: { type: Boolean, default: false },
    delivery: { type: Object, default: null },
    loading: { type: Boolean, default: false },
});

const emit = defineEmits(["close", "updated"]);
const isSubmitting = ref(false);

const profileCode = computed(
    () =>
        props.delivery?.operation_profile_code ||
        props.delivery?.operation_profile ||
        "CAR_CARRIER"
);

const isCarCarrier = computed(() => profileCode.value === "CAR_CARRIER");

const profileLabel = computed(() => {
    const map = {
        CAR_CARRIER: "Car Carrier",
        FTL_TRUCKING: "General Cargo (FTL)",
        GENERAL_CARGO: "General Cargo",
        MULTIDROP_FMCG: "Multi-Drop FMCG",
        LAST_MILE: "Last-Mile",
        INTER_WAREHOUSE: "Inter-Warehouse",
    };
    return map[profileCode.value] || profileCode.value;
});

const slaBadge = computed(() => {
    const d = props.delivery;
    if (!d) return { label: "-", cls: "bg-slate-100 text-slate-600" };
    if (d.status === "completed") {
        return { label: "Selesai", cls: "bg-emerald-50 text-emerald-700 border-emerald-200" };
    }
    if (d.sla_status === "delayed" || d.has_incident) {
        return { label: "Delayed / SOS", cls: "bg-rose-50 text-rose-700 border-rose-200" };
    }
    if (d.sla_status === "at_risk" || d.last_position_pool_type === "pulang") {
        return { label: "At Risk", cls: "bg-amber-50 text-amber-700 border-amber-200" };
    }
    return { label: "On Time", cls: "bg-emerald-50 text-emerald-700 border-emerald-200" };
});

const checkpoints = computed(() => {
    const d = props.delivery;
    if (!d) return [];
    if (Array.isArray(d.delivery_pools) && d.delivery_pools.length > 0) {
        return d.delivery_pools;
    }
    const items = [];
    if (d.start_date) {
        items.push({
            id: "start",
            name: "Keberangkatan",
            pool_type: "keberangkatan",
            status_pool: true,
            checked_date: d.start_date,
        });
    }
    if (d.last_position_pool) {
        items.push({
            id: "last",
            name: d.last_position_pool,
            pool_type: d.last_position_pool_type || "transit",
            status_pool: true,
            checked_date: d.last_position_pool_checked_date,
        });
    }
    return items;
});

const quickCompleteTrip = async () => {
    if (!props.delivery?.id || isSubmitting.value) return;
    isSubmitting.value = true;
    try {
        const res = await axios.post(
            route("deliveries.detail.complete", { id: props.delivery.id })
        );
        notify(
            {
                type: "success",
                group: "top",
                text: res.data?.meta?.message || "Pengiriman berhasil diselesaikan",
            },
            2500
        );
        emit("updated");
        emit("close");
    } catch (e) {
        notify(
            {
                type: "error",
                group: "top",
                text: e?.response?.data?.meta?.message || "Gagal menyelesaikan pengiriman",
            },
            2500
        );
    } finally {
        isSubmitting.value = false;
    }
};
</script>

<template>
    <TransitionRoot as="template" :show="open">
        <Dialog as="div" class="relative z-50" @close="emit('close')">
            <TransitionChild
                as="template"
                enter="ease-in-out duration-200"
                enter-from="opacity-0"
                enter-to="opacity-100"
                leave="ease-in-out duration-200"
                leave-from="opacity-100"
                leave-to="opacity-0"
            >
                <div class="fixed inset-0 bg-slate-900/30 backdrop-blur-[1px] transition-opacity" />
            </TransitionChild>

            <div class="fixed inset-0 overflow-hidden">
                <div class="absolute inset-0 overflow-hidden">
                    <div class="pointer-events-none fixed inset-y-0 right-0 flex max-w-full pl-10">
                        <TransitionChild
                            as="template"
                            enter="transform transition ease-in-out duration-250"
                            enter-from="translate-x-full"
                            enter-to="translate-x-0"
                            leave="transform transition ease-in-out duration-200"
                            leave-from="translate-x-0"
                            leave-to="translate-x-full"
                        >
                            <DialogPanel class="pointer-events-auto w-screen max-w-lg">
                                <div class="flex h-full flex-col bg-white shadow-xl border-l border-slate-200">
                                    <!-- Drawer Header -->
                                    <div class="px-6 py-4 border-b border-slate-200 flex items-start justify-between gap-4 bg-slate-50/70">
                                        <div class="min-w-0">
                                            <div class="flex flex-wrap items-center gap-2">
                                                <DialogTitle class="text-base font-semibold text-slate-900 truncate">
                                                    {{ delivery?.delivery_number || "Detail Pengiriman" }}
                                                </DialogTitle>
                                                <span
                                                    class="inline-flex items-center px-2 py-0.5 text-[11px] font-medium rounded-full border"
                                                    :class="slaBadge.cls"
                                                >
                                                    {{ slaBadge.label }}
                                                </span>
                                            </div>
                                            <div class="mt-1 flex items-center gap-2 text-xs text-slate-500">
                                                <span class="px-1.5 py-0.5 rounded bg-slate-200/70 text-slate-700 font-medium">
                                                    {{ profileLabel }}
                                                </span>
                                                <span v-if="delivery?.delivery_date">• {{ delivery.delivery_date }}</span>
                                            </div>
                                        </div>
                                        <button
                                            type="button"
                                            class="rounded-lg p-1.5 text-slate-400 hover:text-slate-600 hover:bg-slate-200/60 transition"
                                            @click="emit('close')"
                                        >
                                            <XMarkIcon class="w-5 h-5" />
                                        </button>
                                    </div>

                                    <!-- Drawer Body -->
                                    <div class="flex-1 overflow-y-auto px-6 py-5 space-y-5">
                                        <!-- Armada & Driver Card -->
                                        <div class="rounded-xl border border-slate-200 p-4 space-y-3 bg-white">
                                            <div class="flex items-center justify-between">
                                                <span class="text-xs font-semibold uppercase tracking-wider text-slate-400">
                                                    Armada & SDM
                                                </span>
                                                <span class="text-xs font-medium text-slate-600 flex items-center gap-1">
                                                    <TruckIcon class="w-4 h-4 text-slate-400" />
                                                    {{ delivery?.trailer_plate_number || delivery?.trailer?.plate_number || "-" }}
                                                </span>
                                            </div>
                                            <div class="grid grid-cols-2 gap-3 text-sm">
                                                <div>
                                                    <div class="text-xs text-slate-400">Driver Utama</div>
                                                    <div class="font-medium text-slate-800 mt-0.5">
                                                        {{ delivery?.driver || delivery?.driver_name || "-" }}
                                                    </div>
                                                </div>
                                                <div v-if="isCarCarrier || delivery?.asisstant_driver">
                                                    <div class="text-xs text-slate-400">Asisten Driver</div>
                                                    <div class="font-medium text-slate-800 mt-0.5">
                                                        {{ delivery?.asisstant_driver || "-" }}
                                                    </div>
                                                </div>
                                            </div>
                                        </div>

                                        <!-- Posisi Terakhir & Ringkasan Rute -->
                                        <div class="rounded-xl border border-slate-200 p-4 space-y-3 bg-white">
                                            <div class="text-xs font-semibold uppercase tracking-wider text-slate-400">
                                                Posisi & Status Rute
                                            </div>
                                            <div class="flex items-start gap-3">
                                                <div class="p-2 rounded-lg bg-sky-50 text-[#0876CD] shrink-0">
                                                    <MapPinIcon class="w-5 h-5" />
                                                </div>
                                                <div class="min-w-0">
                                                    <div class="text-sm font-medium text-slate-800">
                                                        {{ delivery?.last_position_pool || "Menunggu check-in posisi" }}
                                                    </div>
                                                    <div class="text-xs text-slate-500 mt-0.5 flex items-center gap-1">
                                                        <ClockIcon class="w-3.5 h-3.5" />
                                                        {{ delivery?.last_position_pool_checked_date || "Belum ada pembaruan waktu" }}
                                                    </div>
                                                </div>
                                            </div>
                                            <div
                                                v-if="delivery?.last_position_pool_type === 'pulang' && delivery?.status !== 'completed'"
                                                class="flex items-start gap-2.5 p-3 rounded-lg bg-amber-50 border border-amber-200 text-xs text-amber-800"
                                            >
                                                <ExclamationTriangleIcon class="w-4 h-4 shrink-0 mt-0.5 text-amber-600" />
                                                <span>Armada sudah tiba di Garasi. Anda dapat langsung menyelesaikan perjalanan ini.</span>
                                            </div>
                                        </div>

                                        <!-- Adaptive Profile Info -->
                                        <div class="rounded-xl border border-slate-200 p-4 space-y-2 bg-slate-50/60">
                                            <div class="flex items-center justify-between">
                                                <span class="text-xs font-semibold uppercase tracking-wider text-slate-400">
                                                    {{ isCarCarrier ? "Alur Khusus Car Carrier" : "Alur General Cargo / Kargo" }}
                                                </span>
                                                <DocumentTextIcon class="w-4 h-4 text-slate-400" />
                                            </div>
                                            <p v-if="isCarCarrier" class="text-xs text-slate-600 leading-relaxed">
                                                Profil ini mengaktifkan pemeriksaan <strong>List Unit (VIN)</strong>, <strong>Cek SOP</strong>, <strong>WAC 5-Sisi</strong>, dan verifikasi armada kembali ke garasi.
                                            </p>
                                            <p v-else class="text-xs text-slate-600 leading-relaxed">
                                                Profil kargo umum disederhanakan: tab spesifik mobil (<strong>List Unit VIN</strong>, <strong>Cek SOP</strong>, dan <strong>Return Check</strong>) otomatis disembunyikan agar fokus pada <strong>Daftar Muatan</strong> dan <strong>e-POD</strong>.
                                            </p>
                                        </div>

                                        <!-- Timeline Checkpoint -->
                                        <div class="rounded-xl border border-slate-200 p-4 space-y-3 bg-white">
                                            <div class="text-xs font-semibold uppercase tracking-wider text-slate-400">
                                                Timeline Checkpoint
                                            </div>
                                            <div v-if="checkpoints.length === 0" class="text-xs text-slate-400 py-2">
                                                Belum ada checkpoint yang tercatat.
                                            </div>
                                            <ul v-else class="space-y-3">
                                                <li
                                                    v-for="(cp, idx) in checkpoints"
                                                    :key="cp.id || idx"
                                                    class="flex items-start gap-3 text-xs"
                                                >
                                                    <CheckCircleIcon
                                                        class="w-4 h-4 shrink-0 mt-0.5"
                                                        :class="cp.status_pool ? 'text-emerald-600' : 'text-slate-300'"
                                                    />
                                                    <div class="min-w-0 flex-1">
                                                        <div class="font-medium text-slate-800">{{ cp.name }}</div>
                                                        <div class="text-slate-400 capitalize">
                                                            {{ cp.pool_type }} {{ cp.checked_date ? "• " + cp.checked_date : "" }}
                                                        </div>
                                                    </div>
                                                </li>
                                            </ul>
                                        </div>
                                    </div>

                                    <!-- Drawer Footer Quick Actions -->
                                    <div class="px-6 py-4 border-t border-slate-200 bg-slate-50/70 flex flex-wrap items-center justify-between gap-2">
                                        <div class="flex items-center gap-2">
                                            <a
                                                v-if="delivery?.id"
                                                :href="route('deliveries.generate-letter-assigment', { id: delivery.id })"
                                                target="_blank"
                                                class="inline-flex items-center gap-1.5 px-3 py-2 text-xs font-medium text-slate-700 bg-white border border-slate-200 rounded-lg hover:bg-slate-100 transition"
                                            >
                                                <PrinterIcon class="w-4 h-4" />
                                                Surat Tugas
                                            </a>
                                            <button
                                                v-if="delivery?.last_position_pool_type === 'pulang' && delivery?.status !== 'completed'"
                                                type="button"
                                                :disabled="isSubmitting"
                                                @click="quickCompleteTrip"
                                                class="inline-flex items-center gap-1.5 px-3 py-2 text-xs font-semibold text-white bg-emerald-600 rounded-lg hover:bg-emerald-700 disabled:opacity-50 transition"
                                            >
                                                <CheckCircleIcon class="w-4 h-4" />
                                                Selesaikan Trip
                                            </button>
                                        </div>
                                        <Link
                                            v-if="delivery?.id"
                                            :href="route('deliveries.detail.index', { id: delivery.id })"
                                            class="inline-flex items-center gap-1.5 px-3.5 py-2 text-xs font-semibold text-white bg-[#0876CD] rounded-lg hover:bg-[#163D64] transition"
                                        >
                                            Buka Halaman Penuh
                                            <ArrowTopRightOnSquareIcon class="w-4 h-4" />
                                        </Link>
                                    </div>
                                </div>
                            </DialogPanel>
                        </TransitionChild>
                    </div>
                </div>
            </div>
        </Dialog>
    </TransitionRoot>
</template>
