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
    checkpoints: Array,
    stats: Object,
    filters: Object
});

const search = ref(props.filters?.search || '');
const filterType = ref('ALL');
const isModalOpen = ref(false);
const isSubmitting = ref(false);

const form = reactive({
    name: '',
    code: '',
    type: 'Gerbang Tol',
    city: '',
    province: 'Jawa Barat',
    operating_hours: '24 Jam Nonstop',
    pic_name: '',
    pic_phone: ''
});

const resetForm = () => {
    form.name = '';
    form.code = '';
    form.type = 'Gerbang Tol';
    form.city = '';
    form.province = 'Jawa Barat';
    form.operating_hours = '24 Jam Nonstop';
    form.pic_name = '';
    form.pic_phone = '';
};

const submitForm = () => {
    if (!form.name || !form.city || !form.province) {
        alert('Mohon lengkapi Nama Check Point, Kota, dan Provinsi.');
        return;
    }

    isSubmitting.value = true;
    Inertia.post(route('checkpoint.store'), form, {
        onSuccess: () => {
            isModalOpen.value = false;
            resetForm();
        },
        onFinish: () => {
            isSubmitting.value = false;
        }
    });
};

const deleteCheckpoint = (id, name) => {
    if (confirm(`Apakah Anda yakin ingin menghapus check point "${name}"?`)) {
        Inertia.delete(route('checkpoint.destroy', id));
    }
};

const filteredCheckpoints = computed(() => {
    let list = props.checkpoints || [];
    if (search.value) {
        const q = search.value.toLowerCase();
        list = list.filter(c => c.name.toLowerCase().includes(q) || c.code.toLowerCase().includes(q) || c.city.toLowerCase().includes(q) || c.province.toLowerCase().includes(q));
    }
    if (filterType.value !== 'ALL') {
        list = list.filter(c => c.type.includes(filterType.value));
    }
    return list;
});
</script>

