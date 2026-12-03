<script>
import AppLayout from '@/layouts/apps.vue';
export default {
    layout: AppLayout
}
</script>
<script setup>
import { ref, computed } from 'vue';
import { Head, Link } from '@inertiajs/inertia-vue3';
import { Inertia } from '@inertiajs/inertia';

const props = defineProps({
    title: String,
    mobils: Array,
    stats: Object,
    filters: Object
});

const search = ref(props.filters?.search || '');
const filterStatus = ref('ALL');
const isModalOpen = ref(false);
const isSubmitting = ref(false);

const form = ref({
    nopol: '',
    merk: '',
    armada_type: 'Wingbox Heavy Duty',
    tahun: new Date().getFullYear(),
    lokasi_pool: 'Pool Utama Cakung',
    odometer_km: 0,
    status: 'Standby di Pool',
    stnk_valid_until: '',
    kir_valid_until: ''
});

const openModal = () => {
    form.value = {
        nopol: '',
        merk: '',
        armada_type: 'Wingbox Heavy Duty',
        tahun: new Date().getFullYear(),
        lokasi_pool: 'Pool Utama Cakung',
        odometer_km: 0,
        status: 'Standby di Pool',
        stnk_valid_until: '',
        kir_valid_until: ''
    };
    isModalOpen.value = true;
};

const closeModal = () => {
    isModalOpen.value = false;
};

const submitForm = () => {
    isSubmitting.value = true;
    Inertia.post(route('mobil.store'), form.value, {
        onSuccess: () => {
            isModalOpen.value = false;
            isSubmitting.value = false;
        },
        onError: () => {
            isSubmitting.value = false;
        }
    });
};

const deleteMobil = (id, nopol) => {
    if (confirm(`Hapus data unit kendaraan "${nopol}"?`)) {
        Inertia.delete(route('mobil.destroy', id));
    }
};

const filteredMobils = computed(() => {
    let list = props.mobils || [];
    if (search.value) {
        const q = search.value.toLowerCase();
        list = list.filter(m => m.nopol.toLowerCase().includes(q) || m.merk.toLowerCase().includes(q) || m.lokasi_pool.toLowerCase().includes(q) || m.armada_type.toLowerCase().includes(q));
    }
    if (filterStatus.value !== 'ALL') {
        list = list.filter(m => m.status === filterStatus.value);
    }
    return list;
});
</script>

