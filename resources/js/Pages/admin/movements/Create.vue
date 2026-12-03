<script>
export default {
    layout: AppLayout,
};
</script>
<script setup>
import { ref, computed, watch } from "vue";
import { Head, Link, useForm, usePage } from "@inertiajs/vue3";
import { array, string } from "vue-types";
import AppLayout from "@/layouts/apps.vue";
import { PlusIcon, TrashIcon, SparklesIcon, MapPinIcon } from "@heroicons/vue/24/outline";
import axios from "axios";
import { notify } from "notiwind";
import VMapRouteEngine from "@/components/VMapRouteEngine/index.vue";

const props = defineProps({
    title: string(),
    profiles: array().def([]),
    locations: array().def([]),
    routeTemplates: array().def([]),
    users: array().def([]),
});

const experience = computed(() => usePage().props.activeAppExperience || {});
const vocab = computed(() => experience.value?.domain_vocabulary || {});

const form = useForm({
    movement_profile_id: props.profiles[0]?.id || "",
    source_doc_type: "DO",
    source_doc_number: "",
    priority: "NORMAL",
    origin_location_id: "",
    origin_label: "",
    origin_lat: null,
    origin_lng: null,
    origin_zone_bin: "",
    destination_location_id: "",
    destination_label: "",
    destination_lat: null,
    destination_lng: null,
    destination_zone_bin: "",
    planned_distance_km: null,
    estimated_duration_min: null,
    route_stops: [],
    route_geometry: null,
    sender_name: "",
    recipient_name: "",
    recipient_contact: "",
    notes: "",
    domain_attributes: {
        min_temp_c: -20,
        max_temp_c: -15,
        project_code: "",
        rma_reason: "",
    },
    transport: {
        transport_mode: "ROAD_OWN_FLEET",
        carrier_name: "",
        vehicle_plate: "",
        driver_name: "",
        seal_number: "",
        reefer_unit_id: "",
    },
    items: [
        {
            item_code: "",
            item_name: "",
            uom: "PCS",
            planned_qty: 1,
            batch_lot_number: "",
            expired_at: "",
            serial_number: "",
            asset_tag: "",
            un_number: "",
            hazard_class: "",
        },
    ],
});

const selectedProfile = computed(
    () => props.profiles.find((p) => Number(p.id) === Number(form.movement_profile_id)) || null
);

const selectedRouteTemplateId = ref("");

const mapStops = ref([
    {
        name: "Lokasi Asal",
        latitude: -6.2088,
        longitude: 106.8456,
        lat: -6.2088,
        lng: 106.8456,
        pool_type: "origin",
        status_pool: false,
    },
    {
        name: "Lokasi Tujuan",
        latitude: -7.2575,
        longitude: 112.7521,
        lat: -7.2575,
        lng: 112.7521,
        pool_type: "destination",
        status_pool: false,
    },
]);

const onOriginLocationChange = () => {
    const loc = props.locations.find((l) => Number(l.id) === Number(form.origin_location_id));
    if (loc) {
        form.origin_label = loc.name;
        if (loc.latitude && loc.longitude) {
            form.origin_lat = parseFloat(loc.latitude);
            form.origin_lng = parseFloat(loc.longitude);
            mapStops.value[0] = {
                ...mapStops.value[0],
                name: loc.name,
                latitude: form.origin_lat,
                longitude: form.origin_lng,
                lat: form.origin_lat,
                lng: form.origin_lng,
            };
        }
    }
};

const onDestinationLocationChange = () => {
    const loc = props.locations.find((l) => Number(l.id) === Number(form.destination_location_id));
    if (loc) {
        form.destination_label = loc.name;
        if (loc.latitude && loc.longitude) {
            form.destination_lat = parseFloat(loc.latitude);
            form.destination_lng = parseFloat(loc.longitude);
            const lastIdx = mapStops.value.length - 1;
            mapStops.value[lastIdx] = {
                ...mapStops.value[lastIdx],
                name: loc.name,
                latitude: form.destination_lat,
                longitude: form.destination_lng,
                lat: form.destination_lat,
                lng: form.destination_lng,
            };
        }
    }
};

