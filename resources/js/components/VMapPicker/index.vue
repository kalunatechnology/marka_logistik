<template>
    <div class="space-y-2">
        <div class="flex flex-wrap items-center gap-2">
            <div class="flex items-center flex-1 gap-1.5 px-2.5 py-1.5 bg-white border rounded-lg border-slate-200">
                <input
                    v-model="searchQuery"
                    @keyup.enter="searchPlace"
                    type="text"
                    placeholder="Cari alamat, kota, atau kawasan industri..."
                    class="w-full text-xs bg-transparent border-0 focus:ring-0 focus:outline-none text-slate-700 placeholder:text-slate-400"
                />
                <button
                    type="button"
                    @click="searchPlace"
                    class="px-2.5 py-1 text-[11px] font-semibold text-white rounded-md bg-[#0876CD] hover:bg-[#163D64] shrink-0"
                >
                    Cari
                </button>
            </div>
            <button
                type="button"
                @click="useCurrentLocation"
                class="px-3 py-1.5 text-xs font-semibold border rounded-lg bg-slate-50 hover:bg-slate-100 text-[#163D64] border-slate-200 shrink-0"
            >
                Gunakan GPS Saya
            </button>
        </div>

        <div class="relative w-full h-[260px] rounded-xl overflow-hidden border border-slate-200 bg-slate-100">
            <div ref="mapEl" class="w-full h-full"></div>
            <div class="absolute bottom-2 left-2 z-10 px-2.5 py-1 text-[11px] font-medium bg-white/95 rounded-md shadow border border-slate-200 text-slate-600">
                Klik peta atau geser pin untuk memilih titik lokasi
            </div>
        </div>
    </div>
</template>

<script setup>
import { ref, onMounted, onBeforeUnmount, watch } from "vue";
import axios from "axios";

const props = defineProps({
    latitude: { type: [String, Number], default: "" },
    longitude: { type: [String, Number], default: "" },
});

const emit = defineEmits(["update:latitude", "update:longitude", "placeSelected"]);

const mapEl = ref(null);
const map = ref(null);
const searchQuery = ref("");
let marker = null;

const setCoordinates = async (lat, lng, shouldReverse = true) => {
    const latStr = Number(lat).toFixed(6);
    const lngStr = Number(lng).toFixed(6);

    emit("update:latitude", latStr);
    emit("update:longitude", lngStr);

    if (marker) {
        marker.setLngLat([Number(lng), Number(lat)]);
    } else if (map.value && window.maplibregl) {
        marker = new window.maplibregl.Marker({ color: "#0876CD", draggable: true })
            .setLngLat([Number(lng), Number(lat)])
            .addTo(map.value);
        marker.on("dragend", () => {
            const p = marker.getLngLat();
            setCoordinates(p.lat, p.lng, true);
        });
    }

    if (shouldReverse) {
        try {
            const res = await axios.get(route("deliveries.geocode-reverse"), {
                params: { latitude: latStr, longitude: lngStr },
            });
            if (res.data?.data?.label) {
                emit("placeSelected", res.data.data);
            }
        } catch (_) {}
    }
};

const searchPlace = async () => {
    if (!searchQuery.value.trim() || !map.value) return;
    try {
        const res = await axios.get("https://photon.komoot.io/api/", {
            params: { q: searchQuery.value, limit: 1 },
        });
        const coords = res.data?.features?.[0]?.geometry?.coordinates;
        if (coords?.length === 2) {
            map.value.flyTo({ center: coords, zoom: 14, duration: 900 });
            setCoordinates(coords[1], coords[0], true);
        }
    } catch (_) {}
};

const useCurrentLocation = () => {
    if (!navigator.geolocation) return;
    navigator.geolocation.getCurrentPosition((pos) => {
        const { latitude, longitude } = pos.coords;
        if (map.value) {
            map.value.flyTo({ center: [longitude, latitude], zoom: 14, duration: 900 });
        }
        setCoordinates(latitude, longitude, true);
    });
};

onMounted(() => {
    const maplibregl = window.maplibregl;
    if (!maplibregl || !mapEl.value) return;

    const hasInitial = props.latitude && props.longitude && !isNaN(Number(props.latitude)) && !isNaN(Number(props.longitude));
    const centerLng = hasInitial ? Number(props.longitude) : 106.8456;
    const centerLat = hasInitial ? Number(props.latitude) : -6.2088;

    map.value = new maplibregl.Map({
        container: mapEl.value,
        style: import.meta.env.VITE_MAP_STYLE_URL || "https://tiles.openfreemap.org/styles/liberty",
        center: [centerLng, centerLat],
        zoom: hasInitial ? 13 : 6,
    });

    map.value.addControl(new maplibregl.NavigationControl(), "top-right");

    map.value.on("load", () => {
        map.value.resize();
        if (hasInitial) {
            setCoordinates(centerLat, centerLng, false);
        }
    });

    map.value.on("click", (e) => {
        setCoordinates(e.lngLat.lat, e.lngLat.lng, true);
    });

    setTimeout(() => map.value?.resize(), 250);
});

watch(
    () => [props.latitude, props.longitude],
    ([lat, lng]) => {
        if (!map.value || !lat || !lng || isNaN(Number(lat)) || isNaN(Number(lng))) return;
        if (marker) {
            marker.setLngLat([Number(lng), Number(lat)]);
        }
    }
);

onBeforeUnmount(() => {
    if (marker) marker.remove();
    if (map.value) map.value.remove();
});
</script>

