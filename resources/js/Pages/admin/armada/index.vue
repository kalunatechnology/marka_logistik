<script>
import AppLayout from '@/layouts/apps.vue';
export default {
    layout: AppLayout
}
</script>
<script setup>
import { ref, computed } from 'vue';
import { Head } from '@inertiajs/inertia-vue3';
import { Inertia } from '@inertiajs/inertia';

const props = defineProps({
    title: String,
    armadas: Array,
    summary: Object,
    filters: Object
});

const search = ref(props.filters?.search || '');
const filterType = ref('ALL');
const isModalOpen = ref(false);
const isSubmitting = ref(false);

const form = ref({
    name: '',
    type: 'Wingbox',
    capacity_ton: 20,
    total_units: 5,
    description: ''
});

const openModal = () => {
    form.value = {
        name: '',
        type: 'Wingbox',
        capacity_ton: 20,
        total_units: 5,
        description: ''
    };
    isModalOpen.value = true;
};

const closeModal = () => {
    isModalOpen.value = false;
};

const submitForm = () => {
    isSubmitting.value = true;
    Inertia.post(route('armada.store'), form.value, {
        onSuccess: () => {
            isModalOpen.value = false;
            isSubmitting.value = false;
        },
        onError: () => {
            isSubmitting.value = false;
        }
    });
};

const deleteArmada = (id, name) => {
    if (confirm(`Apakah Anda yakin ingin menghapus armada "${name}"?`)) {
        Inertia.delete(route('armada.destroy', id));
    }
};

const filteredArmadas = computed(() => {
    let list = props.armadas || [];
    if (search.value) {
        const q = search.value.toLowerCase();
        list = list.filter(a => a.name.toLowerCase().includes(q) || a.code.toLowerCase().includes(q) || a.type.toLowerCase().includes(q));
    }
    if (filterType.value !== 'ALL') {
        list = list.filter(a => a.type === filterType.value);
    }
    return list;
});
</script>

