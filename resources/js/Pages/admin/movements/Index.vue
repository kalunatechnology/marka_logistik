<script>
export default {
    layout: AppLayout,
};
</script>
<script setup>
import { ref, computed } from "vue";
import { Head, Link, router, usePage } from "@inertiajs/vue3";
import { object, array, string } from "vue-types";
import AppLayout from "@/layouts/apps.vue";
import { PlusIcon, MagnifyingGlassIcon } from "@heroicons/vue/24/outline";

const props = defineProps({
    title: string(),
    orders: object(),
    profiles: array().def([]),
    filters: object().def({}),
});

const experience = computed(() => usePage().props.activeAppExperience || {});
const vocab = computed(() => experience.value?.domain_vocabulary || {});

const search = ref(props.filters?.search || "");
const status = ref(props.filters?.status || "ALL");
const profileCode = ref(props.filters?.profile_code || "ALL");

const applyFilters = () => {
    router.get(
        "/admin/movements",
        {
            search: search.value || undefined,
            status: status.value !== "ALL" ? status.value : undefined,
            profile_code: profileCode.value !== "ALL" ? profileCode.value : undefined,
        },
        { preserveState: true, replace: true }
    );
};

const statusOptions = ["ALL", "DRAFT", "APPROVED", "DISPATCHED", "IN_TRANSIT", "ARRIVED", "RECONCILED", "COMPLETED"];
</script>

