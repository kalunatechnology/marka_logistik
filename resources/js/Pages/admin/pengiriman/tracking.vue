<script>
export default {
    layout: AppLayout
}
</script>
<script setup>
import { ref, computed, reactive } from 'vue';
import { array, object, string } from 'vue-types';
import AppLayout from '@/layouts/apps.vue';
import { Head, Link } from '@inertiajs/inertia-vue3';
import { Inertia } from '@inertiajs/inertia';

const props = defineProps({
    filter: object(),
    query: array(),
    modules: array(),
    shipment: object(),
    allResi: array().def([])
});

const isCheckpointModalOpen = ref(false);
const isUpdating = ref(false);

const checkpointForm = reactive({
    status: 'DALAM PERJALANAN',
    location: '',
    description: ''
});

const defaultShipment = {
    resi: 'BSP-2026-8901',
    sender: 'PT Kimia Farma Tbk',
    sender_address: 'Cengkareng, Jakarta Barat, DKI Jakarta',
    sender_phone: '+62 812-9844-1290 (Bagas Pratama)',
    receiver: 'RSUP Dr. Sardjito',
    receiver_address: 'Sleman, D.I. Yogyakarta 55281',
    receiver_phone: '+62 274-587333 (Instalasi Farmasi Lt. 2)',
    fleet: 'Fuso Canter Box',
    fleet_plate: 'B 9182 UEK',
    driver: 'Bambang Sudarsono',
    service_type: 'Kargo Ekspedisi FTL (Full Truckload) • Pengiriman Terjadwal',
    status: 'IN_TRANSIT',
    status_label: 'Dalam Perjalanan (In Transit)',
    eta: 'Hari ini, 20:30 WIB',
    checkpoints: [
        {
            status: 'DALAM PERJALANAN',
            location: 'Tol Cipali KM 102 - Subang, Jawa Barat',
            timestamp: '10 Nov 2026 - 14:48 WIB',
            description: 'Armada melewati checkpoint gerbang tol dan melanjutkan rute menuju Jawa Tengah.',
            isCompleted: true,
            isCurrent: true
        },
        {
            status: 'BERANGKAT DARI HUB',
            location: 'Sorting Hub Utama Cakung, Jakarta Timur',
            timestamp: '10 Nov 2026 - 11:20 WIB',
            description: 'Muatan telah diverifikasi dan disegel. Berangkat dengan Surat Jalan SJ-BSP-8901.',
            isCompleted: true,
            isCurrent: false
        }
    ]
};

const current = computed(() => {
    if (props.shipment && props.shipment.resi) {
        return {
            ...defaultShipment,
            ...props.shipment,
            checkpoints: Array.isArray(props.shipment.checkpoints)
                ? props.shipment.checkpoints
                : (typeof props.shipment.checkpoints === 'string'
                    ? JSON.parse(props.shipment.checkpoints)
                    : defaultShipment.checkpoints)
        };
    }
    return defaultShipment;
});

const timeline = computed(() => {
    return current.value.checkpoints || defaultShipment.checkpoints;
});

const submitCheckpoint = () => {
    if (!checkpointForm.location || !checkpointForm.description) {
        alert('Mohon isi lokasi dan deskripsi checkpoint.');
        return;
    }
    isUpdating.value = true;
    Inertia.post(route('pengiriman.checkpoint', { resi: current.value.resi }), checkpointForm, {
        onSuccess: () => {
            isCheckpointModalOpen.value = false;
            checkpointForm.location = '';
            checkpointForm.description = '';
        },
        onFinish: () => {
            isUpdating.value = false;
        }
    });
};
</script>