<template>
    <Head title="Data Lokasi Check Point - BSP Track" />
    <div class="space-y-6">
        <div class="flex flex-col md:flex-row md:items-center justify-between gap-4 bg-white p-5 rounded-2xl border border-slate-200 shadow-sm">
            <div>
                <div class="flex items-center gap-2">
                    <span class="px-2.5 py-0.5 rounded-full text-xs font-bold bg-blue-100 text-blue-700">BSP Track</span>
                    <span class="text-xs text-slate-400">•</span>
                    <span class="text-xs font-semibold text-slate-500">Waypoints & Transit</span>
                </div>
                <h1 class="text-2xl font-black text-slate-900 mt-1">Data Lokasi Check Point</h1>
                <p class="text-xs text-slate-500 mt-0.5">Titik pemantauan berkala jalan tol Trans Jawa/Sumatera, rest area istirahat, dan pelabuhan penyeberangan ASDP.</p>
            </div>
            <button @click="isModalOpen = true"
                type="button"
                class="px-4 py-2.5 bg-blue-600 hover:bg-blue-700 active:scale-95 text-white text-xs font-bold rounded-xl shadow-sm transition-all flex items-center gap-2 cursor-pointer">
                <svg class="w-4 h-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5"><path d="M12 5v14M5 12h14"/></svg>
                Tambah Check Point Baru
            </button>
        </div>

        <!-- Metric Stat Cards -->
        <div class="grid grid-cols-2 sm:grid-cols-4 gap-4">
            <div class="bg-white p-4 rounded-2xl border border-slate-200 shadow-xs">
                <span class="text-xs font-medium text-slate-400">Total Check Point</span>
                <div class="text-2xl font-black text-slate-900 mt-1">{{ stats?.total || 0 }} Titik</div>
            </div>
            <div class="bg-white p-4 rounded-2xl border border-slate-200 shadow-xs">
                <span class="text-xs font-medium text-slate-400">Gerbang Tol Utama</span>
                <div class="text-2xl font-black text-blue-600 mt-1">{{ stats?.toll || 0 }} Gerbang</div>
            </div>
            <div class="bg-white p-4 rounded-2xl border border-slate-200 shadow-xs">
                <span class="text-xs font-medium text-slate-400">Rest Area & Timbang</span>
                <div class="text-2xl font-black text-emerald-600 mt-1">{{ stats?.rest_area || 0 }} Area</div>
            </div>
            <div class="bg-white p-4 rounded-2xl border border-slate-200 shadow-xs">
                <span class="text-xs font-medium text-slate-400">Pelabuhan Antar Pulau</span>
                <div class="text-2xl font-black text-indigo-600 mt-1">{{ stats?.ferry || 0 }} Pelabuhan</div>
            </div>
        </div>

        <div class="bg-white p-4 rounded-2xl border border-slate-200 shadow-xs flex flex-col sm:flex-row items-center justify-between gap-3">
            <div class="relative w-full sm:w-80">
                <input v-model="search" type="text" placeholder="Cari check point, kota, provinsi..."
                    class="w-full pl-9 pr-4 py-2 bg-slate-50 border border-slate-200 rounded-xl text-xs focus:ring-2 focus:ring-blue-500 focus:bg-white transition-all outline-none" />
                <svg class="w-4 h-4 text-slate-400 absolute left-3 top-2.5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><circle cx="11" cy="11" r="8"/><path d="m21 21-4.35-4.35"/></svg>
            </div>
            <div class="flex items-center gap-2 w-full sm:w-auto">
                <select v-model="filterType" class="px-3 py-2 bg-slate-50 border border-slate-200 rounded-xl text-xs font-semibold outline-none">
                    <option value="ALL">Semua Jenis Titik</option>
                    <option value="Gerbang Tol">Gerbang Tol</option>
                    <option value="Rest Area">Rest Area</option>
                    <option value="Pelabuhan">Pelabuhan Penyeberangan</option>
                    <option value="Mandiri">Check Point Mandiri</option>
                </select>
            </div>
        </div>

        <div class="bg-white rounded-2xl border border-slate-200 shadow-xs overflow-hidden">
            <div class="overflow-x-auto">
                <table class="w-full text-left text-xs">
                    <thead class="bg-slate-50/80 text-slate-500 font-bold border-b border-slate-200 uppercase tracking-wider">
                        <tr>
                            <th class="py-3.5 px-4">Kode CP</th>
                            <th class="py-3.5 px-4">Nama Check Point</th>
                            <th class="py-3.5 px-4">Kategori Titik</th>
                            <th class="py-3.5 px-4">Kota / Kabupaten</th>
                            <th class="py-3.5 px-4">Provinsi</th>
                            <th class="py-3.5 px-4">Jam Operasional</th>
                            <th class="py-3.5 px-4">PIC / Telepon</th>
                            <th class="py-3.5 px-4 text-center">Aksi</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100 text-slate-700 font-medium">
                        <tr v-for="cp in filteredCheckpoints" :key="cp.id" class="hover:bg-slate-50/60 transition-colors">
                            <td class="py-3.5 px-4 font-mono font-bold text-blue-600">{{ cp.code }}</td>
                            <td class="py-3.5 px-4 font-bold text-slate-900">{{ cp.name }}</td>
                            <td class="py-3.5 px-4">
                                <span class="px-2 py-0.5 rounded-md text-[11px] font-bold bg-blue-50 text-blue-700 border border-blue-200">
                                    {{ cp.type }}
                                </span>
                            </td>
                            <td class="py-3.5 px-4 font-semibold text-slate-800">{{ cp.city }}</td>
                            <td class="py-3.5 px-4 text-slate-600">{{ cp.province }}</td>
                            <td class="py-3.5 px-4 font-mono font-semibold text-emerald-700">{{ cp.operating_hours }}</td>
                            <td class="py-3.5 px-4 text-slate-500">{{ cp.pic_name }} ({{ cp.pic_phone }})</td>
                            <td class="py-3.5 px-4 text-center">
                                <button @click="deleteCheckpoint(cp.id, cp.name)"
                                    type="button"
                                    title="Hapus Check Point"
                                    class="p-1 text-slate-400 hover:text-rose-600 transition-colors">
                                    <svg class="w-3.5 h-3.5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><polyline points="3 6 5 6 21 6"></polyline><path d="M19 6v14a2 2 0 0 1-2 2H7a2 2 0 0 1-2-2V6m3 0V4a2 2 0 0 1 2-2h4a2 2 0 0 1 2 2v2"></path></svg>
                                </button>
                            </td>
                        </tr>
                    </tbody>
                </table>
            </div>
        </div>

        <!-- Modal Tambah Check Point Baru -->
        <div v-if="isModalOpen" class="fixed inset-0 z-50 flex items-center justify-center p-4 bg-slate-900/60 backdrop-blur-xs">
            <div class="bg-white rounded-2xl max-w-lg w-full p-6 shadow-2xl border border-slate-200 animate-in fade-in zoom-in-95 duration-150">
                <div class="flex items-center justify-between border-b border-slate-100 pb-3 mb-4">
                    <div class="flex items-center gap-2">
                        <div class="w-8 h-8 rounded-lg bg-blue-100 text-blue-600 flex items-center justify-center font-bold">
                            🛣️
                        </div>
                        <div>
                            <h3 class="font-black text-base text-slate-900">Tambah Check Point Baru</h3>
                            <p class="text-[11px] text-slate-500">Daftarkan pos pantau atau waypoint rute armada.</p>
                        </div>
                    </div>
                    <button @click="isModalOpen = false" type="button" class="text-slate-400 hover:text-slate-600 p-1">
                        <svg class="w-5 h-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><line x1="18" y1="6" x2="6" y2="18"></line><line x1="6" y1="6" x2="18" y2="18"></line></svg>
                    </button>
                </div>

                <form @submit.prevent="submitForm" class="space-y-3.5">
                    <div>
                        <label class="block text-xs font-bold text-slate-700 mb-1">Nama Check Point <span class="text-rose-500">*</span></label>
                        <input v-model="form.name" type="text" placeholder="Contoh: Rest Area KM 166 Tol Cipali" required
                            class="w-full px-3 py-2 text-xs bg-slate-50 border border-slate-200 rounded-xl focus:ring-2 focus:ring-blue-500 focus:bg-white outline-none" />
                    </div>

                    <div class="grid grid-cols-2 gap-3">
                        <div>
                            <label class="block text-xs font-bold text-slate-700 mb-1">Kategori Titik <span class="text-rose-500">*</span></label>
                            <select v-model="form.type" required
                                class="w-full px-3 py-2 text-xs bg-slate-50 border border-slate-200 rounded-xl focus:ring-2 focus:ring-blue-500 focus:bg-white outline-none">
                                <option value="Gerbang Tol">Gerbang Tol</option>
                                <option value="Rest Area & Timbang">Rest Area & Timbang</option>
                                <option value="Pelabuhan Penyeberangan">Pelabuhan Penyeberangan</option>
                                <option value="Check Point Mandiri">Check Point Mandiri</option>
                            </select>
                        </div>
                        <div>
                            <label class="block text-xs font-bold text-slate-700 mb-1">Kode CP (Opsional)</label>
                            <input v-model="form.code" type="text" placeholder="Auto: CP-CPL-11"
                                class="w-full px-3 py-2 text-xs bg-slate-50 border border-slate-200 rounded-xl focus:ring-2 focus:ring-blue-500 focus:bg-white outline-none font-mono" />
                        </div>
                    </div>

                    <div class="grid grid-cols-2 gap-3">
                        <div>
                            <label class="block text-xs font-bold text-slate-700 mb-1">Kota / Kabupaten <span class="text-rose-500">*</span></label>
                            <input v-model="form.city" type="text" placeholder="Majalengka" required
                                class="w-full px-3 py-2 text-xs bg-slate-50 border border-slate-200 rounded-xl focus:ring-2 focus:ring-blue-500 focus:bg-white outline-none" />
                        </div>
                        <div>
                            <label class="block text-xs font-bold text-slate-700 mb-1">Provinsi <span class="text-rose-500">*</span></label>
                            <input v-model="form.province" type="text" placeholder="Jawa Barat" required
                                class="w-full px-3 py-2 text-xs bg-slate-50 border border-slate-200 rounded-xl focus:ring-2 focus:ring-blue-500 focus:bg-white outline-none" />
                        </div>
                    </div>

                    <div class="grid grid-cols-2 gap-3">
                        <div>
                            <label class="block text-xs font-bold text-slate-700 mb-1">Jam Operasional</label>
                            <input v-model="form.operating_hours" type="text" placeholder="24 Jam Nonstop"
                                class="w-full px-3 py-2 text-xs bg-slate-50 border border-slate-200 rounded-xl focus:ring-2 focus:ring-blue-500 focus:bg-white outline-none" />
                        </div>
                        <div>
                            <label class="block text-xs font-bold text-slate-700 mb-1">Nama Petugas / PIC</label>
                            <input v-model="form.pic_name" type="text" placeholder="Pos Pantau Cipali"
                                class="w-full px-3 py-2 text-xs bg-slate-50 border border-slate-200 rounded-xl focus:ring-2 focus:ring-blue-500 focus:bg-white outline-none" />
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
                            <span v-else>Simpan Check Point</span>
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </div>
</template>
