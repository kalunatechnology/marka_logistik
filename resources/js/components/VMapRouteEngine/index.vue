<template>
    <div class="relative w-full h-full min-h-[420px] rounded-xl overflow-hidden border border-slate-200 bg-slate-900">
        <div ref="mapContainer" class="w-full h-full min-h-[420px]"></div>

        <!-- Top-Left Marka+ Control Tower HUD -->
        <div class="absolute z-10 flex flex-col gap-2 top-3 left-3 max-w-[320px]">
            <div class="px-3.5 py-2.5 bg-white/95 backdrop-blur-md border border-slate-200/80 rounded-xl shadow-md">
                <div class="flex items-center justify-between gap-3">
                    <div class="flex items-center gap-2">
                        <span class="w-2 h-2 rounded-full bg-[#0876CD] animate-pulse"></span>
                        <span class="text-[11px] font-bold uppercase tracking-wider text-[#163D64]">
                            Marka GeoControl
                        </span>
                    </div>
                    <span
                        v-if="routeSummary.provider"
                        class="px-1.5 py-0.5 text-[10px] font-semibold rounded bg-[#E7F2FF] text-[#0876CD] uppercase"
                    >
                        {{ routeSummary.provider === 'osrm' ? 'OSRM Live' : 'Geo Route' }}
                    </span>
                </div>

                <div v-if="routeSummary.totalDistanceKm > 0" class="flex items-baseline gap-2 mt-1.5">
                    <span class="text-base font-extrabold text-[#0F172A]">
                        {{ routeSummary.totalDistanceKm }} km
                    </span>
                    <span class="text-xs text-slate-400">•</span>
                    <span class="text-xs font-semibold text-slate-600">
                        {{ formatDuration(routeSummary.totalDurationMin) }}
                    </span>
                </div>
                <div v-else class="mt-1 text-xs text-slate-500">
                    {{ stops.length }} titik rute terdaftar
                </div>

                <!-- Legend -->
                <div class="flex items-center gap-3 pt-2 mt-2 border-t border-slate-100 text-[10px] font-medium text-slate-600">
                    <span class="flex items-center gap-1">
                        <span class="w-2.5 h-1 rounded-full bg-emerald-500"></span> Selesai
                    </span>
                    <span class="flex items-center gap-1">
                        <span class="w-2.5 h-1 rounded-full bg-[#0876CD]"></span> Transit
                    </span>
                    <span class="flex items-center gap-1">
                        <span class="w-2.5 h-1 rounded-full bg-slate-400"></span> Rencana
                    </span>
                </div>
            </div>

            <!-- Search box in Builder mode -->
            <div v-if="mode === 'builder'" class="flex items-center gap-1.5 bg-white/95 backdrop-blur-md border border-slate-200 rounded-xl px-2.5 py-1.5 shadow-md">
                <input
                    v-model="searchQuery"
                    @keyup.enter="searchLocation"
                    type="text"
                    placeholder="Cari kota / lokasi di peta..."
                    class="w-full text-xs bg-transparent border-0 focus:ring-0 focus:outline-none text-slate-700 placeholder:text-slate-400"
                />
                <button
                    type="button"
                    @click="searchLocation"
                    class="px-2 py-1 text-[11px] font-semibold text-white rounded-lg bg-[#0876CD] hover:bg-[#163D64] shrink-0"
                >
                    Cari
                </button>
            </div>
        </div>

        <!-- Top-Right Style Switcher -->
        <div class="absolute z-10 flex items-center gap-0.5 p-1 bg-white/95 backdrop-blur-md border border-slate-200 rounded-xl shadow-md top-[114px] right-3">
            <button
                v-for="st in mapStyles"
                :key="st.id"
                type="button"
                @click="switchMapStyle(st.id)"
                class="px-2 py-1 text-[11px] font-semibold rounded-lg transition"
                :class="activeStyleId === st.id ? 'bg-[#163D64] text-white' : 'text-slate-600 hover:bg-slate-100'"
            >
                {{ st.label }}
            </button>
        </div>

        <!-- Bottom Controls + Interactive Stop Rail -->
        <div class="absolute z-10 flex flex-col gap-2 bottom-3 left-3 right-3 pointer-events-none">
            <div v-if="stops.length > 0" class="flex items-center gap-1.5 overflow-x-auto pb-1 pointer-events-auto no-scrollbar">
                <button
                    v-for="(stop, idx) in stops"
                    :key="idx"
                    type="button"
                    @click="flyToStop(stop)"
                    class="flex items-center gap-1.5 px-2.5 py-1.5 text-[11px] font-medium rounded-lg shadow-sm border backdrop-blur-md shrink-0 transition"
                    :class="
                        stop.status_pool || stop.stop_status === 'completed'
                            ? 'bg-emerald-50/95 border-emerald-200 text-emerald-800'
                            : idx === activeStopIndex + 1
                            ? 'bg-[#E7F2FF]/95 border-[#0876CD]/40 text-[#163D64] font-semibold'
                            : 'bg-white/95 border-slate-200 text-slate-600 hover:bg-slate-50'
                    "
                >
                    <span
                        class="w-4 h-4 rounded-full text-[10px] font-bold flex items-center justify-center text-white"
                        :class="
                            stop.status_pool || stop.stop_status === 'completed'
                                ? 'bg-emerald-500'
                                : idx === activeStopIndex + 1
                                ? 'bg-[#0876CD]'
                                : 'bg-slate-400'
                        "
                    >
                        {{ idx + 1 }}
                    </span>
                    <span class="max-w-[130px] truncate">{{ stop.name || stop.location_pool?.name || stop.pool_type }}</span>
                </button>
            </div>

            <div class="flex flex-wrap items-center justify-between gap-2 pointer-events-auto">
                <div v-if="(mode === 'live_tracking' || mode === 'tracking') && legGeometries.length > 0" class="flex items-center gap-2">
                    <button
                        type="button"
                        @click="playNextLegAnimation"
                        :disabled="isAnimating"
                        class="px-3 py-1.5 text-xs font-semibold text-white rounded-lg shadow-md bg-[#0876CD] hover:bg-[#163D64] disabled:opacity-50 transition"
                    >
                        {{ isAnimating ? "Animasi Berjalan..." : "Simulasi Transisi Rute (60 FPS)" }}
                    </button>
                    <button
                        type="button"
                        @click="localFollowCamera = !localFollowCamera"
                        class="px-3 py-1.5 text-xs font-semibold border rounded-lg shadow-md bg-white/95 text-[#163D64] border-slate-200 hover:bg-slate-50 transition"
                    >
                        {{ localFollowCamera ? "Kamera: Follow 3D" : "Kamera: Bebas" }}
                    </button>
                </div>

                <div
                    v-if="mode === 'builder'"
                    class="px-3 py-1.5 text-[11px] font-medium bg-white/95 backdrop-blur border rounded-lg shadow-sm border-slate-200 text-slate-600"
                >
                    Klik peta untuk menambah titik • Geser pin untuk menyesuaikan koordinat
                </div>
            </div>
        </div>
    </div>