const onRouteTemplateChange = () => {
    if (!selectedRouteTemplateId.value) return;
    const tmpl = props.routeTemplates.find((t) => Number(t.id) === Number(selectedRouteTemplateId.value));
    if (tmpl && tmpl.stops && tmpl.stops.length > 0) {
        mapStops.value = tmpl.stops.map((s, idx) => ({
            name: s.location_pool?.name || s.name || `Titik ${idx + 1}`,
            latitude: parseFloat(s.latitude || s.lat || 0),
            longitude: parseFloat(s.longitude || s.lng || 0),
            lat: parseFloat(s.latitude || s.lat || 0),
            lng: parseFloat(s.longitude || s.lng || 0),
            pool_type: idx === 0 ? "origin" : (idx === tmpl.stops.length - 1 ? "destination" : "transit"),
            status_pool: false,
        }));
        if (mapStops.value.length >= 2) {
            form.origin_label = mapStops.value[0].name;
            form.origin_lat = mapStops.value[0].latitude;
            form.origin_lng = mapStops.value[0].longitude;
            form.destination_label = mapStops.value[mapStops.value.length - 1].name;
            form.destination_lat = mapStops.value[mapStops.value.length - 1].latitude;
            form.destination_lng = mapStops.value[mapStops.value.length - 1].longitude;
        }
        notify({ type: "success", group: "top", text: `Template rute "${tmpl.name}" diterapkan (${tmpl.stops.length} titik).` }, 3000);
    }
};

const handleRouteCalculated = (summary) => {
    form.planned_distance_km = summary.totalDistanceKm || null;
    form.estimated_duration_min = summary.totalDurationMin || null;
    form.route_geometry = summary.geometry || null;
    form.route_stops = mapStops.value;
    if (mapStops.value.length >= 2) {
        form.origin_lat = mapStops.value[0].latitude || mapStops.value[0].lat;
        form.origin_lng = mapStops.value[0].longitude || mapStops.value[0].lng;
        form.destination_lat = mapStops.value[mapStops.value.length - 1].latitude || mapStops.value[mapStops.value.length - 1].lat;
        form.destination_lng = mapStops.value[mapStops.value.length - 1].longitude || mapStops.value[mapStops.value.length - 1].lng;
    }
};

const handleUpdateStops = (newStops) => {
    mapStops.value = newStops;
    form.route_stops = newStops;
    if (newStops.length >= 2) {
        form.origin_label = newStops[0].name || form.origin_label;
        form.origin_lat = parseFloat(newStops[0].latitude || newStops[0].lat);
        form.origin_lng = parseFloat(newStops[0].longitude || newStops[0].lng);
        form.destination_label = newStops[newStops.length - 1].name || form.destination_label;
        form.destination_lat = parseFloat(newStops[newStops.length - 1].latitude || newStops[newStops.length - 1].lat);
        form.destination_lng = parseFloat(newStops[newStops.length - 1].longitude || newStops[newStops.length - 1].lng);
    }
};

const applyTempPreset = (minC, maxC) => {
    form.domain_attributes.min_temp_c = minC;
    form.domain_attributes.max_temp_c = maxC;
};

const isExpiringSoon = (dateStr) => {
    if (!dateStr) return false;
    const diffDays = (new Date(dateStr) - new Date()) / (1000 * 60 * 60 * 24);
    return diffDays >= 0 && diffDays <= 30;
};

const autoAllocateFefo = async (idx) => {
    const item = form.items[idx];
    if (!item.item_code) {
        notify({ type: "error", group: "top", text: "Isi kode SKU terlebih dahulu sebelum auto-alokasi FEFO." }, 3000);
        return;
    }

    try {
        const regime = (form.domain_attributes.min_temp_c < 0) ? "FROZEN" : (form.domain_attributes.max_temp_c <= 8 ? "CHILLED" : "COOL_ROOM");
        const res = await axios.post("/admin/cold-chain/fefo/suggest", {
            sku_code: item.item_code,
            requested_qty: item.planned_qty || 1,
            temp_regime: regime,
        });

        const data = res.data.data;
        if (data.batches && data.batches.length > 0) {
            const firstBatch = data.batches[0];
            item.batch_lot_number = firstBatch.batch_lot_number;
            item.expired_at = firstBatch.expired_at;
            item.item_name = item.item_name || firstBatch.sku_name;
            item.uom = firstBatch.uom;
            notify({
                type: "success",
                group: "top",
                text: `Batch FEFO terpilih: ${firstBatch.batch_lot_number} (Exp: ${firstBatch.expired_at}, sisa ${firstBatch.days_until_expiration} hari)`,
            }, 3500);
        } else {
            notify({ type: "warning", group: "top", text: "Tidak ditemukan batch stok yang memenuhi kriteria FEFO untuk SKU ini." }, 3000);
        }
    } catch (err) {
        notify({ type: "error", group: "top", text: err.response?.data?.meta?.message || "Gagal auto-alokasi FEFO" }, 3000);
    }
};