<template>
    <Head :title="props.title" />

    <div class="space-y-6">
        <!-- Header -->
        <div class="bg-white border border-slate-200 rounded-2xl p-6 flex flex-wrap items-center justify-between gap-4">
            <div>
                <h1 class="text-2xl font-extrabold text-slate-900">
                    {{ vocab.movement_plural || props.title }}
                </h1>
                <p class="text-xs text-slate-500 mt-1">
                    {{ experience.blueprint_name }} — Klasifikasi {{ experience.blueprint_code }}
                </p>
            </div>
            <div class="flex items-center gap-2.5">
                <Link
                    href="/admin/movements/control-tower"
                    class="px-4 py-2 text-xs font-semibold rounded-full border border-slate-200 bg-white text-slate-700 hover:bg-slate-50"
                >
                    Control Tower
                </Link>
                <Link
                    href="/admin/movements/create"
                    class="inline-flex items-center gap-1.5 px-4 py-2 text-xs font-bold rounded-full bg-[#163D64] text-white hover:bg-[#0876CD]"
                >
                    <PlusIcon class="w-4 h-4" />
                    {{ vocab.create_cta || "+ Buat Movement Order" }}
                </Link>
            </div>
        </div>

        <!-- Filters -->
        <div class="bg-white border border-slate-200 rounded-2xl p-4 space-y-3">
            <div class="flex flex-wrap items-center gap-3">
                <div class="relative flex-1 min-w-[220px]">
                    <MagnifyingGlassIcon class="w-4 h-4 text-slate-400 absolute left-3.5 top-1/2 -translate-y-1/2" />
                    <input
                        v-model="search"
                        @keyup.enter="applyFilters"
                        type="text"
                        placeholder="Cari nomor order, dokumen sumber, asal, atau tujuan..."
                        class="w-full pl-9 pr-4 py-2 text-xs bg-slate-50 border border-slate-200 rounded-full focus:bg-white focus:outline-none focus:border-[#0876CD]"
                    />
                </div>
                <select
                    v-model="profileCode"
                    @change="applyFilters"
                    class="px-3.5 py-2 text-xs bg-slate-50 border border-slate-200 rounded-full text-slate-700 font-semibold"
                >
                    <option value="ALL">Semua Profil Aktivitas ({{ profiles.length }})</option>
                    <option v-for="p in profiles" :key="p.code" :value="p.code">
                        {{ p.name }}
                    </option>
                </select>
                <button
                    type="button"
                    @click="applyFilters"
                    class="px-4 py-2 text-xs font-bold rounded-full bg-[#163D64] text-white hover:bg-[#0876CD]"
                >
                    Terapkan
                </button>
            </div>

            <div class="flex flex-wrap gap-1.5">
                <button
                    v-for="st in statusOptions"
                    :key="st"
                    type="button"
                    @click="status = st; applyFilters();"
                    class="px-3 py-1 rounded-full text-[11px] font-semibold transition"
                    :class="status === st ? 'bg-[#163D64] text-white' : 'bg-slate-100 text-slate-600 hover:bg-slate-200'"
                >
                    {{ st }}
                </button>
            </div>
        </div>

        <!-- Orders Table -->
        <div class="bg-white border border-slate-200 rounded-2xl overflow-hidden">
            <div class="overflow-x-auto">
                <table class="w-full text-left text-xs">
                    <thead class="bg-slate-50 border-b border-slate-200 text-[11px] font-bold uppercase text-slate-500">
                        <tr>
                            <th class="px-5 py-3.5">Nomor {{ vocab.movement_label || "Order" }}</th>
                            <th class="px-5 py-3.5">Profil Aktivitas</th>
                            <th class="px-5 py-3.5">{{ vocab.origin_label || "Asal" }} → {{ vocab.destination_label || "Tujuan" }}</th>
                            <th class="px-5 py-3.5">{{ vocab.custodian_label || "Kustodi" }}</th>
                            <th class="px-5 py-3.5">4 Dimensi Status</th>
                            <th class="px-5 py-3.5 text-right">Detail</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100">
                        <tr v-for="ord in orders.data" :key="ord.id" class="hover:bg-slate-50/70">
                            <td class="px-5 py-4">
                                <Link :href="`/admin/movements/${ord.id}`" class="font-bold text-[#163D64] hover:underline">
                                    {{ ord.movement_number }}
                                </Link>
                                <div class="text-[11px] text-slate-400">
                                    {{ ord.source_doc_type || "DOC" }}: {{ ord.source_doc_number || "-" }}
                                </div>
                            </td>
                            <td class="px-5 py-4">
                                <div class="font-semibold text-slate-800">{{ ord.profile?.name }}</div>
                                <div class="text-[10px] text-slate-400">{{ ord.profile?.cluster_code }}</div>
                            </td>
                            <td class="px-5 py-4 text-slate-700">
                                <div>{{ ord.origin_label }}</div>
                                <div class="text-slate-400">→ {{ ord.destination_label }}</div>
                            </td>
                            <td class="px-5 py-4 font-medium text-slate-700">
                                {{ ord.current_custodian_name || "-" }}
                            </td>
                            <td class="px-5 py-4">
                                <div class="flex flex-wrap gap-1">
                                    <span class="px-2 py-0.5 rounded-full text-[10px] font-bold bg-[#E7F2FF] text-[#163D64] whitespace-nowrap">
                                        Lifecycle: {{ ord.lifecycle_status }}
                                    </span>
                                    <span class="px-2 py-0.5 rounded-full text-[10px] font-semibold bg-slate-100 text-slate-600 whitespace-nowrap">
                                        Transport: {{ ord.transport_status }}
                                    </span>
                                    <span
                                        v-if="ord.condition_status !== 'NORMAL'"
                                        class="px-2 py-0.5 rounded-full text-[10px] font-bold bg-rose-100 text-rose-700 whitespace-nowrap"
                                    >
                                        Kondisi: {{ ord.condition_status }}
                                    </span>
                                    <span
                                        v-if="ord.resolution_status === 'DISCREPANCY'"
                                        class="px-2 py-0.5 rounded-full text-[10px] font-bold bg-amber-100 text-amber-800 whitespace-nowrap"
                                    >
                                        Resolusi: {{ ord.resolution_status }}
                                    </span>
                                </div>
                            </td>
                            <td class="px-5 py-4 text-right whitespace-nowrap">
                                <Link
                                    :href="`/admin/movements/${ord.id}`"
                                    class="inline-flex items-center whitespace-nowrap px-3.5 py-1.5 rounded-full text-[11px] font-bold bg-[#163D64] text-white hover:bg-[#0876CD] transition"
                                >
                                    Buka Workspace
                                </Link>
                            </td>
                        </tr>
                        <tr v-if="!orders.data || orders.data.length === 0">
                            <td colspan="6" class="px-5 py-12 text-center text-slate-400">
                                Belum ada data {{ vocab.movement_label || "order perpindahan" }}.
                            </td>
                        </tr>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</template>
