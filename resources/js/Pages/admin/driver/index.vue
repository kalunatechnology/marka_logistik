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
    drivers: Array,
    stats: Object,
    filters: Object
});

const search = ref(props.filters?.search || '');
const filterStatus = ref('ALL');
const isModalOpen = ref(false);
const isSubmitting = ref(false);

const form = reactive({
    name: '',
    nip: '',
    no_sim: '',
    sim_type: 'SIM B2 Umum',
    phone: '',
    emergency_contact: '',
    status: 'Siap Jalan',
    assigned_truck: ''
});

const resetForm = () => {
    form.name = '';
    form.nip = '';
    form.no_sim = '';
    form.sim_type = 'SIM B2 Umum';
    form.phone = '';
    form.emergency_contact = '';
    form.status = 'Siap Jalan';
    form.assigned_truck = '';
};

const submitForm = () => {
    if (!form.name || !form.phone) {
        alert('Mohon isi nama lengkap dan nomor telepon driver.');
        return;
    }

    isSubmitting.value = true;
    Inertia.post(route('driver.store'), form, {
        onSuccess: () => {
            isModalOpen.value = false;
            resetForm();
        },
        onFinish: () => {
            isSubmitting.value = false;
        }
    });
};

const deleteDriver = (id, name) => {
    if (confirm(`Apakah Anda yakin ingin menghapus driver "${name}"?`)) {
        Inertia.delete(route('driver.destroy', id));
    }
};

const filteredDrivers = computed(() => {
    let list = props.drivers || [];
    if (search.value) {
        const q = search.value.toLowerCase();
        list = list.filter(d => d.name.toLowerCase().includes(q) || d.nip.toLowerCase().includes(q) || (d.assigned_truck && d.assigned_truck.toLowerCase().includes(q)));
    }
    if (filterStatus.value !== 'ALL') {
        list = list.filter(d => d.status === filterStatus.value);
    }
    return list;
});
</script>

