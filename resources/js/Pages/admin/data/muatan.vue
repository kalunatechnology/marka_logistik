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
    cargos: Array,
    filters: Object
});

const search = ref(props.filters?.search || '');
const isModalOpen = ref(false);
const isSubmitting = ref(false);

const form = ref({
    name: '',
    category: 'Fast Moving Consumer Goods (FMCG)',
    handling_type: 'Standar Box Tertutup & Palletized',
    description: ''
});

const openModal = () => {
    form.value = {
        name: '',
        category: 'Fast Moving Consumer Goods (FMCG)',
        handling_type: 'Standar Box Tertutup & Palletized',
        description: ''
    };
    isModalOpen.value = true;
};

const closeModal = () => {
    isModalOpen.value = false;
};

const submitForm = () => {
    isSubmitting.value = true;
    Inertia.post(route('data.muatan.store'), form.value, {
        onSuccess: () => {
            isModalOpen.value = false;
            isSubmitting.value = false;
        },
        onError: () => {
            isSubmitting.value = false;
        }
    });
};

const deleteCargo = (id, name) => {
    if (confirm(`Hapus jenis muatan "${name}"?`)) {
        Inertia.delete(route('data.muatan.destroy', id));
    }
};

const filteredCargos = computed(() => {
    let list = props.cargos || [];
    if (search.value) {
        const q = search.value.toLowerCase();
        list = list.filter(c => c.name.toLowerCase().includes(q) || c.cargo_code.toLowerCase().includes(q) || c.category.toLowerCase().includes(q));
    }
    return list;
});
</script>

