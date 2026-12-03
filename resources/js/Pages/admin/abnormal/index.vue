<script>
import AppLayout from '@/layouts/apps.vue';
export default {
    layout: AppLayout
}
</script>
<script setup>
import { ref, computed } from 'vue';
import { Head } from '@inertiajs/inertia-vue3';

const props = defineProps({
    title: String,
    incidents: Array,
    stats: Object,
    filters: Object
});

const search = ref(props.filters?.search || '');
const filterSeverity = ref('ALL');
const filterStatus = ref('ALL');

const filteredIncidents = computed(() => {
    let list = props.incidents || [];
    if (search.value) {
        const q = search.value.toLowerCase();
        list = list.filter(i => 
            i.incident_no.toLowerCase().includes(q) ||
            i.shipment_no.toLowerCase().includes(q) ||
            i.driver_name.toLowerCase().includes(q) ||
            i.nopol.toLowerCase().includes(q) ||
            i.incident_type.toLowerCase().includes(q) ||
            i.location.toLowerCase().includes(q)
        );
    }
    if (filterSeverity.value !== 'ALL') {
        list = list.filter(i => i.severity === filterSeverity.value);
    }
    if (filterStatus.value !== 'ALL') {
        list = list.filter(i => i.status === filterStatus.value);
    }
    return list;
});
</script>

