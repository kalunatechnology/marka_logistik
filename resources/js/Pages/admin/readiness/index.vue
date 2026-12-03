<script>
import AppLayout from '@/layouts/apps.vue';
export default {
    layout: AppLayout
}
</script>
<script setup>
import { ref, computed } from 'vue';
import { Head, Link } from '@inertiajs/inertia-vue3';

const props = defineProps({
    title: String,
    checks: Array,
    stats: Object,
    filters: Object
});

const search = ref(props.filters?.search || '');
const filterStatus = ref('ALL');

const filteredChecks = computed(() => {
    let list = props.checks || [];
    if (search.value) {
        const q = search.value.toLowerCase();
        list = list.filter(c => 
            c.check_no.toLowerCase().includes(q) ||
            c.nopol.toLowerCase().includes(q) ||
            c.driver_name.toLowerCase().includes(q) ||
            c.pool_name.toLowerCase().includes(q)
        );
    }
    if (filterStatus.value !== 'ALL') {
        list = list.filter(c => c.status === filterStatus.value);
    }
    return list;
});
</script>

<template>
    <Head title="Checklist Kesiapan Armada - BSP Track" />
    <div class="space-y-6">
        <div class="flex flex-col md:flex-row md:items-center justify-between gap-4 bg-white p-5 rounded-2xl border border-slate-200 shadow-sm">
            <div>
                <div class="flex items-center gap-2">
                    <span class="px-2.5 py-0.5 rounded-full text-xs font-bold bg-emerald-100 text-emerald-700">BSP Track</span>
                    <span class="text-xs text-slate-400">•</span>
                    <span class="text-xs font-semibold text-slate-500">Fleet Safety & Compliance</span>
                </div>
                <h1 class="text-2xl font-black text-slate-900 mt-1">Checklist Inspeksi Kesiapan Armada</h1>
                <p class="text-xs text-slate-500 mt-0.5">Pemeriksaan pre-trip: fungsi rem, kondisi ban, kelistrikan lampu, oli mesin, dan kelengkapan dokumen STNK/KIR.</p>
            </div>
            <div class="flex items-center gap-3">
                <Link href="/admin/readiness/status" class="px-4 py-2 bg-slate-100 hover:bg-slate-200 text-slate-700 text-xs font-bold rounded-xl transition-colors">
                    Lihat Status Kesiapan
                </Link>
                <button class="px-4 py-2 bg-emerald-600 hover:bg-emerald-700 text-white text-xs font-bold rounded-xl shadow-sm transition-colors flex items-center gap-2">
                    <svg class="w-4 h-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><polyline points="20 6 9 17 4 12"/></svg>
                    Input Inspeksi Pre-Trip
                </button>
            </div>
        </div>

        <!-- Metric Stat Cards -->
        <div class="grid grid-cols-2 sm:grid-cols-4 gap-4">
            <div class="bg-white p-4 rounded-2xl border border-slate-200 shadow-xs">
                <span class="text-xs font-medium text-slate-400">Total Inspeksi Dilakukan</span>
                <div class="text-2xl font-black text-slate-900 mt-1">{{ stats?.total || 0 }} Unit</div>
            </div>
            <div class="bg-white p-4 rounded-2xl border border-slate-200 shadow-xs">
                <span class="text-xs font-medium text-slate-400">Lolos Uji (PASS)</span>
                <div class="text-2xl font-black text-emerald-600 mt-1">{{ stats?.pass || 0 }} Unit</div>
            </div>
            <div class="bg-white p-4 rounded-2xl border border-slate-200 shadow-xs">
                <span class="text-xs font-medium text-slate-400">Peringatan (WARNING)</span>
                <div class="text-2xl font-black text-amber-600 mt-1">{{ stats?.warning || 0 }} Unit</div>
            </div>
            <div class="bg-white p-4 rounded-2xl border border-slate-200 shadow-xs">
                <span class="text-xs font-medium text-slate-400">Gagal / Ditahan (FAIL)</span>
                <div class="text-2xl font-black text-rose-600 mt-1">{{ stats?.fail || 0 }} Unit</div>
            </div>
        </div>

        <div class="bg-white rounded-2xl border border-slate-200 shadow-xs overflow-hidden">
            <div class="overflow-x-auto">
                <table class="w-full text-left text-xs">
                    <thead class="bg-slate-50/80 text-slate-500 font-bold border-b border-slate-200 uppercase tracking-wider">
                        <tr>
                            <th class="py-3.5 px-4">No. Checklist</th>
                            <th class="py-3.5 px-4">No. Polisi</th>
                            <th class="py-3.5 px-4">Driver</th>
                            <th class="py-3.5 px-4">Pool Inspeksi</th>
                            <th class="py-3.5 px-4">Tanggal Cek</th>
                            <th class="py-3.5 px-4">Rem / Ban / Oli</th>
                            <th class="py-3.5 px-4">Dokumen</th>
                            <th class="py-3.5 px-4">Hasil Kesiapan</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100 text-slate-700 font-medium">
                        <tr v-for="c in filteredChecks" :key="c.id" class="hover:bg-slate-50/60 transition-colors">
                            <td class="py-3.5 px-4 font-mono font-bold text-blue-600">{{ c.check_no }}</td>
                            <td class="py-3.5 px-4 font-mono font-extrabold text-slate-900">{{ c.nopol }}</td>
                            <td class="py-3.5 px-4 font-bold text-slate-800">{{ c.driver_name }}</td>
                            <td class="py-3.5 px-4 text-slate-600">{{ c.pool_name }}</td>
                            <td class="py-3.5 px-4 font-mono text-slate-500">{{ c.check_date }}</td>
                            <td class="py-3.5 px-4 text-[11px]">
                                <span class="px-1.5 py-0.5 rounded bg-emerald-50 text-emerald-700 font-semibold mr-1">Rem: {{ c.brake_check }}</span>
                                <span class="px-1.5 py-0.5 rounded bg-blue-50 text-blue-700 font-semibold mr-1">Ban: {{ c.tire_check }}</span>
                            </td>
                            <td class="py-3.5 px-4">
                                <span class="px-2 py-0.5 rounded-full text-[11px] font-bold bg-slate-100 text-slate-700">
                                    {{ c.documents_check }}
                                </span>
                            </td>
                            <td class="py-3.5 px-4">
                                <span class="px-2.5 py-1 rounded-lg text-xs font-black tracking-wider"
                                    :class="{
                                        'bg-emerald-100 text-emerald-800 border border-emerald-300': c.status === 'PASS',
                                        'bg-amber-100 text-amber-800 border border-amber-300': c.status === 'WARNING',
                                        'bg-rose-100 text-rose-800 border border-rose-300': c.status === 'FAIL'
                                    }">
                                    {{ c.status }}
                                </span>
                            </td>
                        </tr>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</template>

