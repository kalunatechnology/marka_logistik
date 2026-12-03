<script>
import AppLayout from '@/layouts/apps.vue';
export default {
    layout: AppLayout
}
</script>
<script setup>
import { Head, Link } from '@inertiajs/inertia-vue3';

defineProps({
    title: String,
    summary: Array,
    mobils: Array
});
</script>

<template>
    <Head title="Status Kesiapan Unit - BSP Track" />
    <div class="space-y-6">
        <div class="bg-white p-5 rounded-2xl border border-slate-200 shadow-sm flex flex-col md:flex-row md:items-center justify-between gap-4">
            <div>
                <div class="flex items-center gap-2">
                    <span class="px-2.5 py-0.5 rounded-full text-xs font-bold bg-emerald-100 text-emerald-700">BSP Track</span>
                    <span class="text-xs text-slate-400">•</span>
                    <span class="text-xs font-semibold text-slate-500">Fleet Readiness</span>
                </div>
                <h1 class="text-2xl font-black text-slate-900 mt-1">Status Kesiapan Operasional Armada</h1>
                <p class="text-xs text-slate-500 mt-0.5">Matriks ketersediaan armada per kategori dan status unit secara real-time di seluruh depo.</p>
            </div>
            <Link href="/admin/readiness" class="px-4 py-2 bg-slate-100 hover:bg-slate-200 text-slate-700 text-xs font-bold rounded-xl transition-colors">
                ← Kembali ke Checklist
            </Link>
        </div>

        <div class="grid grid-cols-1 md:grid-cols-3 gap-4">
            <div v-for="(item, idx) in summary" :key="idx" class="bg-white p-5 rounded-2xl border border-slate-200 shadow-xs">
                <div class="flex items-center justify-between mb-2">
                    <span class="text-xs font-bold text-slate-500 uppercase tracking-wider">{{ item.armada_type }}</span>
                    <span class="px-2 py-0.5 rounded text-[10px] font-extrabold uppercase"
                        :class="item.status === 'Beroperasi' ? 'bg-blue-100 text-blue-700' : (item.status === 'Standby di Pool' ? 'bg-emerald-100 text-emerald-700' : 'bg-amber-100 text-amber-700')">
                        {{ item.status }}
                    </span>
                </div>
                <div class="text-3xl font-black text-slate-900">{{ item.count }} <span class="text-sm font-semibold text-slate-500">Unit</span></div>
            </div>
        </div>
    </div>
</template>

