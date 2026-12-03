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
    customers: Array,
    filters: Object
});

const search = ref(props.filters?.search || '');
const isModalOpen = ref(false);
const isSubmitting = ref(false);

const form = ref({
    name: '',
    contact_person: '',
    phone: '',
    email: '',
    city: 'Jakarta',
    address: ''
});

const openModal = () => {
    form.value = {
        name: '',
        contact_person: '',
        phone: '',
        email: '',
        city: 'Jakarta',
        address: ''
    };
    isModalOpen.value = true;
};

const closeModal = () => {
    isModalOpen.value = false;
};

const submitForm = () => {
    isSubmitting.value = true;
    Inertia.post(route('data.pelanggan.store'), form.value, {
        onSuccess: () => {
            isModalOpen.value = false;
            isSubmitting.value = false;
        },
        onError: () => {
            isSubmitting.value = false;
        }
    });
};

const deleteCustomer = (id, name) => {
    if (confirm(`Hapus pelanggan "${name}"?`)) {
        Inertia.delete(route('data.pelanggan.destroy', id));
    }
};

const filteredCustomers = computed(() => {
    let list = props.customers || [];
    if (search.value) {
        const q = search.value.toLowerCase();
        list = list.filter(c => c.name.toLowerCase().includes(q) || c.customer_code.toLowerCase().includes(q) || c.city.toLowerCase().includes(q));
    }
    return list;
});
</script>

