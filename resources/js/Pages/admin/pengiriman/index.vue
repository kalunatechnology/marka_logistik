<script>
export default {
    layout: AppLayout
}
</script>
<script setup>
import { ref, computed, watch, reactive } from 'vue';
import { array, object, string } from 'vue-types';
import AppLayout from '@/layouts/apps.vue';
import { Head, Link } from '@inertiajs/inertia-vue3';
import { Inertia } from '@inertiajs/inertia';

const props = defineProps({
    filter: object(),
    query: array(),
    modules: array(),
    shipmentsData: array().def([])
});

const search = ref('');
const filterStatus = ref('ALL');
const currentPage = ref(1);
const perPage = 12;

const isModalOpen = ref(false);
const isSubmitting = ref(false);

const form = reactive({
    resi: '',
    sender: '',
    receiver: '',
    origin: 'Jakarta',
    destination: 'Surabaya',
    fleet: 'Fuso Canter Box',
    fleet_plate: '',
    driver: '',
    weight_kg: 2500,
    service_type: 'FTL Kargo Ekspedisi',
    status: 'IN_TRANSIT',
    eta: 'Besok, 18:00 WIB',
    notes: ''
});

const resetForm = () => {
    form.resi = '';
    form.sender = '';
    form.receiver = '';
    form.origin = 'Jakarta';
    form.destination = 'Surabaya';
    form.fleet = 'Fuso Canter Box';
    form.fleet_plate = '';
    form.driver = '';
    form.weight_kg = 2500;
    form.service_type = 'FTL Kargo Ekspedisi';
    form.status = 'IN_TRANSIT';
    form.eta = 'Besok, 18:00 WIB';
    form.notes = '';
};

const submitNewShipment = () => {
    if (!form.sender || !form.receiver || !form.driver) {
        alert('Mohon lengkapi Pengirim, Penerima, dan Nama Supir.');
        return;
    }
    isSubmitting.value = true;
    Inertia.post(route('pengiriman.store'), form, {
        onSuccess: () => {
            isModalOpen.value = false;
            resetForm();
        },
        onFinish: () => {
            isSubmitting.value = false;
        }
    });
};

const fallbackList = [
    {
        id: 1,
        resi: 'BSP-2026-8901',
        sender: 'PT Kimia Farma Tbk',
        receiver: 'RSUP Dr. Sardjito',
        origin: 'Jakarta Barat',
        destination: 'Yogyakarta',
        fleet: 'Fuso Canter Box',
        driver: 'Bambang Sudarsono',
        weight_kg: 4250.00,
        status: 'IN_TRANSIT',
        status_label: 'Dalam Perjalanan',
        created_at: '2026-11-10 09:15:00'
    }
];

const shipments = computed(() => {
    if (props.shipmentsData && props.shipmentsData.length > 0) {
        return props.shipmentsData;
    }
    return fallbackList;
});

const filteredList = computed(() => {
    return shipments.value.filter(s => {
        const matchesStatus = filterStatus.value === 'ALL' || s.status === filterStatus.value;
        const q = search.value.toLowerCase().trim();
        const matchesQuery = !q ||
            s.resi?.toLowerCase().includes(q) ||
            s.sender?.toLowerCase().includes(q) ||
            s.receiver?.toLowerCase().includes(q) ||
            s.origin?.toLowerCase().includes(q) ||
            s.destination?.toLowerCase().includes(q) ||
            s.driver?.toLowerCase().includes(q) ||
            s.fleet?.toLowerCase().includes(q);
        return matchesStatus && matchesQuery;
    });
});

const totalPages = computed(() => {
    return Math.ceil(filteredList.value.length / perPage) || 1;
});

const paginatedList = computed(() => {
    const start = (currentPage.value - 1) * perPage;
    return filteredList.value.slice(start, start + perPage);
});

watch([search, filterStatus], () => {
    currentPage.value = 1;
});