</template>

<script setup>
import { ref, onMounted, onBeforeUnmount, watch } from "vue";
import axios from "axios";

const props = defineProps({
    mode: { type: String, default: "live_tracking" },
    stops: { type: Array, default: () => [] },
    liveVehiclePos: { type: Object, default: null },
    followCamera: { type: Boolean, default: false },
    defaultPoolType: { type: String, default: "" },
});

const emit = defineEmits(["update:stops", "stopClicked", "routeCalculated"]);

const mapContainer = ref(null);
const map = ref(null);
const isAnimating = ref(false);
const localFollowCamera = ref(props.followCamera);
const activeStopIndex = ref(0);
const routeGeoJson = ref(null);
const legGeometries = ref([]);
const routeSummary = ref({ totalDistanceKm: 0, totalDurationMin: 0, provider: "" });
const searchQuery = ref("");
const activeStyleId = ref("light");

const mapStyles = [
    { id: "light", label: "Vector", style: import.meta.env.VITE_MAP_STYLE_URL || "https://tiles.openfreemap.org/styles/liberty" },
    {
        id: "dark",
        label: "Dark",
        style: {
            version: 8,
            sources: {
                "carto-dark": {
                    type: "raster",
                    tiles: ["https://basemaps.cartocdn.com/dark_all/{z}/{x}/{y}@2x.png"],
                    tileSize: 256,
                },
            },
            layers: [{ id: "carto-dark-layer", type: "raster", source: "carto-dark" }],
        },
    },
    {
        id: "satellite",
        label: "Satelit",
        style: {
            version: 8,
            sources: {
                "esri-sat": {
                    type: "raster",
                    tiles: ["https://server.arcgisonline.com/ArcGIS/rest/services/World_Imagery/MapServer/tile/{z}/{y}/{x}"],
                    tileSize: 256,
                },
            },
            layers: [{ id: "esri-sat-layer", type: "raster", source: "esri-sat" }],
        },
    },
];

