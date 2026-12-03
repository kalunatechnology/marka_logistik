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
    mobils: Array
});
</script>

<template>
    <Head title="Jadwal Servis Mobil - BSP Track" />
    <div class="space-y-6">
        <div class="bg-white p-5 rounded-2xl border border-slate-200 shadow-sm flex flex-col md:flex-row md:items-center justify-between gap-4">
            <div>
                <div class="flex items-center gap-2">
                    <span class="px-2.5 py-0.5 rounded-full text-xs font-bold bg-blue-100 text-blue-700">BSP Track</span>
                    <span class="text-xs text-slate-400">•</span>
                    <span class="text-xs font-semibold text-slate-500">Maintenance & Repair</span>
                </div>
                <h1 class="text-2xl font-black text-slate-900 mt-1">Jadwal & Riwayat Perawatan Unit</h1>
                <p class="text-xs text-slate-500 mt-0.5">Pantau jadwal servis berkala, ganti oli, dan pemeliharaan ban armada secara preventif.</p>
            </div>
            <Link href="/admin/mobil" class="px-4 py-2 bg-slate-100 hover:bg-slate-200 text-slate-700 text-xs font-bold rounded-xl transition-colors">
                ← Kembali ke Data Mobil
            </Link>
        </div>

        <div class="bg-white rounded-2xl border border-slate-200 shadow-xs overflow-hidden">
            <div class="overflow-x-auto">
                <table class="w-full text-left text-xs">
                    <thead class="bg-slate-50/80 text-slate-500 font-bold border-b border-slate-200 uppercase tracking-wider">
                        <tr>
                            <th class="py-3.5 px-4">No. Polisi</th>
                            <th class="py-3.5 px-4">Merk Truk</th>
                            <th class="py-3.5 px-4">Odometer</th>
                            <th class="py-3.5 px-4">Servis Terakhir</th>
                            <th class="py-3.5 px-4">Jadwal Servis Berikutnya</th>
                            <th class="py-3.5 px-4">Lokasi Pool</th>
                            <th class="py-3.5 px-4">Status Unit</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100 text-slate-700 font-medium">
                        <tr v-for="m in mobils" :key="m.id" class="hover:bg-slate-50/60 transition-colors">
                            <td class="py-3.5 px-4 font-mono font-bold text-slate-900">{{ m.nopol }}</td>
                            <td class="py-3.5 px-4 font-semibold text-slate-800">{{ m.merk }}</td>
                            <td class="py-3.5 px-4 font-mono">{{ Number(m.odometer_km).toLocaleString('id-ID') }} km</td>
                            <td class="py-3.5 px-4 font-mono text-slate-500">{{ m.last_service_date || '-' }}</td>
                            <td class="py-3.5 px-4 font-mono font-bold text-blue-600">{{ m.next_service_date || '-' }}</td>
                            <td class="py-3.5 px-4">{{ m.lokasi_pool }}</td>
                            <td class="py-3.5 px-4">
                                <span class="px-2.5 py-0.5 rounded-full text-xs font-bold"
                                    :class="m.status === 'Servis Rutin' ? 'bg-amber-100 text-amber-700' : 'bg-emerald-100 text-emerald-700'">
                                    {{ m.status }}
                                </span>
                            </td>
                        </tr>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</template>