const addItem = () => {
    form.items.push({
        item_code: "",
        item_name: "",
        uom: "PCS",
        planned_qty: 1,
        batch_lot_number: "",
        expired_at: "",
        serial_number: "",
        asset_tag: "",
        un_number: "",
        hazard_class: "",
    });
};

const removeItem = (idx) => {
    if (form.items.length > 1) form.items.splice(idx, 1);
};

const submit = () => {
    form.post("/admin/movements/store");
};
</script>

<template>
    <Head :title="props.title" />

    <form @submit.prevent="submit" class="space-y-6 max-w-5xl mx-auto">
        <div class="bg-white border border-slate-200 rounded-2xl p-6 flex flex-wrap items-center justify-between gap-4">
            <div>
                <span class="px-2.5 py-0.5 rounded-full text-[11px] font-bold bg-[#E7F2FF] text-[#163D64]">
                    {{ experience.blueprint_name }}
                </span>
                <h1 class="text-xl font-extrabold text-slate-900 mt-2">
                    {{ vocab.create_cta || "Buat Movement Order" }}
                </h1>
                <p class="text-xs text-slate-500 mt-0.5">
                    Form otomatis beradaptasi sesuai profil aktivitas yang dipilih.
                </p>
            </div>
            <Link href="/admin/movements" class="px-4 py-2 text-xs font-semibold rounded-full border border-slate-200 text-slate-600 hover:bg-slate-50">
                ← Kembali
            </Link>
        </div>

        <!-- 1. Profile Selection -->
        <div class="bg-white border border-slate-200 rounded-2xl p-6 space-y-4">
            <h2 class="text-sm font-bold text-slate-900">1. Jenis Aktivitas Perpindahan (Blueprint Company)</h2>
            <div class="grid grid-cols-1 md:grid-cols-2 gap-3">
                <label
                    v-for="p in profiles"
                    :key="p.id"
                    class="p-4 rounded-xl border cursor-pointer transition flex items-start gap-3"
                    :class="Number(form.movement_profile_id) === Number(p.id) ? 'border-[#0876CD] bg-[#E7F2FF]/50' : 'border-slate-200 hover:bg-slate-50'"
                >
                    <input type="radio" v-model="form.movement_profile_id" :value="p.id" class="mt-1 text-[#163D64]" />
                    <div>
                        <div class="text-xs font-bold text-slate-900">{{ p.name }}</div>
                        <div class="text-[11px] text-slate-500 mt-0.5">{{ p.description }}</div>
                        <div class="mt-1.5 flex flex-wrap gap-1 text-[10px]">
                            <span class="px-2 py-0.5 rounded-full bg-slate-100 text-slate-600 font-semibold">
                                {{ p.requires_transport ? "Dengan Transportasi" : "Tanpa Kendaraan (Non-Fleet)" }}
                            </span>
                            <span class="px-2 py-0.5 rounded-full bg-[#E7F2FF] text-[#163D64] font-semibold">
                                {{ p.object_granularity }}
                            </span>
                        </div>
                    </div>
                </label>
            </div>
        </div>

        <!-- 2. Origin, Destination & Custody -->
        <div class="bg-white border border-slate-200 rounded-2xl p-6 space-y-4">
            <h2 class="text-sm font-bold text-slate-900">2. Rute Lokasi, Dokumen Sumber & Penanggung Jawab</h2>
            <div class="grid grid-cols-1 sm:grid-cols-3 gap-4">
                <div>
                    <label class="block text-xs font-semibold text-slate-600 mb-1">Tipe Dokumen Sumber</label>
                    <input v-model="form.source_doc_type" type="text" placeholder="STO / DO / BAST / RMA" class="w-full px-3 py-2 text-xs border border-slate-200 rounded-xl" />
                </div>
                <div>
                    <label class="block text-xs font-semibold text-slate-600 mb-1">Nomor Dokumen</label>
                    <input v-model="form.source_doc_number" type="text" placeholder="STO-2026-001" class="w-full px-3 py-2 text-xs border border-slate-200 rounded-xl" />
                </div>
                <div>
                    <label class="block text-xs font-semibold text-slate-600 mb-1">Prioritas</label>
                    <select v-model="form.priority" class="w-full px-3 py-2 text-xs border border-slate-200 rounded-xl">
                        <option value="NORMAL">NORMAL</option>
                        <option value="URGENT">URGENT</option>
                        <option value="CRITICAL">CRITICAL</option>
                    </select>
                </div>
            </div>

            <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                <div class="space-y-2">
                    <div class="flex items-center justify-between">
                        <label class="block text-xs font-semibold text-slate-600">{{ vocab.origin_label || "Lokasi Asal" }} *</label>
                        <select
                            v-if="locations.length > 0"
                            v-model="form.origin_location_id"
                            @change="onOriginLocationChange"
                            class="text-[11px] py-1 px-2 border border-slate-200 rounded-lg text-slate-600 bg-slate-50"
                        >
                            <option value="">-- Pilih dari Master Pool --</option>
                            <option v-for="loc in locations" :key="loc.id" :value="loc.id">
                                {{ loc.name }} ({{ loc.type_area || 'Pool' }})
                            </option>
                        </select>
                    </div>
                    <input v-model="form.origin_label" required type="text" placeholder="Gudang / Departemen Asal..." class="w-full px-3 py-2 text-xs border border-slate-200 rounded-xl" />
                    <div v-if="form.origin_lat" class="text-[10px] text-slate-400 font-mono">
                        Lat: {{ form.origin_lat }}, Lng: {{ form.origin_lng }}
                    </div>
                </div>
                <div class="space-y-2">
                    <div class="flex items-center justify-between">
                        <label class="block text-xs font-semibold text-slate-600">{{ vocab.destination_label || "Lokasi Tujuan" }} *</label>
                        <select
                            v-if="locations.length > 0"
                            v-model="form.destination_location_id"
                            @change="onDestinationLocationChange"
                            class="text-[11px] py-1 px-2 border border-slate-200 rounded-lg text-slate-600 bg-slate-50"
                        >
                            <option value="">-- Pilih dari Master Pool --</option>
                            <option v-for="loc in locations" :key="loc.id" :value="loc.id">
                                {{ loc.name }} ({{ loc.type_area || 'Pool' }})
                            </option>
                        </select>
                    </div>
                    <input v-model="form.destination_label" required type="text" placeholder="Hub / Toko / Departemen Tujuan..." class="w-full px-3 py-2 text-xs border border-slate-200 rounded-xl" />
                    <div v-if="form.destination_lat" class="text-[10px] text-slate-400 font-mono">
                        Lat: {{ form.destination_lat }}, Lng: {{ form.destination_lng }}
                    </div>
                </div>
            </div>

            <!-- Route Template & Interactive Map Builder Engine -->
            <div class="pt-2 border-t border-slate-100 space-y-3">
                <div class="flex flex-wrap items-center justify-between gap-3">
                    <div class="flex items-center gap-2">
                        <span class="w-2.5 h-2.5 rounded-full bg-[#0876CD] animate-pulse"></span>
                        <span class="text-xs font-bold text-slate-900">Perencanaan Rute & Geometri (Marka GeoControl)</span>
                    </div>
                    <div class="flex items-center gap-2">
                        <select
                            v-if="routeTemplates && routeTemplates.length > 0"
                            v-model="selectedRouteTemplateId"
                            @change="onRouteTemplateChange"
                            class="text-xs py-1 px-2.5 border border-slate-200 rounded-lg text-slate-700 bg-white"
                        >
                            <option value="">-- Terapkan Template Rute --</option>
                            <option v-for="tmpl in routeTemplates" :key="tmpl.id" :value="tmpl.id">
                                {{ tmpl.name }} ({{ tmpl.stops?.length || 0 }} stop)
                            </option>
                        </select>
                        <span v-if="form.planned_distance_km" class="text-xs font-bold text-[#163D64] bg-[#E7F2FF] px-2.5 py-1 rounded-full">
                            {{ form.planned_distance_km }} km
                        </span>
                        <span v-if="form.estimated_duration_min" class="text-xs font-semibold text-slate-600 bg-slate-100 px-2.5 py-1 rounded-full">
                            {{ form.estimated_duration_min }} menit
                        </span>
                    </div>
                </div>

                <div class="h-[380px] w-full rounded-xl overflow-hidden border border-slate-200">
                    <VMapRouteEngine
                        mode="builder"
                        :stops="mapStops"
                        @update:stops="handleUpdateStops"
                        @routeCalculated="handleRouteCalculated"
                    />
                </div>
                <p class="text-[11px] text-slate-500">
                    💡 Gunakan kotak cari di peta untuk mencari lokasi kota/titik, klik peta untuk menambah titik singgah, atau geser pin untuk menyempurnakan posisi koordinat.
                </p>
            </div>

            <div class="grid grid-cols-1 sm:grid-cols-3 gap-4">
                <div>
                    <label class="block text-xs font-semibold text-slate-600 mb-1">Pengirim / PIC Awal</label>
                    <input v-model="form.sender_name" type="text" class="w-full px-3 py-2 text-xs border border-slate-200 rounded-xl" />
                </div>
                <div>
                    <label class="block text-xs font-semibold text-slate-600 mb-1">Penerima Target</label>
                    <input v-model="form.recipient_name" type="text" class="w-full px-3 py-2 text-xs border border-slate-200 rounded-xl" />
                </div>
                <div>
                    <label class="block text-xs font-semibold text-slate-600 mb-1">Kontak Penerima</label>
                    <input v-model="form.recipient_contact" type="text" class="w-full px-3 py-2 text-xs border border-slate-200 rounded-xl" />
                </div>
            </div>
        </div>

        <!-- 3. Conditional Cold Chain Thresholds -->
        <div v-if="selectedProfile?.requires_temperature_monitoring" class="bg-white border border-slate-200 rounded-2xl p-6 space-y-4">
            <div class="flex flex-wrap items-center justify-between gap-3">
                <h2 class="text-sm font-bold text-[#163D64]">3. Ambang Batas Suhu Cold Chain (HACCP / CDOB)</h2>
                <div class="flex flex-wrap items-center gap-1.5">
                    <button
                        type="button"
                        @click="applyTempPreset(-22, -15)"
                        class="px-3 py-1 rounded-full text-[11px] font-bold border transition"
                        :class="form.domain_attributes.min_temp_c === -22 && form.domain_attributes.max_temp_c === -15 ? 'bg-[#163D64] text-white border-[#163D64]' : 'bg-slate-50 text-slate-700 border-slate-200 hover:bg-slate-100'"
                    >
                        Frozen (-22°C s/d -15°C)
                    </button>
                    <button
                        type="button"
                        @click="applyTempPreset(2, 8)"
                        class="px-3 py-1 rounded-full text-[11px] font-bold border transition"
                        :class="form.domain_attributes.min_temp_c === 2 && form.domain_attributes.max_temp_c === 8 ? 'bg-[#163D64] text-white border-[#163D64]' : 'bg-slate-50 text-slate-700 border-slate-200 hover:bg-slate-100'"
                    >
                        Chilled (2°C s/d 8°C)
                    </button>
                    <button
                        type="button"
                        @click="applyTempPreset(15, 25)"
                        class="px-3 py-1 rounded-full text-[11px] font-bold border transition"
                        :class="form.domain_attributes.min_temp_c === 15 && form.domain_attributes.max_temp_c === 25 ? 'bg-[#163D64] text-white border-[#163D64]' : 'bg-slate-50 text-slate-700 border-slate-200 hover:bg-slate-100'"
                    >
                        Cool Room (15°C s/d 25°C)
                    </button>
                </div>
            </div>
            <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                <div>
                    <label class="block text-xs font-semibold text-slate-600 mb-1">Suhu Minimum (°C)</label>
                    <input v-model.number="form.domain_attributes.min_temp_c" type="number" step="0.1" class="w-full px-3 py-2 text-xs border border-slate-200 rounded-xl" />
                </div>
                <div>
                    <label class="block text-xs font-semibold text-slate-600 mb-1">Suhu Maksimum (°C)</label>
                    <input v-model.number="form.domain_attributes.max_temp_c" type="number" step="0.1" class="w-full px-3 py-2 text-xs border border-slate-200 rounded-xl" />
                </div>
            </div>
        </div>

        <!-- 4. Conditional Transport Section (Hidden automatically for Non-Fleet Profiles like BAST Asset) -->
        <div v-if="selectedProfile?.requires_transport" class="bg-white border border-slate-200 rounded-2xl p-6 space-y-4">
            <h2 class="text-sm font-bold text-slate-900">Moda Transportasi & Armada (Opsional / Fleksibel)</h2>
            <div class="grid grid-cols-1 sm:grid-cols-3 gap-4">
                <div>
                    <label class="block text-xs font-semibold text-slate-600 mb-1">Moda</label>
                    <select v-model="form.transport.transport_mode" class="w-full px-3 py-2 text-xs border border-slate-200 rounded-xl">
                        <option value="ROAD_OWN_FLEET">Armada Sendiri</option>
                        <option value="ROAD_3PL">Ekspedisi 3PL</option>
                        <option value="INTERNAL_TROLLEY_FORKLIFT">Trolley / Forklift Internal</option>
                        <option value="MULTIMODAL">Multimodal</option>
                    </select>
                </div>
                <div>
                    <label class="block text-xs font-semibold text-slate-600 mb-1">Plat Nomor / ID Unit</label>
                    <input v-model="form.transport.vehicle_plate" type="text" placeholder="B 9821 SMA" class="w-full px-3 py-2 text-xs border border-slate-200 rounded-xl" />
                </div>
                <div>
                    <label class="block text-xs font-semibold text-slate-600 mb-1">Nama Driver / Kurir</label>
                    <input v-model="form.transport.driver_name" type="text" class="w-full px-3 py-2 text-xs border border-slate-200 rounded-xl" />
                </div>
            </div>
        </div>

        <!-- 5. Items List (Adapts columns to Object Granularity) -->
        <div class="bg-white border border-slate-200 rounded-2xl p-6 space-y-4">
            <div class="flex items-center justify-between">
                <h2 class="text-sm font-bold text-slate-900">Daftar {{ vocab.item_label || "Item / Muatan" }}</h2>
                <button type="button" @click="addItem" class="inline-flex items-center gap-1 px-3 py-1.5 text-xs font-bold rounded-full bg-[#E7F2FF] text-[#163D64] hover:bg-sky-100">
                    <PlusIcon class="w-3.5 h-3.5" /> Tambah Baris
                </button>
            </div>

            <div v-for="(item, idx) in form.items" :key="idx" class="p-4 rounded-xl bg-slate-50 border border-slate-200 space-y-3">
                <div class="grid grid-cols-1 sm:grid-cols-5 gap-3">
                    <div>
                        <label class="block text-[11px] font-semibold text-slate-600 mb-1">Kode *</label>
                        <input v-model="item.item_code" required type="text" placeholder="SKU-001" class="w-full px-3 py-1.5 text-xs bg-white border border-slate-200 rounded-lg" />
                    </div>
                    <div class="sm:col-span-2">
                        <label class="block text-[11px] font-semibold text-slate-600 mb-1">Nama {{ vocab.item_label || "Item" }} *</label>
                        <input v-model="item.item_name" required type="text" class="w-full px-3 py-1.5 text-xs bg-white border border-slate-200 rounded-lg" />
                    </div>
                    <div>
                        <label class="block text-[11px] font-semibold text-slate-600 mb-1">Qty *</label>
                        <input v-model.number="item.planned_qty" required type="number" step="0.01" class="w-full px-3 py-1.5 text-xs bg-white border border-slate-200 rounded-lg" />
                    </div>
                    <div class="flex items-end gap-2">
                        <div class="flex-1">
                            <label class="block text-[11px] font-semibold text-slate-600 mb-1">Satuan</label>
                            <input v-model="item.uom" type="text" class="w-full px-3 py-1.5 text-xs bg-white border border-slate-200 rounded-lg" />
                        </div>
                        <button v-if="form.items.length > 1" type="button" @click="removeItem(idx)" class="p-1.5 text-rose-600 hover:bg-rose-50 rounded-lg">
                            <TrashIcon class="w-4 h-4" />
                        </button>
                    </div>
                </div>

                <!-- Batch / FEFO fields -->
                <div v-if="selectedProfile?.requires_temperature_monitoring || selectedProfile?.object_granularity === 'LOT_BATCH_EXPIRY'" class="space-y-2">
                    <div class="flex items-center justify-between">
                        <span class="text-[11px] font-bold text-slate-700">Manajemen Batch & Kedaluwarsa (FEFO)</span>
                        <button
                            type="button"
                            @click="autoAllocateFefo(idx)"
                            class="inline-flex items-center gap-1 px-2.5 py-1 text-[11px] font-bold rounded-lg bg-emerald-100 text-emerald-800 hover:bg-emerald-200 transition"
                        >
                            <SparklesIcon class="w-3.5 h-3.5" /> Auto-Alokasi FEFO
                        </button>
                    </div>

                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-3 items-center">
                        <div>
                            <label class="block text-[11px] font-semibold text-slate-600 mb-1">
                                Nomor Batch / Lot {{ selectedProfile?.requires_temperature_monitoring ? "*" : "" }}
                            </label>
                            <input
                                v-model="item.batch_lot_number"
                                :required="Boolean(selectedProfile?.requires_temperature_monitoring)"
                                type="text"
                                placeholder="LOT-2026-11A"
                                class="w-full px-3 py-1.5 text-xs bg-white border border-slate-200 rounded-lg"
                            />
                        </div>
                        <div>
                            <div class="flex items-center justify-between mb-1">
                                <label class="block text-[11px] font-semibold text-slate-600">
                                    Tanggal Kedaluwarsa (FEFO) {{ selectedProfile?.requires_temperature_monitoring ? "*" : "" }}
                                </label>
                                <span v-if="isExpiringSoon(item.expired_at)" class="px-2 py-0.5 rounded-full text-[10px] font-bold bg-amber-100 text-amber-800">
                                    Mendekati Expiry ≤ 30 hari
                                </span>
                            </div>
                            <input
                                v-model="item.expired_at"
                                :required="Boolean(selectedProfile?.requires_temperature_monitoring)"
                                type="date"
                                class="w-full px-3 py-1.5 text-xs bg-white border border-slate-200 rounded-lg"
                            />
                        </div>
                    </div>
                </div>

                <!-- Serialized Asset fields -->
                <div v-if="selectedProfile?.object_granularity === 'SERIALIZED_ASSET'" class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                    <input v-model="item.serial_number" type="text" placeholder="Serial Number (SN)" class="px-3 py-1.5 text-xs bg-white border border-slate-200 rounded-lg" />
                    <input v-model="item.asset_tag" type="text" placeholder="Asset Tag Corporate" class="px-3 py-1.5 text-xs bg-white border border-slate-200 rounded-lg" />
                </div>

                <!-- Hazmat fields -->
                <div v-if="selectedProfile?.requires_hazmat_compliance" class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                    <input v-model="item.un_number" type="text" placeholder="UN Number (mis. UN1203)" class="px-3 py-1.5 text-xs bg-white border border-slate-200 rounded-lg" />
                    <input v-model="item.hazard_class" type="text" placeholder="Hazard Class (mis. Class 3 Flammable)" class="px-3 py-1.5 text-xs bg-white border border-slate-200 rounded-lg" />
                </div>
            </div>
        </div>

        <div class="flex justify-end gap-3">
            <Link href="/admin/movements" class="px-5 py-2.5 text-xs font-semibold rounded-full border border-slate-200 bg-white text-slate-700">
                Batal
            </Link>
            <button type="submit" :disabled="form.processing" class="px-6 py-2.5 text-xs font-bold rounded-full bg-[#163D64] text-white hover:bg-[#0876CD]">
                {{ form.processing ? "Menyimpan..." : "Simpan Movement Order" }}
            </button>
        </div>
    </form>
</template>