let animationFrameId = null;
let currentRotation = 0;
let stopMarkers = [];
let truckMarker = null;

const easeInOutCubic = (t) => (t < 0.5 ? 4 * t * t * t : 1 - Math.pow(-2 * t + 2, 3) / 2);

const lerpBearing = (start, end, alpha = 0.2) => {
    const delta = ((end - start + 540) % 360) - 180;
    return start + alpha * delta;
};

const roundTo = (num, decimals = 2) => Number(Math.round(num + "e" + decimals) + "e-" + decimals);

const formatDuration = (mins) => {
    if (!mins) return "0 mnt";
    const h = Math.floor(mins / 60);
    const m = mins % 60;
    return h > 0 ? `${h} jam ${m} mnt` : `${m} mnt`;
};

const flyToStop = (stop) => {
    if (!map.value || !stop?.latitude || !stop?.longitude) return;
    map.value.flyTo({
        center: [parseFloat(stop.longitude), parseFloat(stop.latitude)],
        zoom: 12,
        pitch: 35,
        duration: 900,
    });
    emit("stopClicked", stop);
};

const searchLocation = async () => {
    if (!searchQuery.value.trim() || !map.value) return;
    try {
        const res = await axios.get("https://photon.komoot.io/api/", {
            params: { q: searchQuery.value, limit: 1 },
        });
        const coords = res.data?.features?.[0]?.geometry?.coordinates;
        if (coords?.length === 2) {
            map.value.flyTo({ center: coords, zoom: 12, duration: 1000 });
        }
    } catch (_) {}
};

const switchMapStyle = (styleId) => {
    const found = mapStyles.find((s) => s.id === styleId);
    if (!found || !map.value) return;
    activeStyleId.value = styleId;
    map.value.setStyle(found.style);
    map.value.once("style.load", () => {
        setupMapLayers();
        renderStopMarkers();
        renderRouteSegmentsOnMap();
    });
};

const createTruckMarkerElement = () => {
    const el = document.createElement("div");
    el.className = "flex items-center justify-center w-9 h-9 rounded-full bg-[#0876CD] border-2 border-white shadow-lg";
    el.innerHTML = `<svg class="w-5 h-5 text-white" viewBox="0 0 24 24" fill="currentColor"><path d="M12 2L19 21L12 17L5 21L12 2Z"/></svg>`;
    return el;
};

const updateTruckPointOnMap = (lngLat, bearing = 0) => {
    if (!map.value || !window.maplibregl) return;
    if (!truckMarker) {
        truckMarker = new window.maplibregl.Marker({
            element: createTruckMarkerElement(),
            rotationAlignment: "map",
        })
            .setLngLat(lngLat)
            .addTo(map.value);
    } else {
        truckMarker.setLngLat(lngLat);
    }
    truckMarker.setRotation(bearing);
};