<template>
    <Head title="Data Mobil - BSP Track" />
    <div class="space-y-6">
        <div class="flex flex-col md:flex-row md:items-center justify-between gap-4 bg-white p-5 rounded-2xl border border-slate-200 shadow-sm">
            <div>
                <div class="flex items-center gap-2">
                    <span class="px-2.5 py-0.5 rounded-full text-xs font-bold bg-blue-100 text-blue-700">BSP Track</span>
                    <span class="text-xs text-slate-400">•</span>
                    <span class="text-xs font-semibold text-slate-500">Vehicle Management</span>
                </div>
                <h1 class="text-2xl font-black text-slate-900 mt-1">Data Unit Mobil & Truk</h1>
                <p class="text-xs text-slate-500 mt-0.5">Monitoring nomor polisi, masa berlaku STNK & KIR, odometer, dan lokasi pool saat ini.</p>
            </div>
            <div class="flex items-center gap-3">
                <Link href="/admin/mobil/servis" class="px-4 py-2 bg-slate-100 hover:bg-slate-200 text-slate-700 text-xs font-bold rounded-xl transition-colors">
                    Lihat Jadwal Servis
                </Link>
                <button @click="openModal" class="px-4 py-2 bg-blue-600 hover:bg-blue-700 text-white text-xs font-bold rounded-xl shadow-sm transition-colors flex items-center gap-2">
                    <svg class="w-4 h-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M12 5v14M5 12h14"/></svg>
                    Registrasi Truk Baru
                </button>
            </div>
        </div>

        <!-- Metric Stat Cards -->
        <div class="grid grid-cols-2 sm:grid-cols-4 gap-4">
            <div class="bg-white p-4 rounded-2xl border border-slate-200 shadow-xs">
                <span class="text-xs font-medium text-slate-400">Total Kendaraan</span>
                <div class="text-2xl font-black text-slate-900 mt-1">{{ stats?.total || 0 }} Unit</div>
            </div>
            <div class="bg-white p-4 rounded-2xl border border-slate-200 shadow-xs">
                <span class="text-xs font-medium text-slate-400">Sedang Beroperasi</span>
                <div class="text-2xl font-black text-blue-600 mt-1">{{ stats?.operating || 0 }} Unit</div>
            </div>
            <div class="bg-white p-4 rounded-2xl border border-slate-200 shadow-xs">
                <span class="text-xs font-medium text-slate-400">Standby di Pool</span>
                <div class="text-2xl font-black text-emerald-600 mt-1">{{ stats?.standby || 0 }} Unit</div>
            </div>
            <div class="bg-white p-4 rounded-2xl border border-slate-200 shadow-xs">
                <span class="text-xs font-medium text-slate-400">Dalam Perawatan</span>
                <div class="text-2xl font-black text-amber-600 mt-1">{{ stats?.maintenance || 0 }} Unit</div>
            </div>
        </div>

        <!-- Filters & Search -->
        <div class="bg-white p-4 rounded-2xl border border-slate-200 shadow-xs flex flex-col sm:flex-row items-center justify-between gap-3">
            <div class="relative w-full sm:w-80">
                <input v-model="search" type="text" placeholder="Cari Nopol, merk, tipe armada..."
                    class="w-full pl-9 pr-4 py-2 bg-slate-50 border border-slate-200 rounded-xl text-xs focus:ring-2 focus:ring-blue-500 focus:bg-white transition-all outline-none" />
                <svg class="w-4 h-4 text-slate-400 absolute left-3 top-2.5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><circle cx="11" cy="11" r="8"/><path d="m21 21-4.35-4.35"/></svg>
            </div>
            <div class="flex items-center gap-2 w-full sm:w-auto">
                <span class="text-xs text-slate-500 font-medium">Status:</span>
                <select v-model="filterStatus" class="px-3 py-2 bg-slate-50 border border-slate-200 rounded-xl text-xs font-semibold outline-none">
                    <option value="ALL">Semua Status</option>
                    <option value="Beroperasi">Beroperasi</option>
                    <option value="Standby di Pool">Standby di Pool</option>
                    <option value="Servis Rutin">Servis Rutin</option>
                </select>
            </div>
        </div>

        <!-- Table Card -->
        <div class="bg-white rounded-2xl border border-slate-200 shadow-xs overflow-hidden">
            <div class="overflow-x-auto">
                <table class="w-full text-left text-xs">
                    <thead class="bg-slate-50/80 text-slate-500 font-bold border-b border-slate-200 uppercase tracking-wider">
                        <tr>
                            <th class="py-3.5 px-4">No. Polisi</th>
                            <th class="py-3.5 px-4">Merk & Tipe Mesin</th>
                            <th class="py-3.5 px-4">Tipe Bodi</th>
                            <th class="py-3.5 px-4">Tahun</th>
                            <th class="py-3.5 px-4">Odometer</th>
                            <th class="py-3.5 px-4">Status</th>
                            <th class="py-3.5 px-4">Lokasi Pool</th>
                            <th class="py-3.5 px-4">KIR Berlaku</th>
                            <th class="py-3.5 px-4 text-center">Aksi</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100 text-slate-700 font-medium">
                        <tr v-for="m in filteredMobils" :key="m.id" class="hover:bg-slate-50/60 transition-colors">
                            <td class="py-3.5 px-4 font-mono font-extrabold text-slate-900 bg-slate-50/50">
                                <span class="px-2.5 py-1 rounded-md bg-slate-200/60 text-slate-900 border border-slate-300">
                                    {{ m.nopol }}
                                </span>
                            </td>
                            <td class="py-3.5 px-4 font-semibold text-slate-900">{{ m.merk }}</td>
                            <td class="py-3.5 px-4">
                                <span class="px-2 py-0.5 rounded-md text-[11px] font-bold bg-blue-50 text-blue-700 border border-blue-200">
                                    {{ m.armada_type }}
                                </span>
                            </td>
                            <td class="py-3.5 px-4 text-slate-600">{{ m.tahun }}</td>
                            <td class="py-3.5 px-4 font-mono font-bold text-slate-800">{{ Number(m.odometer_km).toLocaleString('id-ID') }} km</td>
                            <td class="py-3.5 px-4">
                                <span class="px-2.5 py-0.5 rounded-full text-xs font-bold"
                                    :class="{
                                        'bg-blue-100 text-blue-700': m.status === 'Beroperasi',
                                        'bg-emerald-100 text-emerald-700': m.status === 'Standby di Pool',
                                        'bg-amber-100 text-amber-700': m.status === 'Servis Rutin'
                                    }">
                                    {{ m.status }}
                                </span>
                            </td>
                            <td class="py-3.5 px-4 font-semibold text-slate-700">{{ m.lokasi_pool }}</td>
                            <td class="py-3.5 px-4 font-mono text-slate-600">{{ m.kir_valid_until }}</td>
                            <td class="py-3.5 px-4 text-center">
                                <button @click="deleteMobil(m.id, m.nopol)" class="text-rose-600 hover:text-rose-800 p-1 rounded-lg hover:bg-rose-50 transition-colors text-xs font-bold">
                                    Hapus
                                </button>
                            </td>
                        </tr>
                        <tr v-if="filteredMobils.length === 0">
                            <td colspan="9" class="py-8 text-center text-slate-400">Tidak ada kendaraan yang sesuai filter.</td>
                        </tr>
                    </tbody>
                </table>
            </div>
        </div>

        <!-- Modal Registrasi Truk -->
        <div v-if="isModalOpen" class="fixed inset-0 z-50 flex items-center justify-center p-4 bg-slate-900/50 backdrop-blur-xs">
            <div class="bg-white rounded-2xl max-w-lg w-full p-6 shadow-2xl border border-slate-200 animate-in fade-in zoom-in-95 duration-150">
                <div class="flex items-center justify-between pb-3 border-b border-slate-100 mb-4">
                    <h3 class="text-lg font-black text-slate-900">Registrasi Unit Truk Baru</h3>
                    <button @click="closeModal" class="text-slate-400 hover:text-slate-600">✕</button>
                </div>
                <form @submit.prevent="submitForm" class="space-y-4">
                    <div class="grid grid-cols-2 gap-3">
                        <div>
                            <label class="block text-xs font-bold text-slate-700 mb-1">Nomor Polisi (Plat)</label>
                            <input v-model="form.nopol" type="text" required placeholder="B 9876 XYZ"
                                class="w-full px-3 py-2 bg-slate-50 border border-slate-200 rounded-xl text-xs uppercase font-mono font-bold outline-none focus:ring-2 focus:ring-blue-500 focus:bg-white" />
                        </div>
                        <div>
                            <label class="block text-xs font-bold text-slate-700 mb-1">Merk & Model Mesin</label>
                            <input v-model="form.merk" type="text" required placeholder="Hino Ranger 500"
                                class="w-full px-3 py-2 bg-slate-50 border border-slate-200 rounded-xl text-xs outline-none focus:ring-2 focus:ring-blue-500 focus:bg-white" />
                        </div>
                    </div>
                    <div class="grid grid-cols-2 gap-3">
                        <div>
                            <label class="block text-xs font-bold text-slate-700 mb-1">Tipe Bodi Kendaraan</label>
                            <select v-model="form.armada_type" class="w-full px-3 py-2 bg-slate-50 border border-slate-200 rounded-xl text-xs outline-none focus:ring-2 focus:ring-blue-500">
                                <option value="Wingbox Heavy Duty">Wingbox Heavy Duty</option>
                                <option value="Trailer 40ft">Trailer 40ft</option>
                                <option value="Tronton Box">Tronton Box</option>
                                <option value="Fuso Bak Terbuka">Fuso Bak Terbuka</option>
                                <option value="CDD Box Long">CDD Box Long</option>
                                <option value="CDE Engkel Box">CDE Engkel Box</option>
                                <option value="Reefer Cold Storage">Reefer Cold Storage</option>
                            </select>
                        </div>
                        <div>
                            <label class="block text-xs font-bold text-slate-700 mb-1">Tahun Perakitan</label>
                            <input v-model.number="form.tahun" type="number" required
                                class="w-full px-3 py-2 bg-slate-50 border border-slate-200 rounded-xl text-xs outline-none focus:ring-2 focus:ring-blue-500 focus:bg-white" />
                        </div>
                    </div>
                    <div class="grid grid-cols-2 gap-3">
                        <div>
                            <label class="block text-xs font-bold text-slate-700 mb-1">Lokasi Pool Homebase</label>
                            <select v-model="form.lokasi_pool" class="w-full px-3 py-2 bg-slate-50 border border-slate-200 rounded-xl text-xs outline-none focus:ring-2 focus:ring-blue-500">
                                <option value="Pool Utama Cakung">Pool Utama Cakung</option>
                                <option value="Pool Hub Rungkut Surabaya">Pool Hub Rungkut Surabaya</option>
                                <option value="Pool Transit Krapyak Semarang">Pool Transit Krapyak Semarang</option>
                                <option value="Pool Gedebage Bandung">Pool Gedebage Bandung</option>
                                <option value="Pool Tanjung Api-api Palembang">Pool Tanjung Api-api Palembang</option>
                                <option value="Pool Medan Belawan Hub">Pool Medan Belawan Hub</option>
                            </select>
                        </div>
                        <div>
                            <label class="block text-xs font-bold text-slate-700 mb-1">Status Awal</label>
                            <select v-model="form.status" class="w-full px-3 py-2 bg-slate-50 border border-slate-200 rounded-xl text-xs outline-none focus:ring-2 focus:ring-blue-500">
                                <option value="Standby di Pool">Standby di Pool</option>
                                <option value="Beroperasi">Beroperasi</option>
                                <option value="Servis Rutin">Servis Rutin</option>
                            </select>
                        </div>
                    </div>
                    <div>
                        <label class="block text-xs font-bold text-slate-700 mb-1">Odometer Awal (KM)</label>
                        <input v-model.number="form.odometer_km" type="number"
                            class="w-full px-3 py-2 bg-slate-50 border border-slate-200 rounded-xl text-xs outline-none focus:ring-2 focus:ring-blue-500 focus:bg-white" />
                    </div>
                    <div class="flex justify-end gap-2 pt-3 border-t border-slate-100">
                        <button type="button" @click="closeModal" class="px-4 py-2 bg-slate-100 hover:bg-slate-200 text-slate-700 text-xs font-bold rounded-xl">Batal</button>
                        <button type="submit" :disabled="isSubmitting" class="px-5 py-2 bg-blue-600 hover:bg-blue-700 text-white text-xs font-bold rounded-xl shadow-xs disabled:opacity-50">
                            {{ isSubmitting ? 'Mendaftarkan...' : 'Simpan Truk' }}
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </div>
</template>