<template>
    <Head title="Master Pelanggan - BSP Track" />
    <div class="space-y-6">
        <div class="flex flex-col md:flex-row md:items-center justify-between gap-4 bg-white p-5 rounded-2xl border border-slate-200 shadow-sm">
            <div>
                <div class="flex items-center gap-2">
                    <span class="px-2.5 py-0.5 rounded-full text-xs font-bold bg-blue-100 text-blue-700">BSP Track</span>
                    <span class="text-xs text-slate-400">•</span>
                    <span class="text-xs font-semibold text-slate-500">Master Data</span>
                </div>
                <h1 class="text-2xl font-black text-slate-900 mt-1">Master Klien & Pelanggan</h1>
                <p class="text-xs text-slate-500 mt-0.5">Daftar klien korporat, alamat pergudangan, kontak PIC, dan riwayat kemitraan logistik.</p>
            </div>
            <button @click="openModal" class="px-4 py-2 bg-blue-600 hover:bg-blue-700 text-white text-xs font-bold rounded-xl shadow-sm transition-colors flex items-center gap-2">
                <svg class="w-4 h-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M12 5v14M5 12h14"/></svg>
                Tambah Pelanggan Baru
            </button>
        </div>

        <div class="bg-white p-4 rounded-2xl border border-slate-200 shadow-xs flex items-center justify-between">
            <div class="relative w-full sm:w-80">
                <input v-model="search" type="text" placeholder="Cari nama klien, kode, kota..."
                    class="w-full pl-9 pr-4 py-2 bg-slate-50 border border-slate-200 rounded-xl text-xs focus:ring-2 focus:ring-blue-500 focus:bg-white transition-all outline-none" />
                <svg class="w-4 h-4 text-slate-400 absolute left-3 top-2.5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><circle cx="11" cy="11" r="8"/><path d="m21 21-4.35-4.35"/></svg>
            </div>
            <div class="text-xs font-bold text-slate-500">Total: {{ filteredCustomers.length }} Pelanggan</div>
        </div>

        <div class="bg-white rounded-2xl border border-slate-200 shadow-xs overflow-hidden">
            <div class="overflow-x-auto">
                <table class="w-full text-left text-xs">
                    <thead class="bg-slate-50/80 text-slate-500 font-bold border-b border-slate-200 uppercase tracking-wider">
                        <tr>
                            <th class="py-3.5 px-4">Kode Pelanggan</th>
                            <th class="py-3.5 px-4">Nama Perusahaan</th>
                            <th class="py-3.5 px-4">PIC Klien</th>
                            <th class="py-3.5 px-4">Telepon / WhatsApp</th>
                            <th class="py-3.5 px-4">Kota</th>
                            <th class="py-3.5 px-4">Alamat Gudang</th>
                            <th class="py-3.5 px-4 text-center">Aksi</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100 text-slate-700 font-medium">
                        <tr v-for="c in filteredCustomers" :key="c.id" class="hover:bg-slate-50/60 transition-colors">
                            <td class="py-3.5 px-4 font-mono font-bold text-blue-600">{{ c.customer_code }}</td>
                            <td class="py-3.5 px-4 font-bold text-slate-900">{{ c.name }}</td>
                            <td class="py-3.5 px-4 font-semibold text-slate-700">{{ c.contact_person }}</td>
                            <td class="py-3.5 px-4 font-mono text-slate-800">{{ c.phone }}</td>
                            <td class="py-3.5 px-4">
                                <span class="px-2.5 py-0.5 rounded-full text-xs font-bold bg-slate-100 text-slate-800">
                                    {{ c.city }}
                                </span>
                            </td>
                            <td class="py-3.5 px-4 text-slate-500 max-w-sm truncate">{{ c.address }}</td>
                            <td class="py-3.5 px-4 text-center">
                                <button @click="deleteCustomer(c.id, c.name)" class="text-rose-600 hover:text-rose-800 p-1 rounded-lg hover:bg-rose-50 transition-colors text-xs font-bold">
                                    Hapus
                                </button>
                            </td>
                        </tr>
                        <tr v-if="filteredCustomers.length === 0">
                            <td colspan="7" class="py-8 text-center text-slate-400">Tidak ada data pelanggan yang sesuai.</td>
                        </tr>
                    </tbody>
                </table>
            </div>
        </div>

        <!-- Modal Tambah Pelanggan -->
        <div v-if="isModalOpen" class="fixed inset-0 z-50 flex items-center justify-center p-4 bg-slate-900/50 backdrop-blur-xs">
            <div class="bg-white rounded-2xl max-w-lg w-full p-6 shadow-2xl border border-slate-200 animate-in fade-in zoom-in-95 duration-150">
                <div class="flex items-center justify-between pb-3 border-b border-slate-100 mb-4">
                    <h3 class="text-lg font-black text-slate-900">Tambah Pelanggan Baru</h3>
                    <button @click="closeModal" class="text-slate-400 hover:text-slate-600">✕</button>
                </div>
                <form @submit.prevent="submitForm" class="space-y-4">
                    <div>
                        <label class="block text-xs font-bold text-slate-700 mb-1">Nama Perusahaan / Klien</label>
                        <input v-model="form.name" type="text" required placeholder="PT Sumber Berkat Makmur"
                            class="w-full px-3 py-2 bg-slate-50 border border-slate-200 rounded-xl text-xs outline-none focus:ring-2 focus:ring-blue-500 focus:bg-white" />
                    </div>
                    <div class="grid grid-cols-2 gap-3">
                        <div>
                            <label class="block text-xs font-bold text-slate-700 mb-1">Nama PIC Operasional</label>
                            <input v-model="form.contact_person" type="text" required placeholder="Bpk. Hendra"
                                class="w-full px-3 py-2 bg-slate-50 border border-slate-200 rounded-xl text-xs outline-none focus:ring-2 focus:ring-blue-500 focus:bg-white" />
                        </div>
                        <div>
                            <label class="block text-xs font-bold text-slate-700 mb-1">No. HP / WhatsApp PIC</label>
                            <input v-model="form.phone" type="text" required placeholder="+62 812-3456-7890"
                                class="w-full px-3 py-2 bg-slate-50 border border-slate-200 rounded-xl text-xs outline-none focus:ring-2 focus:ring-blue-500 focus:bg-white" />
                        </div>
                    </div>
                    <div class="grid grid-cols-2 gap-3">
                        <div>
                            <label class="block text-xs font-bold text-slate-700 mb-1">Kota</label>
                            <input v-model="form.city" type="text" required placeholder="Jakarta Utara"
                                class="w-full px-3 py-2 bg-slate-50 border border-slate-200 rounded-xl text-xs outline-none focus:ring-2 focus:ring-blue-500 focus:bg-white" />
                        </div>
                        <div>
                            <label class="block text-xs font-bold text-slate-700 mb-1">Email Klien (Opsional)</label>
                            <input v-model="form.email" type="email" placeholder="logistics@company.com"
                                class="w-full px-3 py-2 bg-slate-50 border border-slate-200 rounded-xl text-xs outline-none focus:ring-2 focus:ring-blue-500 focus:bg-white" />
                        </div>
                    </div>
                    <div>
                        <label class="block text-xs font-bold text-slate-700 mb-1">Alamat Gudang / Titik Muat</label>
                        <textarea v-model="form.address" rows="2" required placeholder="Kawasan Industri Marunda Blok C No. 12"
                            class="w-full px-3 py-2 bg-slate-50 border border-slate-200 rounded-xl text-xs outline-none focus:ring-2 focus:ring-blue-500 focus:bg-white"></textarea>
                    </div>
                    <div class="flex justify-end gap-2 pt-3 border-t border-slate-100">
                        <button type="button" @click="closeModal" class="px-4 py-2 bg-slate-100 hover:bg-slate-200 text-slate-700 text-xs font-bold rounded-xl">Batal</button>
                        <button type="submit" :disabled="isSubmitting" class="px-5 py-2 bg-blue-600 hover:bg-blue-700 text-white text-xs font-bold rounded-xl shadow-xs disabled:opacity-50">
                            {{ isSubmitting ? 'Menyimpan...' : 'Simpan Pelanggan' }}
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </div>
</template>