<template>
    <Head title="Master Muatan - BSP Track" />
    <div class="space-y-6">
        <div class="flex flex-col md:flex-row md:items-center justify-between gap-4 bg-white p-5 rounded-2xl border border-slate-200 shadow-sm">
            <div>
                <div class="flex items-center gap-2">
                    <span class="px-2.5 py-0.5 rounded-full text-xs font-bold bg-blue-100 text-blue-700">BSP Track</span>
                    <span class="text-xs text-slate-400">•</span>
                    <span class="text-xs font-semibold text-slate-500">Master Data</span>
                </div>
                <h1 class="text-2xl font-black text-slate-900 mt-1">Master Jenis Muatan Kargo</h1>
                <p class="text-xs text-slate-500 mt-0.5">Standarisasi kategori komoditas, instruksi penanganan (SOP Handling), dan spesifikasi keselamatan muat.</p>
            </div>
            <button @click="openModal" class="px-4 py-2 bg-blue-600 hover:bg-blue-700 text-white text-xs font-bold rounded-xl shadow-sm transition-colors flex items-center gap-2">
                <svg class="w-4 h-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M12 5v14M5 12h14"/></svg>
                Tambah Jenis Muatan
            </button>
        </div>

        <div class="bg-white rounded-2xl border border-slate-200 shadow-xs overflow-hidden">
            <div class="overflow-x-auto">
                <table class="w-full text-left text-xs">
                    <thead class="bg-slate-50/80 text-slate-500 font-bold border-b border-slate-200 uppercase tracking-wider">
                        <tr>
                            <th class="py-3.5 px-4">Kode Muatan</th>
                            <th class="py-3.5 px-4">Nama Komoditas</th>
                            <th class="py-3.5 px-4">Kategori Industri</th>
                            <th class="py-3.5 px-4">Instruksi Penanganan (Handling)</th>
                            <th class="py-3.5 px-4">Deskripsi / Ketentuan</th>
                            <th class="py-3.5 px-4 text-center">Aksi</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100 text-slate-700 font-medium">
                        <tr v-for="c in filteredCargos" :key="c.id" class="hover:bg-slate-50/60 transition-colors">
                            <td class="py-3.5 px-4 font-mono font-bold text-blue-600">{{ c.cargo_code }}</td>
                            <td class="py-3.5 px-4 font-bold text-slate-900">{{ c.name }}</td>
                            <td class="py-3.5 px-4">
                                <span class="px-2 py-0.5 rounded-md text-[11px] font-bold bg-blue-50 text-blue-700 border border-blue-200">
                                    {{ c.category }}
                                </span>
                            </td>
                            <td class="py-3.5 px-4 font-semibold text-emerald-700">{{ c.handling_type }}</td>
                            <td class="py-3.5 px-4 text-slate-500 max-w-sm">{{ c.description }}</td>
                            <td class="py-3.5 px-4 text-center">
                                <button @click="deleteCargo(c.id, c.name)" class="text-rose-600 hover:text-rose-800 p-1 rounded-lg hover:bg-rose-50 transition-colors text-xs font-bold">
                                    Hapus
                                </button>
                            </td>
                        </tr>
                        <tr v-if="filteredCargos.length === 0">
                            <td colspan="6" class="py-8 text-center text-slate-400">Tidak ada jenis muatan yang sesuai.</td>
                        </tr>
                    </tbody>
                </table>
            </div>
        </div>

        <!-- Modal Tambah Muatan -->
        <div v-if="isModalOpen" class="fixed inset-0 z-50 flex items-center justify-center p-4 bg-slate-900/50 backdrop-blur-xs">
            <div class="bg-white rounded-2xl max-w-lg w-full p-6 shadow-2xl border border-slate-200 animate-in fade-in zoom-in-95 duration-150">
                <div class="flex items-center justify-between pb-3 border-b border-slate-100 mb-4">
                    <h3 class="text-lg font-black text-slate-900">Tambah Jenis Muatan Kargo</h3>
                    <button @click="closeModal" class="text-slate-400 hover:text-slate-600">✕</button>
                </div>
                <form @submit.prevent="submitForm" class="space-y-4">
                    <div>
                        <label class="block text-xs font-bold text-slate-700 mb-1">Nama Komoditas / Barang</label>
                        <input v-model="form.name" type="text" required placeholder="Contoh: Suku Cadang & Komponen Mesin"
                            class="w-full px-3 py-2 bg-slate-50 border border-slate-200 rounded-xl text-xs outline-none focus:ring-2 focus:ring-blue-500 focus:bg-white" />
                    </div>
                    <div>
                        <label class="block text-xs font-bold text-slate-700 mb-1">Kategori Industri</label>
                        <select v-model="form.category" class="w-full px-3 py-2 bg-slate-50 border border-slate-200 rounded-xl text-xs outline-none focus:ring-2 focus:ring-blue-500">
                            <option value="Fast Moving Consumer Goods (FMCG)">Fast Moving Consumer Goods (FMCG)</option>
                            <option value="Automotive & Spareparts">Automotive & Spareparts</option>
                            <option value="Consumer Electronics">Consumer Electronics</option>
                            <option value="Cold Chain & Frozen Food">Cold Chain & Frozen Food</option>
                            <option value="Building Materials & Steel">Building Materials & Steel</option>
                            <option value="Chemical & Hazardous Goods">Chemical & Hazardous Goods</option>
                            <option value="Agriculture & Raw Materials">Agriculture & Raw Materials</option>
                        </select>
                    </div>
                    <div>
                        <label class="block text-xs font-bold text-slate-700 mb-1">Instruksi Penanganan (SOP Handling)</label>
                        <input v-model="form.handling_type" type="text" required placeholder="Contoh: Palletized, Tali Pengikat Strapping, Fragile"
                            class="w-full px-3 py-2 bg-slate-50 border border-slate-200 rounded-xl text-xs outline-none focus:ring-2 focus:ring-blue-500 focus:bg-white" />
                    </div>
                    <div>
                        <label class="block text-xs font-bold text-slate-700 mb-1">Deskripsi & Ketentuan Muat</label>
                        <textarea v-model="form.description" rows="2" placeholder="Ketentuan kelembaban, batas tumpukan box, dll..."
                            class="w-full px-3 py-2 bg-slate-50 border border-slate-200 rounded-xl text-xs outline-none focus:ring-2 focus:ring-blue-500 focus:bg-white"></textarea>
                    </div>
                    <div class="flex justify-end gap-2 pt-3 border-t border-slate-100">
                        <button type="button" @click="closeModal" class="px-4 py-2 bg-slate-100 hover:bg-slate-200 text-slate-700 text-xs font-bold rounded-xl">Batal</button>
                        <button type="submit" :disabled="isSubmitting" class="px-5 py-2 bg-blue-600 hover:bg-blue-700 text-white text-xs font-bold rounded-xl shadow-xs disabled:opacity-50">
                            {{ isSubmitting ? 'Menyimpan...' : 'Simpan Muatan' }}
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </div>
</template>