<template>
    <Head :title="`Tracking Manifest ${current.resi} - Marka Logistik`" />

    <div class="space-y-6">
        <!-- Header -->
        <div class="bg-white rounded-2xl p-6 border border-[#EFEFEF] shadow-card flex flex-col md:flex-row md:items-center justify-between gap-4">
            <div class="space-y-1">
                <div class="flex items-center gap-2">
                    <span class="px-2 py-0.5 rounded text-[10px] font-bold bg-[#EAF6FF] text-[#2649B3] border border-[#9FD6FF]">PELACAKAN REALTIME</span>
                    <span class="inline-flex items-center gap-1 px-2 py-0.5 rounded-full text-[10px] font-bold bg-blue-50 text-[#2649B3] border border-blue-200">
                        <span class="w-1.5 h-1.5 rounded-full bg-[#2649B3] animate-pulse"></span>
                        Aktif
                    </span>
                </div>
                <div class="flex items-center gap-3 flex-wrap">
                    <h1 class="text-2xl sm:text-3xl font-extrabold text-[#090909] tracking-tight">Resi: {{ current.resi }}</h1>
                    <span class="px-2.5 py-1 rounded-full text-xs font-bold bg-[#EAF6FF] text-[#2649B3] border border-[#9FD6FF]">
                        {{ current.status_label || current.status }}
                    </span>
                </div>
                <p class="text-xs text-[#4F5050]">Layanan: {{ current.service_type }}</p>
            </div>

            <div class="flex items-center gap-3 flex-wrap">
                <!-- Update checkpoint button -->
                <button type="button"
                    @click="isCheckpointModalOpen = true"
                    class="inline-flex items-center gap-2 px-4 py-2 rounded-xl bg-[#2649B3] hover:bg-[#1f3b94] text-white text-xs font-bold transition-all shadow-xs cursor-pointer">
                    <svg class="w-4 h-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5"><polyline points="22 12 18 12 15 21 9 3 6 12 2 12"></polyline></svg>
                    <span>+ Update Checkpoint</span>
                </button>

                <Link :href="route('dashboard.index')"
                    class="px-4 py-2 rounded-xl bg-[#F8FAFC] text-[#4F5050] hover:text-[#2649B3] hover:bg-[#EAF6FF] border border-[#EFEFEF] text-xs font-bold transition-colors">
                    &larr; Dashboard
                </Link>
                <Link :href="route('pengiriman.index')"
                    class="px-4 py-2 rounded-xl bg-[#EAF6FF] text-[#2649B3] border border-[#9FD6FF] text-xs font-bold transition-colors">
                    Semua Manifest
                </Link>
            </div>
        </div>

        <!-- Quick Switcher Bar for Available Shipments in DB -->
        <div v-if="allResi && allResi.length > 0" class="bg-white rounded-2xl p-3 border border-[#EFEFEF] shadow-card flex items-center gap-2 overflow-x-auto no-scrollbar">
            <span class="text-xs font-bold text-[#4F5050] whitespace-nowrap pl-2">Pilih Resi:</span>
            <Link v-for="r in allResi" :key="r.resi"
                :href="route('pengiriman.tracking', { resi: r.resi })"
                class="px-3 py-1 rounded-lg text-xs font-semibold whitespace-nowrap transition-colors"
                :class="r.resi === current.resi
                    ? 'bg-[#2649B3] text-white shadow-xs font-bold'
                    : 'bg-[#F8FAFC] text-[#4F5050] hover:bg-[#EAF6FF] hover:text-[#2649B3]'">
                {{ r.resi }} ({{ r.destination }})
            </Link>
        </div>

        <!-- 3 Info Summary Cards (Pengirim, Penerima, Armada) -->
        <div class="grid grid-cols-1 md:grid-cols-3 gap-4">
            <!-- Pengirim -->
            <div class="bg-white rounded-2xl p-5 border border-[#EFEFEF] shadow-card">
                <div class="flex items-center gap-2 text-xs font-bold text-[#4F5050] uppercase mb-2">
                    <svg class="w-4 h-4 text-[#2649B3]" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M21 10c0 7-9 13-9 13s-9-6-9-13a9 9 0 0 1 18 0z"></path><circle cx="12" cy="10" r="3"></circle></svg>
                    <span>Pengirim (Origin)</span>
                </div>
                <div class="font-extrabold text-sm text-[#090909]">{{ current.sender }}</div>
                <div class="text-xs text-[#4F5050] mt-1">{{ current.sender_address || current.origin }}</div>
                <div class="text-[11px] text-[#94A3B8] mt-2">Kontak: {{ current.sender_phone || '-' }}</div>
            </div>

            <!-- Penerima -->
            <div class="bg-white rounded-2xl p-5 border border-[#EFEFEF] shadow-card">
                <div class="flex items-center gap-2 text-xs font-bold text-[#4F5050] uppercase mb-2">
                    <svg class="w-4 h-4 text-emerald-600" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><circle cx="12" cy="12" r="10"></circle><polyline points="12 6 12 12 14 14"></polyline></svg>
                    <span>Tujuan (Destination)</span>
                </div>
                <div class="font-extrabold text-sm text-[#090909]">{{ current.receiver }}</div>
                <div class="text-xs text-[#4F5050] mt-1">{{ current.receiver_address || current.destination }}</div>
                <div class="text-[11px] text-[#94A3B8] mt-2">Kontak: {{ current.receiver_phone || '-' }}</div>
            </div>

            <!-- Armada & Driver -->
            <div class="bg-white rounded-2xl p-5 border border-[#EFEFEF] shadow-card">
                <div class="flex items-center gap-2 text-xs font-bold text-[#4F5050] uppercase mb-2">
                    <svg class="w-4 h-4 text-[#2649B3]" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><rect x="1" y="3" width="15" height="13"></rect><polygon points="16 8 20 8 23 11 23 16 16 16 16 8"></polygon><circle cx="5.5" cy="18.5" r="2.5"></circle><circle cx="18.5" cy="18.5" r="2.5"></circle></svg>
                    <span>Armada & Pengemudi</span>
                </div>
                <div class="font-extrabold text-sm text-[#090909]">{{ current.fleet_plate || current.fleet }} • {{ current.fleet }}</div>
                <div class="text-xs text-[#4F5050] mt-1">Driver: {{ current.driver }} <span v-if="current.driver_phone">({{ current.driver_phone }})</span></div>
                <div class="text-[11px] text-emerald-600 font-semibold mt-2">GPS Tracker: Online (Progress: {{ current.progress || 50 }}%)</div>
            </div>
        </div>

        <!-- Tracking Timeline Section -->
        <div class="bg-white rounded-2xl border border-[#EFEFEF] shadow-card p-6">
            <div class="flex items-center justify-between mb-6 pb-4 border-b border-[#EFEFEF]">
                <div>
                    <h2 class="text-base font-bold text-[#090909]">Riwayat Perjalanan & Checkpoint Realtime</h2>
                    <p class="text-xs text-[#4F5050]">Status log verifikasi setiap gerbang dan stasiun sortir logistik</p>
                </div>
                <div class="text-right">
                    <span class="text-[11px] font-semibold text-[#4F5050]">Perkiraan Waktu Tiba (ETA):</span>
                    <div class="text-sm font-extrabold text-[#2649B3]">{{ current.eta }}</div>
                </div>
            </div>

            <div class="relative pl-6 space-y-8 before:content-[''] before:absolute before:left-3 before:top-2 before:bottom-2 before:w-0.5 before:bg-[#E2E8F0]">
                <div v-for="(item, idx) in timeline" :key="idx" class="relative group">
                    <!-- Dot indicator -->
                    <span v-if="item.isCurrent"
                        class="absolute -left-[30px] top-0.5 w-4 h-4 rounded-full border-2 border-white bg-[#2649B3] ring-4 ring-[#EAF6FF]">
                    </span>
                    <span v-else-if="item.isCompleted"
                        class="absolute -left-[28px] top-1 w-3 h-3 rounded-full border-2 border-white bg-emerald-500">
                    </span>
                    <span v-else
                        class="absolute -left-[28px] top-1 w-3 h-3 rounded-full border-2 border-white bg-slate-300">
                    </span>

                    <div class="space-y-1">
                        <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-1">
                            <div class="flex items-center gap-2">
                                <span class="text-xs font-black tracking-tight"
                                    :class="item.isCurrent ? 'text-[#2649B3]' : (item.isCompleted ? 'text-[#090909]' : 'text-[#94A3B8]')">
                                    {{ item.status }}
                                </span>
                                <span v-if="item.isCurrent" class="px-2 py-0.2 rounded-full text-[9px] font-bold bg-[#EAF6FF] text-[#2649B3] border border-[#9FD6FF]">
                                    Lokasi Terkini
                                </span>
                            </div>
                            <span class="text-[11px] font-medium text-[#4F5050]">{{ item.timestamp }}</span>
                        </div>
                        <div class="text-xs font-bold text-[#090909]">{{ item.location }}</div>
                        <p class="text-xs text-[#4F5050] leading-relaxed">{{ item.description }}</p>
                    </div>
                </div>
            </div>
        </div>

        <!-- MODAL: UPDATE CHECKPOINT -->
        <div v-if="isCheckpointModalOpen" class="fixed inset-0 z-50 flex items-center justify-center p-4 bg-slate-900/40 backdrop-blur-xs">
            <div class="bg-white rounded-2xl max-w-lg w-full border border-[#EFEFEF] shadow-2xl overflow-hidden flex flex-col">
                <div class="p-5 border-b border-[#EFEFEF] flex items-center justify-between bg-[#FDFDFD]">
                    <h2 class="text-base font-bold text-[#090909]">Perbarui Checkpoint Resi: {{ current.resi }}</h2>
                    <button type="button" @click="isCheckpointModalOpen = false" class="text-slate-400 hover:text-slate-600 p-1">
                        <svg class="w-5 h-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><line x1="18" y1="6" x2="6" y2="18"></line><line x1="6" y1="18" x2="18" y2="18"></line></svg>
                    </button>
                </div>
                <div class="p-6 space-y-4 text-xs">
                    <div>
                        <label class="block font-bold text-[#090909] mb-1">Status Checkpoint</label>
                        <select v-model="checkpointForm.status" class="w-full px-3 py-2 border border-[#EFEFEF] rounded-xl outline-none focus:border-[#2649B3]">
                            <option value="DALAM PERJALANAN">DALAM PERJALANAN</option>
                            <option value="TIBA DI TRANSIT HUB">TIBA DI TRANSIT HUB</option>
                            <option value="CHECKPOINT REST AREA / GERBANG TOL">CHECKPOINT REST AREA / GERBANG TOL</option>
                            <option value="SELESAI DISERAHKAN (DELIVERED)">SELESAI DISERAHKAN (DELIVERED)</option>
                        </select>
                    </div>
                    <div>
                        <label class="block font-bold text-[#090909] mb-1">Lokasi Checkpoint *</label>
                        <input type="text" v-model="checkpointForm.location" placeholder="Contoh: Gerbang Tol Boyolali KM 482" class="w-full px-3 py-2 border border-[#EFEFEF] rounded-xl outline-none focus:border-[#2649B3]" required />
                    </div>
                    <div>
                        <label class="block font-bold text-[#090909] mb-1">Keterangan Aktivitas *</label>
                        <textarea v-model="checkpointForm.description" rows="3" placeholder="Contoh: Armada melintasi ruas tol Solo-Semarang cuaca cerah..." class="w-full px-3 py-2 border border-[#EFEFEF] rounded-xl outline-none focus:border-[#2649B3]" required></textarea>
                    </div>
                </div>
                <div class="p-4 border-t border-[#EFEFEF] bg-[#FDFDFD] flex items-center justify-end gap-2">
                    <button type="button" @click="isCheckpointModalOpen = false" class="px-4 py-2 rounded-xl border border-[#EFEFEF] text-[#4F5050] font-semibold text-xs hover:bg-slate-100 transition-colors">
                        Batal
                    </button>
                    <button type="button" @click="submitCheckpoint" :disabled="isUpdating" class="px-4 py-2 rounded-xl bg-[#2649B3] hover:bg-[#1f3b94] text-white font-bold text-xs transition-colors shadow-xs disabled:opacity-50">
                        {{ isUpdating ? 'Memproses...' : 'Simpan & Publikasikan Checkpoint' }}
                    </button>
                </div>
            </div>
        </div>

        <!-- Footer brand watermark -->
        <div class="flex flex-col sm:flex-row items-center justify-between text-xs text-[#4F5050] px-2">
            <div class="flex items-center gap-2">
                <img src="/brand/marka-logomark-blue.svg" class="w-4 h-4" alt="Marka" />
                <span class="font-bold text-[#2649B3]">BSP Logistik Monitoring Network</span>
            </div>
            <span>Dilindungi enkripsi sistem identitas Marka &bull; By Arsalynk® 2026</span>
        </div>
    </div>
</template>