<template>
    <Head title="Daftar Armada - BSP Track" />
    <div class="space-y-6">
        <!-- Page Header -->
        <div class="flex flex-col md:flex-row md:items-center justify-between gap-4 bg-white p-5 rounded-2xl border border-slate-200 shadow-sm">
            <div>
                <div class="flex items-center gap-2">
                    <span class="px-2.5 py-0.5 rounded-full text-xs font-bold bg-blue-100 text-blue-700">BSP Track</span>
                    <span class="text-xs text-slate-400">•</span>
                    <span class="text-xs font-semibold text-slate-500">Fleet Management</span>
                </div>
                <h1 class="text-2xl font-black text-slate-900 mt-1">Daftar Armada Logistik</h1>
                <p class="text-xs text-slate-500 mt-0.5">Klasifikasi armada truk, kapasitas tonase muatan, dan jumlah unit aktif.</p>
            </div>
            <div class="flex items-center gap-3">
                <button @click="openModal" class="px-4 py-2 bg-blue-600 hover:bg-blue-700 text-white text-xs font-bold rounded-xl shadow-sm transition-colors flex items-center gap-2">
                    <svg class="w-4 h-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M12 5v14M5 12h14"/></svg>
                    Tambah Armada Baru
                </button>
            </div>
        </div>

        <!-- Metric Stat Cards -->
        <div class="grid grid-cols-1 sm:grid-cols-3 gap-4">
            <div class="bg-white p-5 rounded-2xl border border-slate-200 shadow-xs flex items-center justify-between">
                <div>
                    <span class="text-xs font-medium text-slate-400">Total Kategori Armada</span>
                    <div class="text-2xl font-black text-slate-900 mt-1">{{ summary?.total_types || 0 }} Tipe</div>
                </div>
                <div class="w-12 h-12 rounded-xl bg-blue-50 text-blue-600 flex items-center justify-center font-bold">
                    🚚
                </div>
            </div>
            <div class="bg-white p-5 rounded-2xl border border-slate-200 shadow-xs flex items-center justify-between">
                <div>
                    <span class="text-xs font-medium text-slate-400">Total Unit Siap Operasi</span>
                    <div class="text-2xl font-black text-emerald-600 mt-1">{{ summary?.total_units || 0 }} Unit</div>
                </div>
                <div class="w-12 h-12 rounded-xl bg-emerald-50 text-emerald-600 flex items-center justify-center font-bold">
                    ✓
                </div>
            </div>
            <div class="bg-white p-5 rounded-2xl border border-slate-200 shadow-xs flex items-center justify-between">
                <div>
                    <span class="text-xs font-medium text-slate-400">Armada Berstatus Aktif</span>
                    <div class="text-2xl font-black text-blue-600 mt-1">{{ summary?.active_types || 0 }} Kategori</div>
                </div>
                <div class="w-12 h-12 rounded-xl bg-indigo-50 text-indigo-600 flex items-center justify-center font-bold">
                    ⚙
                </div>
            </div>
        </div>

        <!-- Filters & Search -->
        <div class="bg-white p-4 rounded-2xl border border-slate-200 shadow-xs flex flex-col sm:flex-row items-center justify-between gap-3">
            <div class="relative w-full sm:w-80">
                <input v-model="search" type="text" placeholder="Cari kode atau nama armada..."
                    class="w-full pl-9 pr-4 py-2 bg-slate-50 border border-slate-200 rounded-xl text-xs focus:ring-2 focus:ring-blue-500 focus:bg-white transition-all outline-none" />
                <svg class="w-4 h-4 text-slate-400 absolute left-3 top-2.5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><circle cx="11" cy="11" r="8"/><path d="m21 21-4.35-4.35"/></svg>
            </div>
            <div class="flex items-center gap-2 w-full sm:w-auto">
                <span class="text-xs text-slate-500 font-medium">Tipe:</span>
                <select v-model="filterType" class="px-3 py-2 bg-slate-50 border border-slate-200 rounded-xl text-xs font-semibold outline-none">
                    <option value="ALL">Semua Tipe</option>
                    <option value="Wingbox">Wingbox</option>
                    <option value="Trailer">Trailer</option>
                    <option value="Tronton">Tronton</option>
                    <option value="Fuso">Fuso</option>
                    <option value="CDD">CDD</option>
                    <option value="CDE">CDE</option>
                    <option value="Reefer">Reefer Cold Chain</option>
                    <option value="Van">Blind Van</option>
                </select>
            </div>
        </div>

        <!-- Table Card -->
        <div class="bg-white rounded-2xl border border-slate-200 shadow-xs overflow-hidden">
            <div class="overflow-x-auto">
                <table class="w-full text-left text-xs">
                    <thead class="bg-slate-50/80 text-slate-500 font-bold border-b border-slate-200 uppercase tracking-wider">
                        <tr>
                            <th class="py-3.5 px-4">Kode</th>
                            <th class="py-3.5 px-4">Nama Armada</th>
                            <th class="py-3.5 px-4">Tipe Truk</th>
                            <th class="py-3.5 px-4">Kapasitas (Ton)</th>
                            <th class="py-3.5 px-4">Jumlah Unit</th>
                            <th class="py-3.5 px-4">Status</th>
                            <th class="py-3.5 px-4">Keterangan</th>
                            <th class="py-3.5 px-4 text-center">Aksi</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100 text-slate-700 font-medium">
                        <tr v-for="armada in filteredArmadas" :key="armada.id" class="hover:bg-slate-50/60 transition-colors">
                            <td class="py-3.5 px-4 font-mono font-bold text-blue-600">{{ armada.code }}</td>
                            <td class="py-3.5 px-4 font-semibold text-slate-900">{{ armada.name }}</td>
                            <td class="py-3.5 px-4">
                                <span class="px-2 py-0.5 rounded-md text-[11px] font-bold bg-slate-100 text-slate-700 border border-slate-200">
                                    {{ armada.type }}
                                </span>
                            </td>
                            <td class="py-3.5 px-4 font-bold text-slate-900">{{ armada.capacity_ton }} Ton</td>
                            <td class="py-3.5 px-4">
                                <span class="px-2.5 py-0.5 rounded-full text-xs font-extrabold bg-blue-50 text-blue-700">
                                    {{ armada.total_units }} Unit
                                </span>
                            </td>
                            <td class="py-3.5 px-4">
                                <span class="inline-flex items-center gap-1.5 px-2.5 py-0.5 rounded-full text-xs font-bold bg-emerald-100 text-emerald-700">
                                    <span class="w-1.5 h-1.5 rounded-full bg-emerald-500"></span>
                                    {{ armada.status }}
                                </span>
                            </td>
                            <td class="py-3.5 px-4 text-slate-500 max-w-xs truncate">{{ armada.description }}</td>
                            <td class="py-3.5 px-4 text-center">
                                <button @click="deleteArmada(armada.id, armada.name)" class="text-rose-600 hover:text-rose-800 p-1 rounded-lg hover:bg-rose-50 transition-colors text-xs font-bold">
                                    Hapus
                                </button>
                            </td>
                        </tr>
                        <tr v-if="filteredArmadas.length === 0">
                            <td colspan="8" class="py-8 text-center text-slate-400">Tidak ada data armada yang sesuai.</td>
                        </tr>
                    </tbody>
                </table>
            </div>
        </div>

        <!-- Modal Tambah Armada -->
        <div v-if="isModalOpen" class="fixed inset-0 z-50 flex items-center justify-center p-4 bg-slate-900/50 backdrop-blur-xs">
            <div class="bg-white rounded-2xl max-w-lg w-full p-6 shadow-2xl border border-slate-200 animate-in fade-in zoom-in-95 duration-150">
                <div class="flex items-center justify-between pb-3 border-b border-slate-100 mb-4">
                    <h3 class="text-lg font-black text-slate-900">Tambah Armada Baru</h3>
                    <button @click="closeModal" class="text-slate-400 hover:text-slate-600">✕</button>
                </div>
                <form @submit.prevent="submitForm" class="space-y-4">
                    <div>
                        <label class="block text-xs font-bold text-slate-700 mb-1">Nama Armada / Model</label>
                        <input v-model="form.name" type="text" required placeholder="Contoh: Hino Ranger 500 Wingbox"
                            class="w-full px-3 py-2 bg-slate-50 border border-slate-200 rounded-xl text-xs outline-none focus:ring-2 focus:ring-blue-500 focus:bg-white" />
                    </div>
                    <div class="grid grid-cols-2 gap-3">
                        <div>
                            <label class="block text-xs font-bold text-slate-700 mb-1">Tipe Kendaraan</label>
                            <select v-model="form.type" class="w-full px-3 py-2 bg-slate-50 border border-slate-200 rounded-xl text-xs outline-none focus:ring-2 focus:ring-blue-500">
                                <option value="Wingbox">Wingbox</option>
                                <option value="Trailer">Trailer</option>
                                <option value="Tronton">Tronton</option>
                                <option value="Fuso">Fuso</option>
                                <option value="CDD">CDD</option>
                                <option value="CDE">CDE</option>
                                <option value="Reefer">Reefer Cold Chain</option>
                                <option value="Van">Blind Van</option>
                            </select>
                        </div>
                        <div>
                            <label class="block text-xs font-bold text-slate-700 mb-1">Kapasitas (Ton)</label>
                            <input v-model.number="form.capacity_ton" type="number" step="0.5" required
                                class="w-full px-3 py-2 bg-slate-50 border border-slate-200 rounded-xl text-xs outline-none focus:ring-2 focus:ring-blue-500 focus:bg-white" />
                        </div>
                    </div>
                    <div>
                        <label class="block text-xs font-bold text-slate-700 mb-1">Jumlah Unit Tersedia</label>
                        <input v-model.number="form.total_units" type="number" required
                            class="w-full px-3 py-2 bg-slate-50 border border-slate-200 rounded-xl text-xs outline-none focus:ring-2 focus:ring-blue-500 focus:bg-white" />
                    </div>
                    <div>
                        <label class="block text-xs font-bold text-slate-700 mb-1">Keterangan / Spesifikasi Khusus</label>
                        <textarea v-model="form.description" rows="2" placeholder="Contoh: Standar kargo FMCG, hidrolik otomatis..."
                            class="w-full px-3 py-2 bg-slate-50 border border-slate-200 rounded-xl text-xs outline-none focus:ring-2 focus:ring-blue-500 focus:bg-white"></textarea>
                    </div>
                    <div class="flex justify-end gap-2 pt-3 border-t border-slate-100">
                        <button type="button" @click="closeModal" class="px-4 py-2 bg-slate-100 hover:bg-slate-200 text-slate-700 text-xs font-bold rounded-xl">Batal</button>
                        <button type="submit" :disabled="isSubmitting" class="px-5 py-2 bg-blue-600 hover:bg-blue-700 text-white text-xs font-bold rounded-xl shadow-xs disabled:opacity-50">
                            {{ isSubmitting ? 'Menyimpan...' : 'Simpan Armada' }}
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </div>
</template>