<template>
    <Head title="Data Driver - BSP Track" />
    <div class="space-y-6">
        <div class="flex flex-col md:flex-row md:items-center justify-between gap-4 bg-white p-5 rounded-2xl border border-slate-200 shadow-sm">
            <div>
                <div class="flex items-center gap-2">
                    <span class="px-2.5 py-0.5 rounded-full text-xs font-bold bg-blue-100 text-blue-700">BSP Track</span>
                    <span class="text-xs text-slate-400">•</span>
                    <span class="text-xs font-semibold text-slate-500">Human Resources</span>
                </div>
                <h1 class="text-2xl font-black text-slate-900 mt-1">Data Driver & Pengemudi</h1>
                <p class="text-xs text-slate-500 mt-0.5">Database pengemudi resmi BSP, status penugasan truk, kualifikasi SIM, dan performa rating.</p>
            </div>
            <button @click="isModalOpen = true"
                type="button"
                class="px-4 py-2.5 bg-blue-600 hover:bg-blue-700 active:scale-95 text-white text-xs font-bold rounded-xl shadow-sm transition-all flex items-center gap-2 cursor-pointer">
                <svg class="w-4 h-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5"><path d="M12 5v14M5 12h14"/></svg>
                Registrasi Driver Baru
            </button>
        </div>

        <!-- Metric Stat Cards -->
        <div class="grid grid-cols-2 sm:grid-cols-4 gap-4">
            <div class="bg-white p-4 rounded-2xl border border-slate-200 shadow-xs">
                <span class="text-xs font-medium text-slate-400">Total Pengemudi</span>
                <div class="text-2xl font-black text-slate-900 mt-1">{{ stats?.total || 0 }} Orang</div>
            </div>
            <div class="bg-white p-4 rounded-2xl border border-slate-200 shadow-xs">
                <span class="text-xs font-medium text-slate-400">Sedang Jalan (On Duty)</span>
                <div class="text-2xl font-black text-blue-600 mt-1">{{ stats?.on_duty || 0 }} Orang</div>
            </div>
            <div class="bg-white p-4 rounded-2xl border border-slate-200 shadow-xs">
                <span class="text-xs font-medium text-slate-400">Standby (Siap Jalan)</span>
                <div class="text-2xl font-black text-emerald-600 mt-1">{{ stats?.standby || 0 }} Orang</div>
            </div>
            <div class="bg-white p-4 rounded-2xl border border-slate-200 shadow-xs">
                <span class="text-xs font-medium text-slate-400">Sedang Istirahat / Off</span>
                <div class="text-2xl font-black text-slate-500 mt-1">{{ stats?.off || 0 }} Orang</div>
            </div>
        </div>

        <div class="bg-white p-4 rounded-2xl border border-slate-200 shadow-xs flex flex-col sm:flex-row items-center justify-between gap-3">
            <div class="relative w-full sm:w-80">
                <input v-model="search" type="text" placeholder="Cari nama, NIP, truk..."
                    class="w-full pl-9 pr-4 py-2 bg-slate-50 border border-slate-200 rounded-xl text-xs focus:ring-2 focus:ring-blue-500 focus:bg-white transition-all outline-none" />
                <svg class="w-4 h-4 text-slate-400 absolute left-3 top-2.5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><circle cx="11" cy="11" r="8"/><path d="m21 21-4.35-4.35"/></svg>
            </div>
            <div class="flex items-center gap-2 w-full sm:w-auto">
                <span class="text-xs text-slate-500 font-medium">Status:</span>
                <select v-model="filterStatus" class="px-3 py-2 bg-slate-50 border border-slate-200 rounded-xl text-xs font-semibold outline-none">
                    <option value="ALL">Semua Status</option>
                    <option value="On Duty">On Duty</option>
                    <option value="Siap Jalan">Siap Jalan</option>
                    <option value="Istirahat">Istirahat</option>
                </select>
            </div>
        </div>

        <div class="bg-white rounded-2xl border border-slate-200 shadow-xs overflow-hidden">
            <div class="overflow-x-auto">
                <table class="w-full text-left text-xs">
                    <thead class="bg-slate-50/80 text-slate-500 font-bold border-b border-slate-200 uppercase tracking-wider">
                        <tr>
                            <th class="py-3.5 px-4">NIP Driver</th>
                            <th class="py-3.5 px-4">Nama Lengkap</th>
                            <th class="py-3.5 px-4">Golongan SIM</th>
                            <th class="py-3.5 px-4">Nomor HP</th>
                            <th class="py-3.5 px-4">Unit Truk Assigned</th>
                            <th class="py-3.5 px-4">Status</th>
                            <th class="py-3.5 px-4">Rating</th>
                            <th class="py-3.5 px-4">Total Trip</th>
                            <th class="py-3.5 px-4 text-center">Aksi</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100 text-slate-700 font-medium">
                        <tr v-for="d in filteredDrivers" :key="d.id" class="hover:bg-slate-50/60 transition-colors">
                            <td class="py-3.5 px-4 font-mono font-bold text-blue-600">{{ d.nip }}</td>
                            <td class="py-3.5 px-4 font-bold text-slate-900 flex items-center gap-2">
                                <div class="w-7 h-7 rounded-full bg-slate-200 flex items-center justify-center text-[10px] font-black text-slate-700">
                                    {{ d.name.charAt(0) }}
                                </div>
                                {{ d.name }}
                            </td>
                            <td class="py-3.5 px-4 font-semibold text-slate-700">{{ d.sim_type }}</td>
                            <td class="py-3.5 px-4 font-mono text-slate-700">{{ d.phone }}</td>
                            <td class="py-3.5 px-4 font-mono font-bold text-slate-900">
                                <span v-if="d.assigned_truck" class="px-2 py-0.5 rounded bg-slate-100 border border-slate-200">
                                    {{ d.assigned_truck }}
                                </span>
                                <span v-else class="text-slate-400 font-normal italic">- Belum ditugaskan -</span>
                            </td>
                            <td class="py-3.5 px-4">
                                <span class="px-2.5 py-0.5 rounded-full text-xs font-bold"
                                    :class="{
                                        'bg-blue-100 text-blue-700': d.status === 'On Duty',
                                        'bg-emerald-100 text-emerald-700': d.status === 'Siap Jalan',
                                        'bg-slate-100 text-slate-600': d.status === 'Istirahat'
                                    }">
                                    {{ d.status }}
                                </span>
                            </td>
                            <td class="py-3.5 px-4 font-bold text-amber-600">⭐ {{ d.rating }}</td>
                            <td class="py-3.5 px-4 font-bold text-slate-800">{{ d.trips_completed }} Trip</td>
                            <td class="py-3.5 px-4 text-center">
                                <button @click="deleteDriver(d.id, d.name)"
                                    type="button"
                                    title="Hapus Driver"
                                    class="p-1 text-slate-400 hover:text-rose-600 transition-colors">
                                    <svg class="w-3.5 h-3.5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><polyline points="3 6 5 6 21 6"></polyline><path d="M19 6v14a2 2 0 0 1-2 2H7a2 2 0 0 1-2-2V6m3 0V4a2 2 0 0 1 2-2h4a2 2 0 0 1 2 2v2"></path></svg>
                                </button>
                            </td>
                        </tr>
                    </tbody>
                </table>
            </div>
        </div>

        <!-- Modal Registrasi Driver Baru -->
        <div v-if="isModalOpen" class="fixed inset-0 z-50 flex items-center justify-center p-4 bg-slate-900/60 backdrop-blur-xs">
            <div class="bg-white rounded-2xl max-w-lg w-full p-6 shadow-2xl border border-slate-200 animate-in fade-in zoom-in-95 duration-150">
                <div class="flex items-center justify-between border-b border-slate-100 pb-3 mb-4">
                    <div class="flex items-center gap-2">
                        <div class="w-8 h-8 rounded-lg bg-blue-100 text-blue-600 flex items-center justify-center font-bold">
                            👨‍✈️
                        </div>
                        <div>
                            <h3 class="font-black text-base text-slate-900">Registrasi Driver Baru</h3>
                            <p class="text-[11px] text-slate-500">Input biodata supir dan kualifikasi lisensi mengemudi.</p>
                        </div>
                    </div>
                    <button @click="isModalOpen = false" type="button" class="text-slate-400 hover:text-slate-600 p-1">
                        <svg class="w-5 h-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><line x1="18" y1="6" x2="6" y2="18"></line><line x1="6" y1="6" x2="18" y2="18"></line></svg>
                    </button>
                </div>

                <form @submit.prevent="submitForm" class="space-y-3.5">
                    <div>
                        <label class="block text-xs font-bold text-slate-700 mb-1">Nama Lengkap Driver <span class="text-rose-500">*</span></label>
                        <input v-model="form.name" type="text" placeholder="Budi Santoso" required
                            class="w-full px-3 py-2 text-xs bg-slate-50 border border-slate-200 rounded-xl focus:ring-2 focus:ring-blue-500 focus:bg-white outline-none" />
                    </div>

                    <div class="grid grid-cols-2 gap-3">
                        <div>
                            <label class="block text-xs font-bold text-slate-700 mb-1">Golongan SIM <span class="text-rose-500">*</span></label>
                            <select v-model="form.sim_type" required
                                class="w-full px-3 py-2 text-xs bg-slate-50 border border-slate-200 rounded-xl focus:ring-2 focus:ring-blue-500 focus:bg-white outline-none">
                                <option value="SIM B2 Umum">SIM B2 Umum (Tronton/Trailer)</option>
                                <option value="SIM B1 Umum">SIM B1 Umum (CDD/Fuso)</option>
                                <option value="SIM A Umum">SIM A Umum (Blind Van)</option>
                            </select>
                        </div>
                        <div>
                            <label class="block text-xs font-bold text-slate-700 mb-1">No. SIM</label>
                            <input v-model="form.no_sim" type="text" placeholder="Auto / SIM-882190..."
                                class="w-full px-3 py-2 text-xs bg-slate-50 border border-slate-200 rounded-xl focus:ring-2 focus:ring-blue-500 focus:bg-white outline-none font-mono" />
                        </div>
                    </div>

                    <div class="grid grid-cols-2 gap-3">
                        <div>
                            <label class="block text-xs font-bold text-slate-700 mb-1">No. HP / WhatsApp <span class="text-rose-500">*</span></label>
                            <input v-model="form.phone" type="text" placeholder="+62 812-..." required
                                class="w-full px-3 py-2 text-xs bg-slate-50 border border-slate-200 rounded-xl focus:ring-2 focus:ring-blue-500 focus:bg-white outline-none font-mono" />
                        </div>
                        <div>
                            <label class="block text-xs font-bold text-slate-700 mb-1">Status Awal</label>
                            <select v-model="form.status"
                                class="w-full px-3 py-2 text-xs bg-slate-50 border border-slate-200 rounded-xl focus:ring-2 focus:ring-blue-500 focus:bg-white outline-none">
                                <option value="Siap Jalan">Siap Jalan (Standby)</option>
                                <option value="On Duty">On Duty (Dalam Perjalanan)</option>
                                <option value="Istirahat">Istirahat / Off</option>
                            </select>
                        </div>
                    </div>

                    <div class="grid grid-cols-2 gap-3">
                        <div>
                            <label class="block text-xs font-bold text-slate-700 mb-1">Truk Ditugaskan</label>
                            <input v-model="form.assigned_truck" type="text" placeholder="B 9201 TXL"
                                class="w-full px-3 py-2 text-xs bg-slate-50 border border-slate-200 rounded-xl focus:ring-2 focus:ring-blue-500 focus:bg-white outline-none font-mono" />
                        </div>
                        <div>
                            <label class="block text-xs font-bold text-slate-700 mb-1">Kontak Darurat</label>
                            <input v-model="form.emergency_contact" type="text" placeholder="Nama & No HP Keluarga"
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
                            <span v-else>Simpan Data Driver</span>
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </div>
</template>