const fetchDirectOsrmRoute = async (validStops) => {
    const coordsParam = validStops
        .map((s) => `${parseFloat(s.longitude)},${parseFloat(s.latitude)}`)
        .join(";");
    const resp = await fetch(
        `https://router.project-osrm.org/route/v1/driving/${coordsParam}?overview=full&geometries=geojson&steps=true`
    );
    if (!resp.ok) return null;
    const json = await resp.json();
    const osrmRoute = json?.routes?.[0];
    if (!osrmRoute?.geometry?.coordinates?.length) return null;

    const legs = (osrmRoute.legs || []).map((leg, idx) => {
        const legCoords = [];
        for (const step of leg.steps || []) {
            for (const pt of step?.geometry?.coordinates || []) {
                const last = legCoords[legCoords.length - 1];
                if (!last || last[0] !== pt[0] || last[1] !== pt[1]) {
                    legCoords.push(pt);
                }
            }
        }
        return {
            from_index: idx,
            to_index: idx + 1,
            distance_km: roundTo((leg.distance || 0) / 1000, 2),
            duration_minutes: Math.ceil((leg.duration || 0) / 60),
            coordinates: legCoords.length >= 2 ? legCoords : null,
        };
    });

    return {
        provider: "osrm",
        total_distance_km: roundTo((osrmRoute.distance || 0) / 1000, 2),
        total_duration_minutes: Math.ceil((osrmRoute.duration || 0) / 60),
        geometry: osrmRoute.geometry,
        legs,
    };
};

const fetchRoadRoute = async (waypoints) => {
    const turf = window.turf;
    const validStops = waypoints.filter((s) => s.latitude && s.longitude);
    if (!turf || validStops.length < 2) {
        legGeometries.value = [];
        routeSummary.value = { totalDistanceKm: 0, totalDurationMin: 0, provider: "" };
        return;
    }

    let res = null;
    try {
        const { data } = await axios.post(route("deliveries.route-preview"), {
            waypoints: validStops.map((s) => ({
                latitude: parseFloat(s.latitude),
                longitude: parseFloat(s.longitude),
            })),
        });
        res = data?.data ?? null;
    } catch (e) {
        console.warn("Backend route-preview failed, trying direct OSRM", e);
    }

    if (!res || res.provider !== "osrm") {
        try {
            const directOsrm = await fetchDirectOsrmRoute(validStops);
            if (directOsrm) {
                res = directOsrm;
            }
        } catch (e) {
            console.warn("Direct OSRM fallback failed", e);
        }
    }

    if (res?.geometry?.coordinates?.length >= 2) {
        routeGeoJson.value = turf.lineString(res.geometry.coordinates);
        legGeometries.value = [];

        for (let i = 0; i < validStops.length - 1; i++) {
            const legCoords = res.legs?.[i]?.coordinates;
            let legLine = null;
            if (Array.isArray(legCoords) && legCoords.length >= 2) {
                legLine = turf.lineString(legCoords);
            } else {
                const ptStart = turf.point([parseFloat(validStops[i].longitude), parseFloat(validStops[i].latitude)]);
                const ptEnd = turf.point([parseFloat(validStops[i + 1].longitude), parseFloat(validStops[i + 1].latitude)]);
                legLine = turf.lineSlice(ptStart, ptEnd, routeGeoJson.value);
            }
            legGeometries.value.push({
                fromIndex: i,
                toIndex: i + 1,
                line: legLine,
                distanceKm: res.legs?.[i]?.distance_km ?? roundTo(turf.length(legLine, { units: "kilometers" }), 2),
                durationMin: res.legs?.[i]?.duration_minutes ?? 30,
            });
        }

        routeSummary.value = {
            totalDistanceKm: res.total_distance_km ?? 0,
            totalDurationMin: res.total_duration_minutes ?? 0,
            provider: res.provider ?? "osrm",
        };

        emit("routeCalculated", {
            ...routeSummary.value,
            legs: legGeometries.value,
        });

        renderRouteSegmentsOnMap();
    }
};

const updateGeoJsonSource = (sourceId, data) => {
    const src = map.value?.getSource(sourceId);
    if (src) src.setData(data);
};