<template>
    <Head title="Informasi Abnormal Perjalanan - BSP Track" />
    <div class="space-y-6">
        <div class="flex flex-col md:flex-row md:items-center justify-between gap-4 bg-white p-5 rounded-2xl border border-slate-200 shadow-sm">
            <div>
                <div class="flex items-center gap-2">
                    <span class="px-2.5 py-0.5 rounded-full text-xs font-bold bg-rose-100 text-rose-700">BSP Track</span>
                    <span class="text-xs text-slate-400">•</span>
                    <span class="text-xs font-semibold text-slate-500">Incident & Hazard Center</span>
                </div>
                <h1 class="text-2xl font-black text-slate-900 mt-1">Informasi Abnormal Perjalanan</h1>
                <p class="text-xs text-slate-500 mt-0.5">Pusat kendali insiden jalan raya: ban pecah, delay kemacetan, deviasi rute geofence, dan tindakan korektif cepat.</p>
            </div>
            <button class="px-4 py-2 bg-rose-600 hover:bg-rose-700 text-white text-xs font-bold rounded-xl shadow-sm transition-colors flex items-center gap-2">
                <svg class="w-4 h-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M10.29 3.86L1.82 18a2 2 0 0 0 1.71 3h16.94a2 2 0 0 0 1.71-3L13.71 3.86a2 2 0 0 0-3.42 0z"/><line x1="12" y1="9" x2="12" y2="13"/><line x1="12" y1="17" x2="12.01" y2="17"/></svg>
                Buat Laporan Insiden
            </button>
        </div>

        <!-- Metric Stat Cards -->
        <div class="grid grid-cols-2 sm:grid-cols-4 gap-4">
            <div class="bg-white p-4 rounded-2xl border border-slate-200 shadow-xs">
                <span class="text-xs font-medium text-slate-400">Total Kejadian Tercatat</span>
                <div class="text-2xl font-black text-slate-900 mt-1">{{ stats?.total || 0 }} Kasus</div>
            </div>
            <div class="bg-white p-4 rounded-2xl border border-slate-200 shadow-xs">
                <span class="text-xs font-medium text-slate-400">Dalam Investigasi</span>
                <div class="text-2xl font-black text-amber-600 mt-1">{{ stats?.investigating || 0 }} Kasus</div>
            </div>
            <div class="bg-white p-4 rounded-2xl border border-slate-200 shadow-xs">
                <span class="text-xs font-medium text-slate-400">Sedang Ditangani</span>
                <div class="text-2xl font-black text-blue-600 mt-1">{{ stats?.handling || 0 }} Kasus</div>
            </div>
            <div class="bg-white p-4 rounded-2xl border border-slate-200 shadow-xs">
                <span class="text-xs font-medium text-slate-400">Berhasil Diselesaikan</span>
                <div class="text-2xl font-black text-emerald-600 mt-1">{{ stats?.resolved || 0 }} Kasus</div>
            </div>
        </div>

        <div class="bg-white p-4 rounded-2xl border border-slate-200 shadow-xs flex flex-col sm:flex-row items-center justify-between gap-3">
            <div class="relative w-full sm:w-80">
                <input v-model="search" type="text" placeholder="Cari insiden, no manifest, driver, lokasi..."
                    class="w-full pl-9 pr-4 py-2 bg-slate-50 border border-slate-200 rounded-xl text-xs focus:ring-2 focus:ring-blue-500 focus:bg-white transition-all outline-none" />
                <svg class="w-4 h-4 text-slate-400 absolute left-3 top-2.5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><circle cx="11" cy="11" r="8"/><path d="m21 21-4.35-4.35"/></svg>
            </div>
            <div class="flex items-center gap-2 w-full sm:w-auto">
                <select v-model="filterSeverity" class="px-3 py-2 bg-slate-50 border border-slate-200 rounded-xl text-xs font-semibold outline-none">
                    <option value="ALL">Semua Urgensi</option>
                    <option value="Critical">Critical</option>
                    <option value="High">High</option>
                    <option value="Medium">Medium</option>
                    <option value="Low">Low</option>
                </select>
                <select v-model="filterStatus" class="px-3 py-2 bg-slate-50 border border-slate-200 rounded-xl text-xs font-semibold outline-none">
                    <option value="ALL">Semua Status</option>
                    <option value="Investigasi">Investigasi</option>
                    <option value="Tertangani">Tertangani</option>
                    <option value="Selesai">Selesai</option>
                </select>
            </div>
        </div>

        <div class="space-y-3">
            <div v-for="inc in filteredIncidents" :key="inc.id" class="bg-white p-5 rounded-2xl border border-slate-200 shadow-xs hover:border-slate-300 transition-all">
                <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-2 border-b border-slate-100 pb-3 mb-3">
                    <div class="flex items-center gap-2 flex-wrap">
                        <span class="font-mono font-bold text-xs text-rose-600 bg-rose-50 px-2.5 py-1 rounded-md border border-rose-200">
                            {{ inc.incident_no }}
                        </span>
                        <span class="font-mono text-xs font-semibold text-slate-500">Resi: {{ inc.shipment_no }}</span>
                        <span class="px-2 py-0.5 rounded text-[10px] font-extrabold uppercase"
                            :class="{
                                'bg-rose-100 text-rose-700': inc.severity === 'Critical' || inc.severity === 'High',
                                'bg-amber-100 text-amber-700': inc.severity === 'Medium',
                                'bg-blue-100 text-blue-700': inc.severity === 'Low'
                            }">
                            Tingkat: {{ inc.severity }}
                        </span>
                    </div>
                    <div class="flex items-center gap-3">
                        <span class="text-xs text-slate-400 font-mono">{{ inc.reported_at }}</span>
                        <span class="px-2.5 py-0.5 rounded-full text-xs font-bold"
                            :class="{
                                'bg-amber-100 text-amber-700': inc.status === 'Investigasi',
                                'bg-blue-100 text-blue-700': inc.status === 'Tertangani',
                                'bg-emerald-100 text-emerald-700': inc.status === 'Selesai'
                            }">
                            {{ inc.status }}
                        </span>
                    </div>
                </div>

                <div class="grid grid-cols-1 md:grid-cols-3 gap-4">
                    <div class="md:col-span-2 space-y-2">
                        <div class="text-sm font-black text-slate-900 flex items-center gap-2">
                            ⚠️ {{ inc.incident_type }}
                        </div>
                        <p class="text-xs text-slate-600">{{ inc.description }}</p>
                        <div v-if="inc.action_taken" class="p-3 bg-slate-50 rounded-xl border border-slate-100 text-xs text-slate-700">
                            <span class="font-bold text-slate-900">Tindakan Dispatcher:</span> {{ inc.action_taken }}
                        </div>
                    </div>
                    <div class="bg-slate-50 p-3.5 rounded-xl border border-slate-100 text-xs space-y-1.5 font-medium">
                        <div class="text-slate-500 text-[11px] font-bold uppercase tracking-wider">Unit & Driver</div>
                        <div class="flex justify-between"><span class="text-slate-400">Driver:</span> <span class="font-bold text-slate-800">{{ inc.driver_name }}</span></div>
                        <div class="flex justify-between"><span class="text-slate-400">Nopol:</span> <span class="font-mono font-bold text-slate-800">{{ inc.nopol }}</span></div>
                        <div class="flex justify-between"><span class="text-slate-400">Lokasi:</span> <span class="font-semibold text-slate-700 text-right">{{ inc.location }}</span></div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</template>

