<script>
import AppLayout from '@/layouts/apps.vue';
export default {
    layout: AppLayout
}
</script>
<script setup>
import { ref, computed, reactive } from 'vue';
import { Head } from '@inertiajs/inertia-vue3';
import { Inertia } from '@inertiajs/inertia';

const props = defineProps({
    title: String,
    pools: Array,
    stats: Object,
    filters: Object
});

const search = ref(props.filters?.search || '');
const isModalOpen = ref(false);
const isSubmitting = ref(false);

const form = reactive({
    name: '',
    code: '',
    city: '',
    address: '',
    capacity_units: 30,
    current_units: 0,
    pic_name: '',
    pic_phone: '',
    coordinates: ''
});

const resetForm = () => {
    form.name = '';
    form.code = '';
    form.city = '';
    form.address = '';
    form.capacity_units = 30;
    form.current_units = 0;
    form.pic_name = '';
    form.pic_phone = '';
    form.coordinates = '';
};

const submitForm = () => {
    if (!form.name || !form.city || !form.address || !form.pic_name || !form.pic_phone) {
        alert('Mohon lengkapi Nama Pool, Kota, Alamat, dan Kontak PIC.');
        return;
    }

    isSubmitting.value = true;
    Inertia.post(route('pool.store'), form, {
        onSuccess: () => {
            isModalOpen.value = false;
            resetForm();
        },
        onFinish: () => {
            isSubmitting.value = false;
        }
    });
};

const deletePool = (id, name) => {
    if (confirm(`Apakah Anda yakin ingin menghapus lokasi pool "${name}"?`)) {
        Inertia.delete(route('pool.destroy', id));
    }
};

const filteredPools = computed(() => {
    let list = props.pools || [];
    if (search.value) {
        const q = search.value.toLowerCase();
        list = list.filter(p => p.name.toLowerCase().includes(q) || p.code.toLowerCase().includes(q) || p.city.toLowerCase().includes(q) || p.pic_name.toLowerCase().includes(q));
    }
    return list;
});
</script>