const renderRouteSegmentsOnMap = () => {
    const turf = window.turf;
    if (!map.value || !routeGeoJson.value || !turf) return;

    let lastCompletedIdx = 0;
    props.stops.forEach((s, idx) => {
        if (s.status_pool || s.stop_status === "completed") lastCompletedIdx = idx;
    });
    activeStopIndex.value = lastCompletedIdx;

    const completedFeatures = [];
    const activeFeatures = [];
    const upcomingFeatures = [];

    legGeometries.value.forEach((leg, idx) => {
        if (idx < lastCompletedIdx) {
            completedFeatures.push(leg.line);
        } else if (idx === lastCompletedIdx) {
            activeFeatures.push(leg.line);
        } else {
            upcomingFeatures.push(leg.line);
        }
    });

    updateGeoJsonSource("route-completed", turf.featureCollection(completedFeatures));
    updateGeoJsonSource("route-active", turf.featureCollection(activeFeatures));
    updateGeoJsonSource("route-upcoming", turf.featureCollection(upcomingFeatures));

    const geofencePolygons = props.stops
        .filter((s) => s.latitude && s.longitude)
        .map((s) =>
            turf.circle(
                [parseFloat(s.longitude), parseFloat(s.latitude)],
                (s.geofence_radius_meters || 400) / 1000,
                {
                    steps: 48,
                    units: "kilometers",
                    properties: { status: s.status_pool || s.stop_status === "completed" ? "completed" : "pending" },
                }
            )
        );
    updateGeoJsonSource("geofence-zones", turf.featureCollection(geofencePolygons));

    if (props.liveVehiclePos?.longitude && props.liveVehiclePos?.latitude) {
        updateTruckPointOnMap(
            [parseFloat(props.liveVehiclePos.longitude), parseFloat(props.liveVehiclePos.latitude)],
            props.liveVehiclePos.heading || 0
        );
    } else {
        const initialStop = props.stops[lastCompletedIdx] || props.stops[0];
        if (initialStop?.longitude && initialStop?.latitude) {
            updateTruckPointOnMap([parseFloat(initialStop.longitude), parseFloat(initialStop.latitude)], 0);
        }
    }

    const validCoords = props.stops
        .filter((s) => s.latitude && s.longitude)
        .map((s) => [parseFloat(s.longitude), parseFloat(s.latitude)]);
    if (validCoords.length >= 2 && window.maplibregl) {
        const bounds = validCoords.reduce(
            (b, c) => b.extend(c),
            new window.maplibregl.LngLatBounds(validCoords[0], validCoords[0])
        );
        map.value.fitBounds(bounds, { padding: 65, maxZoom: 12, duration: 600 });
    }
};

const animateTransitionBetweenStops = (fromStopIdx, toStopIdx, durationMs = 4000) => {
    const turf = window.turf;
    const targetLeg = legGeometries.value.find((l) => l.fromIndex === fromStopIdx && l.toIndex === toStopIdx);
    if (!targetLeg || !map.value || !turf) return;

    if (animationFrameId) cancelAnimationFrame(animationFrameId);
    isAnimating.value = true;

    const line = targetLeg.line;
    const totalLengthKm = Math.max(0.01, turf.length(line, { units: "kilometers" }));
    const startTime = performance.now();

    const stepFrame = (now) => {
        const rawProgress = Math.min((now - startTime) / durationMs, 1);
        const easedProgress = easeInOutCubic(rawProgress);
        const currentDistKm = Math.max(0.001, easedProgress * totalLengthKm);

        const currentPoint = turf.along(line, currentDistKm, { units: "kilometers" });
        const lookAheadDistKm = Math.min(totalLengthKm, currentDistKm + 0.05);
        const lookAheadPoint = turf.along(line, lookAheadDistKm, { units: "kilometers" });

        if (currentDistKm < totalLengthKm) {
            const targetBearing = turf.bearing(currentPoint, lookAheadPoint);
            currentRotation = lerpBearing(currentRotation, targetBearing, 0.22);
        }

        updateTruckPointOnMap(currentPoint.geometry.coordinates, currentRotation);

        const passedSlice = turf.lineSliceAlong(line, 0, currentDistKm, { units: "kilometers" });
        const previousCompleted = legGeometries.value
            .filter((l) => l.fromIndex < fromStopIdx)
            .map((l) => l.line);
        updateGeoJsonSource("route-completed", turf.featureCollection([...previousCompleted, passedSlice]));

        if (localFollowCamera.value) {
            map.value.easeTo({
                center: currentPoint.geometry.coordinates,
                bearing: currentRotation,
                pitch: 45,
                duration: 0,
            });
        }

        if (rawProgress < 1) {
            animationFrameId = requestAnimationFrame(stepFrame);
        } else {
            isAnimating.value = false;
            activeStopIndex.value = toStopIdx;
        }
    };

    animationFrameId = requestAnimationFrame(stepFrame);
};

