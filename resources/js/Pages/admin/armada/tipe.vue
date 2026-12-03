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
    types: Array
});
</script>

<template>
    <Head title="Tipe Armada - BSP Track" />
    <div class="space-y-6">
        <div class="bg-white p-5 rounded-2xl border border-slate-200 shadow-sm flex flex-col md:flex-row md:items-center justify-between gap-4">
            <div>
                <div class="flex items-center gap-2">
                    <span class="px-2.5 py-0.5 rounded-full text-xs font-bold bg-blue-100 text-blue-700">BSP Track</span>
                    <span class="text-xs text-slate-400">•</span>
                    <span class="text-xs font-semibold text-slate-500">Fleet Specifications</span>
                </div>
                <h1 class="text-2xl font-black text-slate-900 mt-1">Tipe & Konfigurasi Armada</h1>
                <p class="text-xs text-slate-500 mt-0.5">Ringkasan kapasitas muatan dan distribusi unit armada berdasarkan klasifikasi bodi.</p>
            </div>
            <Link href="/admin/armada" class="px-4 py-2 bg-slate-100 hover:bg-slate-200 text-slate-700 text-xs font-bold rounded-xl transition-colors">
                ← Kembali ke Daftar Armada
            </Link>
        </div>

        <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-4 gap-4">
            <div v-for="t in types" :key="t.type" class="bg-white p-5 rounded-2xl border border-slate-200 shadow-xs hover:border-blue-300 transition-all">
                <div class="flex items-center justify-between mb-3">
                    <span class="px-3 py-1 rounded-lg text-xs font-extrabold bg-blue-50 text-blue-700 border border-blue-200 uppercase">
                        {{ t.type }}
                    </span>
                    <span class="text-xs font-bold text-slate-400">{{ t.variant_count }} Varian</span>
                </div>
                <div class="text-3xl font-black text-slate-900">{{ t.total_units }} <span class="text-sm font-semibold text-slate-500">Unit</span></div>
                <div class="mt-4 pt-3 border-t border-slate-100 flex items-center justify-between text-xs text-slate-500">
                    <span>Rata-rata Muatan:</span>
                    <span class="font-bold text-slate-800">{{ Number(t.avg_capacity).toFixed(1) }} Ton</span>
                </div>
            </div>
        </div>
    </div>
</template>

