<script setup>
import axios from "axios";
import { onMounted, ref, watch } from "vue";
import { bool, object } from "vue-types";
import VDialog from "@/components/VDialog/index.vue";
import debounce from "@/composables/debounce";
import { notify } from "notiwind";
import VLoading from "@/components/VLoading/index.vue";
import VMapRouteEngine from "@/components/VMapRouteEngine/index.vue";

const props = defineProps({
    openDialog: bool(),
    updateAction: bool().def(false),
    data: object().def({}),
    additional: object().def({}),
});

const emit = defineEmits(["close", "successSubmit"]);
const map = ref();
const mapContainer = ref();

const isLoading = ref(false);
const deliveryPools = ref([]);

const getData = debounce(async (page) => {
    isLoading.value = true;
    axios
        .get(
            route("deliveries.data-map-delivery-pool", {
                id: props.additional.id,
            }),
            {
                params: {
                    page: page,
                    all: 1,
                },
            }
        )
        .then((res) => {
            // add new data to the existing data
            const data = res.data.data;
            deliveryPools.value = data;
            initializeMap();
        })
        .catch((res) => {
            notify(
                {
                    type: "error",
                    group: "top",
                    text: res,
                },
                2500
            );
        })
        .finally(() => (isLoading.value = false));
}, 500);

const openModal = () => {};

const closeModal = () => {
    if (map.value) {
        map.value.remove();
    }
};

const initializeMap = () => {
    map.value = L.map(mapContainer.value).setView(
        [-6.5957193, 108.9321604],
        8
    );
    L.tileLayer("https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png", {
        maxZoom: 18,
        attribution:
            "Map uses the free version, you can use the pro version to access more features",
        // '&copy; <a href="https://www.openstreetmap.org/copyright">OpenStreetMap</a> contributors',
    }).addTo(map.value);

    var icon = new L.Icon({
        iconUrl: "https://ik.imagekit.io/ef57ibaaq/BSP%20Assets/loading.png",
        iconSize: [30, 41],
        iconAnchor: [12, 41],
        popupAnchor: [1, -34],
    });

    deliveryPools.value.forEach(function (location) {
        let icon;

        if (
            location.pool_type === "keberangkatan" ||
            location.pool_type === "pulang"
        ) {
            icon = new L.Icon({
                iconUrl:
                    "https://ik.imagekit.io/ef57ibaaq/BSP%20Assets/garasinew.png",
                iconSize: [30, 40],
                iconAnchor: [12, 41],
                popupAnchor: [1, -34],
            });
        } else if (location.pool_type === "loading") {
            icon = new L.Icon({
                iconUrl:
                    "https://ik.imagekit.io/ef57ibaaq/BSP%20Assets/loading.png",
                iconSize: [30, 40],
                iconAnchor: [12, 41],
                popupAnchor: [1, -34],
            });
        } else if (location.pool_type === "unloading") {
            icon = new L.Icon({
                iconUrl:
                    "https://ik.imagekit.io/ef57ibaaq/BSP%20Assets/unloading.png",
                iconSize: [45, 45],
                iconAnchor: [12, 41],
                popupAnchor: [1, -34],
            });
        } else {
            icon = new L.Icon({
                iconUrl:
                    "https://ik.imagekit.io/ef57ibaaq/BSP%20Assets/checkpoint.png",
                iconSize: [45, 40],
                iconAnchor: [12, 41],
                popupAnchor: [1, -34],
            });
        }

        let marker = L.marker([location.latitude, location.longitude], {
            icon: icon,
        })
            .addTo(map.value)
        marker.bindPopup(`
            <b>Nama: </b> ${location.location_pool.name} <br>
            <b>Area: </b> ${location.location_pool.type_area} <br>
            <b>Tipe: </b> ${location.pool_type} <br>
            <b>Waktu: </b> ${location.checked_date} <br>
            <b>Status: </b> ${location.status ? "Selesai" : "Belum"} <br><br>
            <a target='_blank' href='https://www.google.com/maps/place/${
                location.latitude
            },${location.longitude}'>View on GMaps</a> <br/>
        `);
    });

    // Trigger a resize event on the map
    setTimeout(() => {
        map.value.invalidateSize();
    }, 0);
};

onMounted(async () => {
    // if (props.openDialog && !isLoading.value) {
    if (props.openDialog) {
        isLoading.value = true;
        getData(1);
        // initializeMap();
    }
});

// Watch for the dialog to open and initialize the map
// watch(
//     () => props.openDialog,
//     (newValue) => {
//         if (newValue) {
//             initializeMap();
//         }
//     }
// );
</script>

<template>
    <VDialog
        :showModal="openDialog"
        title="Pool Checked Map"
        @opened="openModal"
        @closed="closeModal"
        size="5xl"
    >
        <template v-slot:close>
            <button
                class="text-slate-400 hover:text-slate-500"
                @click="$emit('close')"
            >
                <div class="sr-only">Close</div>
                <svg class="w-4 h-4 fill-current">
                    <path
                        d="M7.95 6.536l4.242-4.243a1 1 0 111.415 1.414L9.364 7.95l4.243 4.242a1 1 0 11-1.415 1.415L7.95 9.364l-4.243 4.243a1 1 0 01-1.414-1.415L6.536 7.95 2.293 3.707a1 1 0 011.414-1.414L7.95 6.536z"
                    />
                </svg>
            </button>
        </template>
        <template v-slot:content>
            <div
                v-if="isLoading"
                class="my-3 flex flex-col items-center gap-3 justify-center"
            >
                <VLoading class="w-3" />
                <label for="" class="text-xs text-slate-400">
                    Fetching data map ...
                </label>
            </div>
            <div v-else-if="deliveryPools.length === 0 && !isLoading">
                <div class="flex flex-col items-center w-full my-10">
                    <VEmpty />
                    <div
                        class="text-lg font-medium mt-9 text-slate-500 md:text-xl"
                    >
                        No have data pool checked
                    </div>
                </div>
            </div>
            <div v-else style="height: 550px; width: 100%">
                <VMapRouteEngine
                    mode="live_tracking"
                    :stops="deliveryPools"
                />
            </div>
        </template>
    </VDialog>
</template>