<template>
    <Head title="Data Lokasi Pool - BSP Track" />
    <div class="space-y-6">
        <!-- Header -->
        <div class="flex flex-col md:flex-row md:items-center justify-between gap-4 bg-white p-5 rounded-2xl border border-slate-200 shadow-sm">
            <div>
                <div class="flex items-center gap-2">
                    <span class="px-2.5 py-0.5 rounded-full text-xs font-bold bg-blue-100 text-blue-700">BSP Track</span>
                    <span class="text-xs text-slate-400">•</span>
                    <span class="text-xs font-semibold text-slate-500">Depot & Infrastructure</span>
                </div>
                <h1 class="text-2xl font-black text-slate-900 mt-1">Data Lokasi Pool & Hub Logistik</h1>
                <p class="text-xs text-slate-500 mt-0.5">Jaringan pangkalan armada resmi, kapasitas parkir unit, koordinat GPS, dan PIC operasional.</p>
            </div>
            <button @click="isModalOpen = true"
                type="button"
                class="px-4 py-2.5 bg-blue-600 hover:bg-blue-700 active:scale-95 text-white text-xs font-bold rounded-xl shadow-sm transition-all flex items-center gap-2 cursor-pointer">
                <svg class="w-4 h-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5"><path d="M12 5v14M5 12h14"/></svg>
                Tambah Lokasi Pool Baru
            </button>
        </div>

        <!-- Metric Stat Cards -->
        <div class="grid grid-cols-1 sm:grid-cols-3 gap-4">
            <div class="bg-white p-4 rounded-2xl border border-slate-200 shadow-xs">
                <span class="text-xs font-medium text-slate-400">Total Pool & Hub</span>
                <div class="text-2xl font-black text-slate-900 mt-1">{{ stats?.total_pools || 0 }} Lokasi</div>
            </div>
            <div class="bg-white p-4 rounded-2xl border border-slate-200 shadow-xs">
                <span class="text-xs font-medium text-slate-400">Total Kapasitas Truk</span>
                <div class="text-2xl font-black text-blue-600 mt-1">{{ stats?.total_capacity || 0 }} Unit</div>
            </div>
            <div class="bg-white p-4 rounded-2xl border border-slate-200 shadow-xs">
                <span class="text-xs font-medium text-slate-400">Unit Terparkir Saat Ini</span>
                <div class="text-2xl font-black text-emerald-600 mt-1">{{ stats?.current_units || 0 }} Unit</div>
            </div>
        </div>

        <!-- Search Bar -->
        <div class="bg-white p-4 rounded-2xl border border-slate-200 shadow-xs flex items-center justify-between gap-3">
            <div class="relative w-full sm:w-80">
                <input v-model="search" type="text" placeholder="Cari nama pool, kode, kota, PIC..."
                    class="w-full pl-9 pr-4 py-2 bg-slate-50 border border-slate-200 rounded-xl text-xs focus:ring-2 focus:ring-blue-500 focus:bg-white transition-all outline-none" />
                <svg class="w-4 h-4 text-slate-400 absolute left-3 top-2.5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><circle cx="11" cy="11" r="8"/><path d="m21 21-4.35-4.35"/></svg>
            </div>
            <span class="text-xs font-bold text-slate-500">Menampilkan {{ filteredPools.length }} lokasi</span>
        </div>

        <!-- Pool Cards Grid -->
        <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-4">
            <div v-for="p in filteredPools" :key="p.id" class="bg-white p-5 rounded-2xl border border-slate-200 shadow-xs hover:border-blue-300 transition-all flex flex-col justify-between group">
                <div>
                    <div class="flex items-center justify-between mb-2">
                        <span class="font-mono text-xs font-bold text-blue-600 bg-blue-50 px-2 py-0.5 rounded border border-blue-200">{{ p.code }}</span>
                        <div class="flex items-center gap-1.5">
                            <span class="px-2 py-0.5 rounded-full text-[10px] font-bold bg-slate-100 text-slate-700">{{ p.city }}</span>
                            <button @click="deletePool(p.id, p.name)"
                                type="button"
                                title="Hapus Lokasi"
                                class="opacity-0 group-hover:opacity-100 p-1 text-slate-400 hover:text-rose-600 transition-opacity">
                                <svg class="w-3.5 h-3.5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><polyline points="3 6 5 6 21 6"></polyline><path d="M19 6v14a2 2 0 0 1-2 2H7a2 2 0 0 1-2-2V6m3 0V4a2 2 0 0 1 2-2h4a2 2 0 0 1 2 2v2"></path></svg>
                            </button>
                        </div>
                    </div>
                    <h3 class="text-base font-extrabold text-slate-900 mt-1">{{ p.name }}</h3>
                    <p class="text-xs text-slate-500 mt-1 leading-relaxed">{{ p.address }}</p>
                </div>

                <div class="mt-4 pt-3 border-t border-slate-100 space-y-2 text-xs">
                    <div class="flex items-center justify-between">
                        <span class="text-slate-400">Kapasitas Depo:</span>
                        <span class="font-bold text-slate-800">{{ p.current_units }} / {{ p.capacity_units }} Unit</span>
                    </div>
                    <div class="w-full bg-slate-100 rounded-full h-2 overflow-hidden">
                        <div class="bg-blue-600 h-2 rounded-full" :style="{ width: Math.min(100, Math.round((p.current_units / p.capacity_units) * 100)) + '%' }"></div>
                    </div>
                    <div class="flex items-center justify-between pt-1">
                        <span class="text-slate-400">PIC Pool:</span>
                        <span class="font-bold text-slate-700">{{ p.pic_name }} ({{ p.pic_phone }})</span>
                    </div>
                </div>
            </div>
        </div>

        <!-- Modal Tambah Lokasi Pool Baru -->
        <div v-if="isModalOpen" class="fixed inset-0 z-50 flex items-center justify-center p-4 bg-slate-900/60 backdrop-blur-xs">
            <div class="bg-white rounded-2xl max-w-lg w-full p-6 shadow-2xl border border-slate-200 animate-in fade-in zoom-in-95 duration-150">
                <div class="flex items-center justify-between border-b border-slate-100 pb-3 mb-4">
                    <div class="flex items-center gap-2">
                        <div class="w-8 h-8 rounded-lg bg-blue-100 text-blue-600 flex items-center justify-center font-bold">
                            📍
                        </div>
                        <div>
                            <h3 class="font-black text-base text-slate-900">Tambah Lokasi Pool Baru</h3>
                            <p class="text-[11px] text-slate-500">Daftarkan depo armada baru ke jaringan BSP Track.</p>
                        </div>
                    </div>
                    <button @click="isModalOpen = false" type="button" class="text-slate-400 hover:text-slate-600 p-1">
                        <svg class="w-5 h-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><line x1="18" y1="6" x2="6" y2="18"></line><line x1="6" y1="6" x2="18" y2="18"></line></svg>
                    </button>
                </div>

                <form @submit.prevent="submitForm" class="space-y-3.5">
                    <div>
                        <label class="block text-xs font-bold text-slate-700 mb-1">Nama Pool / Depo <span class="text-rose-500">*</span></label>
                        <input v-model="form.name" type="text" placeholder="Contoh: Pool Karawang Timur" required
                            class="w-full px-3 py-2 text-xs bg-slate-50 border border-slate-200 rounded-xl focus:ring-2 focus:ring-blue-500 focus:bg-white outline-none" />
                    </div>

                    <div class="grid grid-cols-2 gap-3">
                        <div>
                            <label class="block text-xs font-bold text-slate-700 mb-1">Kode Pool (Opsional)</label>
                            <input v-model="form.code" type="text" placeholder="Auto: POOL-KRW-07"
                                class="w-full px-3 py-2 text-xs bg-slate-50 border border-slate-200 rounded-xl focus:ring-2 focus:ring-blue-500 focus:bg-white outline-none font-mono" />
                        </div>
                        <div>
                            <label class="block text-xs font-bold text-slate-700 mb-1">Kota / Kabupaten <span class="text-rose-500">*</span></label>
                            <input v-model="form.city" type="text" placeholder="Contoh: Karawang" required
                                class="w-full px-3 py-2 text-xs bg-slate-50 border border-slate-200 rounded-xl focus:ring-2 focus:ring-blue-500 focus:bg-white outline-none" />
                        </div>
                    </div>

                    <div>
                        <label class="block text-xs font-bold text-slate-700 mb-1">Alamat Lengkap Depo <span class="text-rose-500">*</span></label>
                        <textarea v-model="form.address" rows="2" placeholder="Jl. Raya Industri Surya Cipta KM 12..." required
                            class="w-full px-3 py-2 text-xs bg-slate-50 border border-slate-200 rounded-xl focus:ring-2 focus:ring-blue-500 focus:bg-white outline-none"></textarea>
                    </div>

                    <div class="grid grid-cols-2 gap-3">
                        <div>
                            <label class="block text-xs font-bold text-slate-700 mb-1">Kapasitas Truk (Unit) <span class="text-rose-500">*</span></label>
                            <input v-model="form.capacity_units" type="number" min="1" required
                                class="w-full px-3 py-2 text-xs bg-slate-50 border border-slate-200 rounded-xl focus:ring-2 focus:ring-blue-500 focus:bg-white outline-none" />
                        </div>
                        <div>
                            <label class="block text-xs font-bold text-slate-700 mb-1">Unit Parkir Sekarang</label>
                            <input v-model="form.current_units" type="number" min="0"
                                class="w-full px-3 py-2 text-xs bg-slate-50 border border-slate-200 rounded-xl focus:ring-2 focus:ring-blue-500 focus:bg-white outline-none" />
                        </div>
                    </div>

                    <div class="grid grid-cols-2 gap-3">
                        <div>
                            <label class="block text-xs font-bold text-slate-700 mb-1">Nama PIC Pool <span class="text-rose-500">*</span></label>
                            <input v-model="form.pic_name" type="text" placeholder="Budi Santoso" required
                                class="w-full px-3 py-2 text-xs bg-slate-50 border border-slate-200 rounded-xl focus:ring-2 focus:ring-blue-500 focus:bg-white outline-none" />
                        </div>
                        <div>
                            <label class="block text-xs font-bold text-slate-700 mb-1">No. HP / WA PIC <span class="text-rose-500">*</span></label>
                            <input v-model="form.pic_phone" type="text" placeholder="+62 812-3456-7890" required
                                class="w-full px-3 py-2 text-xs bg-slate-50 border border-slate-200 rounded-xl focus:ring-2 focus:ring-blue-500 focus:bg-white outline-none font-mono" />
                        </div>
                    </div>

                    <div class="flex items-center justify-end gap-2 pt-3 border-t border-slate-100">
                        <button @click="isModalOpen = false" type="button"
                            class="px-4 py-2 bg-slate-100 hover:bg-slate-200 text-slate-700 text-xs font-bold rounded-xl transition-colors">
                            Batal
                        </button>
                        <button :disabled="isSubmitting" type="submit"
                            class="px-5 py-2 bg-blue-600 hover:bg-blue-700 active:scale-95 disabled:opacity-50 text-white text-xs font-bold rounded-xl shadow-sm transition-all flex items-center gap-1.5">
                            <span v-if="isSubmitting">Menyimpan...</span>
                            <span v-else>Simpan Pool Baru</span>
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </div>
</template>