const getStatusBadge = (status) => {
    switch (status) {
        case 'DELIVERED':
            return 'bg-emerald-50 text-emerald-700 border-emerald-200';
        case 'IN_TRANSIT':
            return 'bg-[#EAF6FF] text-[#2649B3] border-[#9FD6FF]';
        case 'SORTING':
            return 'bg-sky-50 text-sky-700 border-sky-200';
        case 'LOADING':
            return 'bg-amber-50 text-amber-700 border-amber-200';
        default:
            return 'bg-slate-100 text-slate-700 border-slate-200';
    }
};

const formatDate = (dateStr) => {
    if (!dateStr) return '-';
    return dateStr.substring(0, 10);
};
</script>

<template>
    <Head title="Daftar Pengiriman - Marka Logistik" />

    <div class="space-y-6">
        <!-- Header -->
        <div class="bg-white rounded-2xl p-6 border border-[#EFEFEF] shadow-card flex flex-col md:flex-row md:items-center justify-between gap-4">
            <div>
                <div class="flex items-center gap-2 mb-1">
                    <span class="px-2 py-0.5 rounded text-[10px] font-bold bg-[#EAF6FF] text-[#2649B3] border border-[#9FD6FF]">DATABASE LOGISTIK</span>
                    <span class="text-[11px] font-bold text-[#4F5050]">Periode: 1 Tahun Terakhir (Nov 2025 - Nov 2026)</span>
                </div>
                <h1 class="text-2xl font-extrabold text-[#090909] tracking-tight">Daftar Pengiriman & Manifest</h1>
                <p class="text-xs text-[#4F5050]">Total {{ shipments.length }} manifest surat jalan terdaftar di database BSP</p>
            </div>
            
            <div class="flex items-center gap-3 flex-wrap">
                <!-- Button to open input modal -->
                <button type="button"
                    @click="isModalOpen = true"
                    class="inline-flex items-center gap-2 px-4 py-2.5 rounded-xl bg-[#2649B3] hover:bg-[#1f3b94] text-white text-xs font-bold transition-all shadow-xs cursor-pointer">
                    <svg class="w-4 h-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5"><line x1="12" y1="5" x2="12" y2="19"></line><line x1="5" y1="12" x2="19" y2="12"></line></svg>
                    <span>+ Input Pengiriman Baru</span>
                </button>

                <Link :href="route('dashboard.index')"
                    class="px-4 py-2.5 rounded-xl bg-[#EAF6FF] text-[#2649B3] border border-[#9FD6FF] text-xs font-bold hover:bg-[#d9ecff] transition-colors">
                    &larr; Dashboard
                </Link>
            </div>
        </div>

        <!-- Filter and Search Card -->
        <div class="bg-white rounded-2xl border border-[#EFEFEF] shadow-card overflow-hidden">
            <div class="p-5 border-b border-[#EFEFEF] flex flex-col md:flex-row md:items-center justify-between gap-4">
                <div class="relative flex-1 max-w-md">
                    <input type="text"
                        v-model="search"
                        placeholder="Cari nomor resi, pengirim, penerima, supir, kota..."
                        class="w-full pl-9 pr-3 py-2 text-xs rounded-xl border border-[#EFEFEF] focus:border-[#2649B3] focus:ring-1 focus:ring-[#2649B3] outline-none" />
                    <svg class="w-4 h-4 text-[#94A3B8] absolute left-3 top-1/2 -translate-y-1/2" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><circle cx="11" cy="11" r="8"></circle><line x1="21" y1="21" x2="16.65" y2="16.65"></line></svg>
                </div>

                <div class="flex items-center gap-2 overflow-x-auto no-scrollbar">
                    <button v-for="tab in [
                        { key: 'ALL', label: 'Semua Status' },
                        { key: 'IN_TRANSIT', label: 'Dalam Perjalanan' },
                        { key: 'SORTING', label: 'Hub Sorting' },
                        { key: 'DELIVERED', label: 'Terkirim' },
                        { key: 'LOADING', label: 'Muat Barang' }
                    ]" :key="tab.key"
                        @click="filterStatus = tab.key"
                        class="px-3 py-1.5 rounded-lg text-xs font-semibold transition-colors cursor-pointer whitespace-nowrap"
                        :class="filterStatus === tab.key
                            ? 'bg-[#2649B3] text-white shadow-xs'
                            : 'bg-[#F8FAFC] text-[#4F5050] hover:bg-[#EAF6FF] hover:text-[#2649B3]'">
                        {{ tab.label }}
                    </button>
                </div>
            </div>

            <!-- Table -->
            <div class="overflow-x-auto">
                <table class="w-full text-left text-xs">
                    <thead class="bg-[#F8FAFC] text-[#4F5050] uppercase text-[10px] font-bold border-b border-[#EFEFEF]">
                        <tr>
                            <th class="px-5 py-3">No. Resi</th>
                            <th class="px-4 py-3">Tanggal</th>
                            <th class="px-4 py-3">Pengirim & Penerima</th>
                            <th class="px-4 py-3">Rute</th>
                            <th class="px-4 py-3">Armada & Supir</th>
                            <th class="px-4 py-3">Bobot</th>
                            <th class="px-4 py-3">Status</th>
                            <th class="px-5 py-3 text-right">Aksi</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-[#EFEFEF]">
                        <tr v-for="item in paginatedList" :key="item.id" class="hover:bg-[#F8FAFC]/70 transition-colors">
                            <td class="px-5 py-3.5">
                                <div class="font-extrabold text-[#2649B3] text-sm">{{ item.resi }}</div>
                                <div class="text-[10px] text-[#94A3B8]">{{ item.service_type || 'Kargo FTL' }}</div>
                            </td>
                            <td class="px-4 py-3.5 text-[#4F5050] whitespace-nowrap font-medium">
                                {{ formatDate(item.created_at) }}
                            </td>
                            <td class="px-4 py-3.5">
                                <div class="font-bold text-[#090909]">{{ item.sender }}</div>
                                <div class="text-[11px] text-[#4F5050]">&rarr; {{ item.receiver }}</div>
                            </td>
                            <td class="px-4 py-3.5">
                                <div class="font-semibold text-[#090909]">{{ item.origin }} &rarr; {{ item.destination }}</div>
                            </td>
                            <td class="px-4 py-3.5">
                                <div class="font-medium text-[#090909]">{{ item.fleet }}</div>
                                <div class="text-[10px] text-[#94A3B8]">Supir: {{ item.driver }}</div>
                            </td>
                            <td class="px-4 py-3.5 font-semibold text-[#090909]">
                                {{ Number(item.weight_kg).toLocaleString() }} Kg
                            </td>
                            <td class="px-4 py-3.5">
                                <span class="inline-flex items-center px-2 py-0.5 rounded-full text-[10px] font-bold border"
                                    :class="getStatusBadge(item.status)">
                                    {{ item.status_label || item.status }}
                                </span>
                            </td>
                            <td class="px-5 py-3.5 text-right">
                                <Link :href="route('pengiriman.tracking', { resi: item.resi })"
                                    class="inline-flex items-center gap-1 px-3 py-1 rounded-lg text-xs font-bold text-[#2649B3] bg-[#EAF6FF] hover:bg-[#dbeeff] border border-[#9FD6FF] transition-colors">
                                    <span>Lacak</span>
                                    <svg class="w-3 h-3" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5"><polyline points="9 18 15 12 9 6"></polyline></svg>
                                </Link>
                            </td>
                        </tr>
                        <tr v-if="filteredList.length === 0">
                            <td colspan="8" class="px-5 py-8 text-center text-[#4F5050]">
                                Tidak ada data pengiriman yang ditemukan.
                            </td>
                        </tr>
                    </tbody>
                </table>
            </div>

            <!-- Footer Pagination Controls -->
            <div class="p-4 border-t border-[#EFEFEF] bg-[#FDFDFD] flex flex-col sm:flex-row sm:items-center justify-between gap-3 text-xs text-[#4F5050]">
                <span>Menampilkan halaman {{ currentPage }} dari {{ totalPages }} (Total {{ filteredList.length }} pengiriman)</span>
                
                <div class="flex items-center gap-2">
                    <button type="button"
                        :disabled="currentPage === 1"
                        @click="currentPage--"
                        class="px-3 py-1.5 rounded-lg border border-[#EFEFEF] bg-white font-semibold text-[#4F5050] hover:bg-[#EAF6FF] hover:text-[#2649B3] disabled:opacity-40 disabled:cursor-not-allowed cursor-pointer transition-colors">
                        &larr; Sebelumnya
                    </button>
                    <span class="px-2 font-bold text-[#2649B3]">{{ currentPage }} / {{ totalPages }}</span>
                    <button type="button"
                        :disabled="currentPage >= totalPages"
                        @click="currentPage++"
                        class="px-3 py-1.5 rounded-lg border border-[#EFEFEF] bg-white font-semibold text-[#4F5050] hover:bg-[#EAF6FF] hover:text-[#2649B3] disabled:opacity-40 disabled:cursor-not-allowed cursor-pointer transition-colors">
                        Selanjutnya &rarr;
                    </button>
                </div>
            </div>
        </div>

        <!-- MODAL FORM: INPUT PENGIRIMAN BARU -->
        <div v-if="isModalOpen" class="fixed inset-0 z-50 flex items-center justify-center p-4 bg-slate-900/40 backdrop-blur-xs">
            <div class="bg-white rounded-2xl max-w-2xl w-full border border-[#EFEFEF] shadow-2xl overflow-hidden flex flex-col max-h-[90vh]">
                <!-- Modal Header -->
                <div class="p-5 border-b border-[#EFEFEF] flex items-center justify-between bg-[#FDFDFD]">
                    <div class="flex items-center gap-2">
                        <img src="/brand/marka-logomark-blue.svg" class="w-5 h-5" alt="Marka" />
                        <h2 class="text-base font-bold text-[#090909]">Input Pengiriman / Manifest Baru</h2>
                    </div>
                    <button type="button" @click="isModalOpen = false" class="text-slate-400 hover:text-slate-600 p-1">
                        <svg class="w-5 h-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><line x1="18" y1="6" x2="6" y2="18"></line><line x1="6" y1="18" x2="18" y2="18"></line></svg>
                    </button>
                </div>

                <!-- Modal Body Form -->
                <div class="p-6 overflow-y-auto space-y-4 text-xs">
                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                        <div>
                            <label class="block font-bold text-[#090909] mb-1">Perusahaan Pengirim (Sender) *</label>
                            <input type="text" v-model="form.sender" placeholder="Contoh: PT Kalbe Farma Tbk" class="w-full px-3 py-2 border border-[#EFEFEF] rounded-xl outline-none focus:border-[#2649B3]" required />
                        </div>
                        <div>
                            <label class="block font-bold text-[#090909] mb-1">Kota Asal (Origin) *</label>
                            <input type="text" v-model="form.origin" placeholder="Contoh: Jakarta Barat" class="w-full px-3 py-2 border border-[#EFEFEF] rounded-xl outline-none focus:border-[#2649B3]" required />
                        </div>
                        <div>
                            <label class="block font-bold text-[#090909] mb-1">Perusahaan Penerima (Receiver) *</label>
                            <input type="text" v-model="form.receiver" placeholder="Contoh: RSUP Dr. Sardjito" class="w-full px-3 py-2 border border-[#EFEFEF] rounded-xl outline-none focus:border-[#2649B3]" required />
                        </div>
                        <div>
                            <label class="block font-bold text-[#090909] mb-1">Kota Tujuan (Destination) *</label>
                            <input type="text" v-model="form.destination" placeholder="Contoh: Yogyakarta" class="w-full px-3 py-2 border border-[#EFEFEF] rounded-xl outline-none focus:border-[#2649B3]" required />
                        </div>
                        <div>
                            <label class="block font-bold text-[#090909] mb-1">Jenis Armada (Fleet)</label>
                            <select v-model="form.fleet" class="w-full px-3 py-2 border border-[#EFEFEF] rounded-xl outline-none focus:border-[#2649B3]">
                                <option value="Fuso Canter Box">Fuso Canter Box</option>
                                <option value="Hino Wingbox 30ft">Hino Wingbox 30ft</option>
                                <option value="Isuzu Elf CDD Box">Isuzu Elf CDD Box</option>
                                <option value="Trailer 40ft Flatbed Box">Trailer 40ft Flatbed Box</option>
                                <option value="Thermo King Cold Box">Thermo King Cold Box</option>
                                <option value="Mitsubishi Colt Diesel CDE">Mitsubishi Colt Diesel CDE</option>
                            </select>
                        </div>
                        <div>
                            <label class="block font-bold text-[#090909] mb-1">Nomor Plat Polisi</label>
                            <input type="text" v-model="form.fleet_plate" placeholder="Contoh: B 9182 UEK" class="w-full px-3 py-2 border border-[#EFEFEF] rounded-xl outline-none focus:border-[#2649B3]" />
                        </div>
                        <div>
                            <label class="block font-bold text-[#090909] mb-1">Nama Supir (Driver) *</label>
                            <input type="text" v-model="form.driver" placeholder="Contoh: Bambang Sudarsono" class="w-full px-3 py-2 border border-[#EFEFEF] rounded-xl outline-none focus:border-[#2649B3]" required />
                        </div>
                        <div>
                            <label class="block font-bold text-[#090909] mb-1">Bobot Muatan (Kg) *</label>
                            <input type="number" v-model="form.weight_kg" placeholder="Contoh: 3500" class="w-full px-3 py-2 border border-[#EFEFEF] rounded-xl outline-none focus:border-[#2649B3]" required />
                        </div>
                        <div>
                            <label class="block font-bold text-[#090909] mb-1">Status Awal</label>
                            <select v-model="form.status" class="w-full px-3 py-2 border border-[#EFEFEF] rounded-xl outline-none focus:border-[#2649B3]">
                                <option value="IN_TRANSIT">Dalam Perjalanan (In Transit)</option>
                                <option value="SORTING">Di Hub / Sorting</option>
                                <option value="LOADING">Proses Muat Barang (Loading)</option>
                            </select>
                        </div>
                        <div>
                            <label class="block font-bold text-[#090909] mb-1">Estimasi Tiba (ETA)</label>
                            <input type="text" v-model="form.eta" placeholder="Contoh: Besok, 18:00 WIB" class="w-full px-3 py-2 border border-[#EFEFEF] rounded-xl outline-none focus:border-[#2649B3]" />
                        </div>
                    </div>

                    <div>
                        <label class="block font-bold text-[#090909] mb-1">Catatan Khusus Muatan</label>
                        <textarea v-model="form.notes" rows="2" placeholder="Catatan penanganan, segel kargo, suhu reefer, dll..." class="w-full px-3 py-2 border border-[#EFEFEF] rounded-xl outline-none focus:border-[#2649B3]"></textarea>
                    </div>
                </div>

                <!-- Modal Footer -->
                <div class="p-4 border-t border-[#EFEFEF] bg-[#FDFDFD] flex items-center justify-end gap-2">
                    <button type="button" @click="isModalOpen = false" class="px-4 py-2 rounded-xl border border-[#EFEFEF] text-[#4F5050] font-semibold text-xs hover:bg-slate-100 transition-colors">
                        Batal
                    </button>
                    <button type="button" @click="submitNewShipment" :disabled="isSubmitting" class="px-4 py-2 rounded-xl bg-[#2649B3] hover:bg-[#1f3b94] text-white font-bold text-xs transition-colors shadow-xs flex items-center gap-2 disabled:opacity-50">
                        <span v-if="isSubmitting">Menyimpan...</span>
                        <span v-else>Simpan Manifest & Rilis Resi</span>
                    </button>
                </div>
            </div>
        </div>
    </div>
</template>