const playNextLegAnimation = () => {
    const fromIdx = Math.min(activeStopIndex.value, Math.max(0, legGeometries.value.length - 1));
    const toIdx = Math.min(fromIdx + 1, props.stops.length - 1);
    if (fromIdx < toIdx) {
        animateTransitionBetweenStops(fromIdx, toIdx, 4000);
    } else if (legGeometries.value.length > 0) {
        animateTransitionBetweenStops(0, 1, 4000);
    }
};

const renderStopMarkers = () => {
    const maplibregl = window.maplibregl;
    if (!map.value || !maplibregl) return;

    stopMarkers.forEach((m) => m.remove());
    stopMarkers = [];

    props.stops.forEach((stop, idx) => {
        if (!stop.latitude || !stop.longitude) return;

        const isCompleted = stop.status_pool || stop.stop_status === "completed";
        const isCurrentTarget = idx === activeStopIndex.value + 1;

        const pinEl = document.createElement("div");
        pinEl.className = "relative flex items-center justify-center cursor-pointer";
        const bgClass = isCompleted ? "bg-emerald-500" : isCurrentTarget ? "bg-[#0876CD]" : "bg-slate-500";
        const pulseHtml = isCurrentTarget
            ? `<span class="absolute w-8 h-8 rounded-full bg-[#0876CD]/35 animate-ping"></span>`
            : "";
        pinEl.innerHTML = `${pulseHtml}<div class="relative z-10 w-6 h-6 rounded-full ${bgClass} border-2 border-white shadow-md flex items-center justify-center text-[11px] font-bold text-white">${idx + 1}</div>`;

        const label = stop.name || stop.location_pool?.name || stop.pool_type;
        const popupHtml = `<div class="text-xs font-sans"><div class="font-bold text-[#163D64]">${idx + 1}. ${label}</div><div class="text-slate-500 capitalize">${stop.pool_type || ""}</div></div>`;

        const marker = new maplibregl.Marker({
            element: pinEl,
            draggable: props.mode === "builder",
        })
            .setLngLat([parseFloat(stop.longitude), parseFloat(stop.latitude)])
            .setPopup(new maplibregl.Popup({ offset: 18 }).setHTML(popupHtml))
            .addTo(map.value);

        marker.on("dragend", () => {
            const lngLat = marker.getLngLat();
            const cloned = [...props.stops];
            cloned[idx] = {
                ...cloned[idx],
                latitude: lngLat.lat.toFixed(6),
                longitude: lngLat.lng.toFixed(6),
            };
            emit("update:stops", cloned);
        });

        stopMarkers.push(marker);
    });
};

const setupMapLayers = () => {
    const turf = window.turf;
    if (!map.value || !turf) return;

    ["geofence-zones", "route-upcoming", "route-active", "route-completed"].forEach((id) => {
        if (!map.value.getSource(id)) {
            map.value.addSource(id, { type: "geojson", data: turf.featureCollection([]) });
        }
    });

    if (!map.value.getLayer("geofence-fill")) {
        map.value.addLayer({
            id: "geofence-fill",
            type: "fill",
            source: "geofence-zones",
            paint: {
                "fill-color": ["case", ["==", ["get", "status"], "completed"], "#10B981", "#0876CD"],
                "fill-opacity": 0.14,
            },
        });
    }

    if (!map.value.getLayer("route-upcoming-layer")) {
        map.value.addLayer({
            id: "route-upcoming-layer",
            type: "line",
            source: "route-upcoming",
            layout: { "line-join": "round", "line-cap": "round" },
            paint: { "line-color": "#94A3B8", "line-width": 4, "line-dasharray": [2, 2] },
        });
    }

    if (!map.value.getLayer("route-active-layer")) {
        map.value.addLayer({
            id: "route-active-layer",
            type: "line",
            source: "route-active",
            layout: { "line-join": "round", "line-cap": "round" },
            paint: { "line-color": "#0876CD", "line-width": 5 },
        });
    }

    if (!map.value.getLayer("route-completed-layer")) {
        map.value.addLayer({
            id: "route-completed-layer",
            type: "line",
            source: "route-completed",
            layout: { "line-join": "round", "line-cap": "round" },
            paint: { "line-color": "#10B981", "line-width": 5 },
        });
    }
};

const initMapLibre = () => {
    const maplibregl = window.maplibregl;
    const turf = window.turf;
    if (!maplibregl || !turf || !mapContainer.value) return;

    if (window.pmtiles && !window.__markaPmtilesRegistered) {
        const protocol = new window.pmtiles.Protocol();
        maplibregl.addProtocol("pmtiles", protocol.tile);
        window.__markaPmtilesRegistered = true;
    }

    map.value = new maplibregl.Map({
        container: mapContainer.value,
        style: mapStyles[0].style,
        center: [109.14, -6.87],
        zoom: 6,
        pitch: 15,
        attributionControl: false,
    });

    map.value.addControl(new maplibregl.AttributionControl({ compact: true }), "top-left");
    map.value.addControl(new maplibregl.NavigationControl(), "top-right");

    map.value.on("load", () => {
        setupMapLayers();
        renderStopMarkers();
        fetchRoadRoute(props.stops);
    });

    map.value.on("click", async (e) => {
        if (props.mode !== "builder") return;
        const { lng, lat } = e.lngLat;

        let label = `Titik Rute #${props.stops.length + 1}`;
        try {
            const res = await axios.get(route("deliveries.geocode-reverse"), {
                params: { latitude: lat.toFixed(6), longitude: lng.toFixed(6) },
            });
            if (res.data?.data?.label) label = res.data.data.label;
        } catch (_) {}

        const newStop = {
            location_pool_id: null,
            name: label,
            pool_type: props.defaultPoolType || (props.stops.length === 0 ? "keberangkatan" : "unloading"),
            latitude: lat.toFixed(6),
            longitude: lng.toFixed(6),
            order: props.stops.length + 1,
            status_pool: false,
            geofence_radius_meters: 400,
        };

        emit("update:stops", [...props.stops, newStop]);
    });

    if (typeof ResizeObserver !== "undefined" && mapContainer.value) {
        const ro = new ResizeObserver(() => {
            map.value?.resize();
        });
        ro.observe(mapContainer.value);
    }
};

watch(
    () => props.stops,
    (newStops, oldStops) => {
        renderStopMarkers();
        fetchRoadRoute(newStops);

        if (oldStops && oldStops.length === newStops.length) {
            const newlyCompletedIdx = newStops.findIndex(
                (s, i) =>
                    (s.status_pool || s.stop_status === "completed") &&
                    !(oldStops[i]?.status_pool || oldStops[i]?.stop_status === "completed")
            );
            if (newlyCompletedIdx > 0) {
                animateTransitionBetweenStops(newlyCompletedIdx - 1, newlyCompletedIdx, 4000);
            }
        }
    },
    { deep: true }
);

onMounted(() => initMapLibre());
onBeforeUnmount(() => {
    if (animationFrameId) cancelAnimationFrame(animationFrameId);
    if (truckMarker) truckMarker.remove();
    if (map.value) map.value.remove();
});

defineExpose({ animateTransitionBetweenStops });
</script>
