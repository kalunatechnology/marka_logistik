<script>
export default {
    layout: AppLayout,
};
</script>
<script setup>
import dayjs from "dayjs";
import axios from "axios";

import { notify } from "notiwind";
import { object, string, any, bool } from "vue-types";
import { Head, Link } from "@inertiajs/vue3";
import { ref, onMounted, reactive, computed } from "vue";
import AppLayout from "@/layouts/apps.vue";
import VBack from "@/components/src/icons/VBack.vue";
import VTrash from "@/components/src/icons/VTrash.vue";
import VButton from "@/components/VButton/index.vue";
import VInput from "@/components/VInput/index.vue";
import VUpload from "@/components/VUpload/index.vue";
import VRadio from "@/components/VRadio/index.vue";
import VSelect from "@/components/VSelect/index.vue";
import VBreadcrumb from "@/components/VBreadcrumb/index.vue";
import VSwitch from "@/components/VSwitch/index.vue";
import VDialog from "@/components/VDialog/index.vue";
import VMapRouteEngine from "@/components/VMapRouteEngine/index.vue";
import debounce from "@/composables/debounce";
import { router } from "@inertiajs/vue3";

const props = defineProps({
    title: string(),
    updateAction: bool().def(false),
    data: object(),
    additional: any(),
});

const isLoading = ref(false);
const isLoadingPage = ref(false);
const formError = ref({});
const form = ref({});
const customRoute = ref(false);
const formCustomRoute = ref([
    {
        location_pool_id: "",
        pool_type: "",
    },
]);
const trailerList = ref([]);
const driverList = ref([]);
const assistantDriverList = ref([]);

const breadcrumb = [
    {
        name: "Dashboard",
        active: false,
        to: route("dashboard.index"),
    },
    {
        name: "Pengiriman",
        active: false,
    },
    {
        name: "Penugasan",
        active: false,
        to: route("trailers.trailer.index"),
    },
    {
        name: props.data ? "Ubah Penugasan" : "Buat Penugasan",
        active: true,
    },
];

const poolType = [
    {
        id: 1,
        label: "Keberangkatan",
        value: "keberangkatan",
    },
    {
        id: 2,
        label: "Rest Point",
        value: "pool",
    },
    {
        id: 3,
        label: "Loading",
        value: "loading",
    },
    {
        id: 4,
        label: "Rest Point Loading -> UnLoading",
        value: "pool_after_loading",
    },
    {
        id: 5,
        label: "Unloading",
        value: "unloading",
    },

    {
        id: 6,
        label: "Pulang",
        value: "pulang",
    },
];

const handleCancel = () => {
    router.visit(route("trailers.trailer.index"));
};

const handleDate = (field) => {
    if (form.value[field]) {
        formError.value[field] = "";
        form.value[field] = dayjs(form.value[field]).format(
            "YYYY-MM-DD HH:mm:ss"
        );
    }
};

const handleAddRow = () => {
    formCustomRoute.value.push({
        location_pool_id: "",
        pool_type: "",
        name: "",
        latitude: "",
        longitude: "",
    });
};

const onSelectCustomPool = (index, poolId) => {
    formError.value.location_pool_id = "";
    const pools = props.additional?.location_pools_full || [];
    const found = pools.find((p) => Number(p.id) === Number(poolId));
    if (found) {
        formCustomRoute.value[index].name = found.name;
        formCustomRoute.value[index].latitude = found.latitude || "";
        formCustomRoute.value[index].longitude = found.longitude || "";
        if (!formCustomRoute.value[index].pool_type && found.pool_type) {
            formCustomRoute.value[index].pool_type = String(found.pool_type).toLowerCase();
        }
    }
};

const switchRowToPool = (index) => {
    formCustomRoute.value[index].latitude = "";
    formCustomRoute.value[index].longitude = "";
    formCustomRoute.value[index].name = "";
    formCustomRoute.value[index].location_pool_id = "";
};

const showMapModal = ref(false);
const activeMapPoolType = ref("");

const customLoadingStop = computed(() =>
    formCustomRoute.value.find(
        (s) => s.pool_type === "loading" && (s.location_pool_id || (s.latitude && s.longitude))
    )
);

const customUnloadingStop = computed(() =>
    formCustomRoute.value.find(
        (s) => s.pool_type === "unloading" && (s.location_pool_id || (s.latitude && s.longitude))
    )
);

const moveRouteRow = (index, direction) => {
    const target = index + direction;
    if (target < 0 || target >= formCustomRoute.value.length) return;
    const cloned = [...formCustomRoute.value];
    const [item] = cloned.splice(index, 1);
    cloned.splice(target, 0, item);
    formCustomRoute.value = cloned.map((s, idx) => ({ ...s, order: idx + 1 }));
};

const applyQuickFlowRoute = () => {
    const pools = props.additional?.location_pools_full || [];
    const byId = (id) => pools.find((p) => Number(p.id) === Number(id));
    const origin = byId(1);
    const loading = byId(form.value.destionation_loading_id) || byId(5);
    const unloading = byId(form.value.destionation_unloading_id) || byId(11);
    const pulang = byId(2);

    const preset = [
        origin && { ...origin, location_pool_id: origin.id, pool_type: "keberangkatan" },
        loading && { ...loading, location_pool_id: loading.id, pool_type: "loading" },
        unloading && { ...unloading, location_pool_id: unloading.id, pool_type: "unloading" },
        pulang && { ...pulang, location_pool_id: pulang.id, pool_type: "pulang" },
    ]
        .filter(Boolean)
        .map((s, idx) => ({
            location_pool_id: s.location_pool_id,
            name: s.name,
            pool_type: s.pool_type,
            latitude: s.latitude || "",
            longitude: s.longitude || "",
            order: idx + 1,
        }));

    if (preset.length > 0) {
        formCustomRoute.value = preset;
    }
};

const handleMapStopsUpdate = (newStops) => {
    formCustomRoute.value = (newStops || [])
        .filter((s, idx) => idx > 0 || s.location_pool_id || (s.latitude && s.longitude))
        .map((s, idx) => ({
            ...s,
            order: idx + 1,
            pool_type: idx === 0 && !s.pool_type ? "keberangkatan" : s.pool_type || "unloading",
        }));
};

const handleRemoveRow = (index) => {
    if (formCustomRoute.value.length == 1) {
        return;
    }

    formCustomRoute.value.splice(index, 1);
};

const getError = (property, index) => {
    return formError.value["custom_pool." + index + "." + property];
};

const templatePreviewStops = computed(() => {
    const pools = props.additional?.location_pools_full || [];
    const byId = (id) => pools.find((p) => Number(p.id) === Number(id));
    const loadingStop = byId(form.value.destionation_loading_id) || byId(5);
    const origin = byId(1);
    const rest1 = byId(3);
    const rest2 = byId(4);
    const unloading =
        form.value.route_template === "template2"
            ? byId(12)
            : byId(form.value.destionation_unloading_id) || byId(11);
    const pulang = byId(2);

    return [origin, rest1, rest2, loadingStop, unloading, pulang]
        .filter((p) => p && p.latitude && p.longitude)
        .map((p, i) => ({ ...p, order: i + 1, status_pool: false }));
});

const optimizeCustomRoute = async () => {
    const valid = formCustomRoute.value.filter((s) => s.latitude && s.longitude);
    if (valid.length < 3) return;
    try {
        const res = await axios.post(route("deliveries.route-optimize"), {
            waypoints: formCustomRoute.value,
        });
        if (res.data?.data?.stops) {
            formCustomRoute.value = res.data.data.stops;
        }
    } catch (e) {
        console.error("Optimize route failed", e);
    }
};

const isUpdated = async () => {
    if (props.data) {
        isLoadingPage.value = true;
        form.value = Object.assign(form.value, props.data);

        await getAssistantDriver(props.data.driver_id);
    } else {
        form.value = ref({});
    }
};

const getTrailer = async () => {
    isLoadingPage.value = true;
    let trailer;
    if (props.updateAction) {
        trailer = "?trailer=" + props.data.trailer_id;
    } else {
        trailer = "";
    }

    trailerList.value = [];
    axios
        .get(route("deliveries.assigned.get-trailer") + trailer)
        .then((res) => {
            trailerList.value = res.data;
        })
        .catch((res) => {
            notify(
                {
                    type: "error",
                    group: "top",
                    text: res.response.data.meta.error,
                },
                2500
            );
        })
        .finally(() => (isLoadingPage.value = false));
};

const selectedDriver = async (driverId) => {
    await getAssistantDriver(driverId);

    form.value.assistant_driver_id = null;
};

const getDriver = async () => {
    isLoadingPage.value = true;
    let driver;
    if (props.updateAction) {
        driver =
            "?driver=" +
            props.data.driver_id +
            "&assistant=" +
            props.data.assistant_driver_id;
    } else {
        driver = "";
    }

    driverList.value = [];
    axios
        .get(route("deliveries.assigned.get-driver") + driver)
        .then((res) => {
            driverList.value = res.data;
        })
        .catch((res) => {
            notify(
                {
                    type: "error",
                    group: "top",
                    text: res.response.data.meta.error,
                },
                2500
            );
        })
        .finally(() => (isLoadingPage.value = false));
};

const getAssistantDriver = async (driverId) => {
    let assistant;
    if (props.updateAction) {
        assistant =
            "?driver=" +
            props.data.driver_id +
            "&assistant=" +
            props.data.assistant_driver_id;
    } else {
        assistant = "";
    }

    assistantDriverList.value = [];
    axios
        .get(
            route("deliveries.assigned.get-assistant-driver", driverId) +
                assistant
        )
        .then((res) => {
            assistantDriverList.value = res.data;
        })
        .catch((res) => {
            notify(
                {
                    type: "error",
                    group: "top",
                    text: res.response.data.meta.error,
                },
                2500
            );
        })
        .finally(() => (isLoadingPage.value = false));
};

const onSelectUnloading = async (event) => {
    formError.value.destionation_unloading_id = "";
    if (event == 11) {
        form.value.route_template = "template1";
    } else if (event == 12) {
        form.value.route_template = "template2";
    } else {
        form.value.route_template = "custom";
    }
};

const submit = () => {
    /* Only Create Data */

    const url = route("deliveries.assigned.create.data");

    isLoading.value = true;

    let body = {
        ...form.value,
        is_custom_route: customRoute.value,
        custom_pool: formCustomRoute.value,
        route_template: form.value.route_template,
    };

    axios
        .post(url, body)
        .then((res) => {
            form.value = ref({});

            router.visit(
                route("deliveries.detail.index", { id: res.data.data.id })
            );

            notify(
                {
                    type: "success",
                    group: "top",
                    text: res.data.meta.message,
                },
                2500
            );
        })
        .catch((res) => {
            // Handle validation errors
            const result = res.response.data;
            const metaError = res.response.data.meta?.error;
            if (result.hasOwnProperty("errors")) {
                formError.value = ref({});
                Object.keys(result.errors).map((key) => {
                    formError.value[key] = result.errors[key].toString();
                });
            }

            if (metaError) {
                notify(
                    {
                        type: "error",
                        group: "top",
                        text: metaError,
                    },
                    2500
                );
            } else {
                notify(
                    {
                        type: "error",
                        group: "top",
                        text: result.message,
                    },
                    2500
                );
            }
        })
        .finally(() => (isLoading.value = false));
};

onMounted(async () => {
    await getTrailer();
    await getDriver();
    await isUpdated();
});
</script>

<template>
    <Head :title="props.title" />
    <VBreadcrumb :routes="breadcrumb" />
    <div class="flex items-center justify-between mb-4 sm:mb-6">
        <div class="flex items-center justify-start space-x-2">
            <Link
                :href="route('deliveries.assigned.index')"
                class="cursor-pointer"
            >
                <VBack width="33" height="33" @mouseover="true" />
            </Link>
            <h1 class="text-2xl font-bold md:text-3xl text-slate-800">
                {{ props.data ? "Ubah Penugasan" : "Buat Penugasan" }}
            </h1>
        </div>
        <VButton
            :is-loading="isLoading"
            label="Buat Penugasan"
            type="primary"
            @click="submit"
        />
    </div>
    <div
        class="bg-white border rounded-sm shadow-lg border-slate-200 min-h-[40vh] sm:min-h-[50vh]"
    >
        <div class="px-5 py-5 content">
            <div class="grid gap-5 lg:grid-cols-2">
                <div class="space-y-6">
                    <div class="mb-3">
                        <h1 class="text-lg font-semibold">
                            Penugasan Pengiriman
                        </h1>
                    </div>
                    <div class="grid gap-5 md:grid-cols-2 lg:grid-cols-2">
                        <!-- <VInput
                            placeholder="Nomor Penugasan"
                            label="Nomor Penugasan (Optional)"
                            :required="false"
                            v-model="form.delivery_number"
                            :errorMessage="formError.delivery_number"
                            @update:modelValue="formError.delivery_number = ''"
                            :tooltip="true"
                            tooltipBg="white"
                        >
                            <template #tooltip>
                                <h2 class="text-xs font-semibold">
                                    Nomor Penugasan.
                                </h2>
                                <p class="text-xs text-slate-800">
                                    Nomor penugasan akan otomatis digenerate
                                    oleh sistem jika tidak diisi.
                                </p>
                            </template>
                        </VInput> -->
                        <div>
                            <label
                                class="block mb-1 text-sm font-medium text-slate-600"
                            >
                                Tanggal & Waktu Penugasan
                                <span class="text-rose-500">*</span>
                            </label>
                            <Datepicker
                                v-model="form.delivery_date"
                                @update:modelValue="handleDate('delivery_date')"
                                time-picker-inline
                                enable-time-picker
                                :clearable="false"
                                placeholder="Pilih Tanggal & Waktu"
                                :class="{ date_error: formError.delivery_date }"
                            />
                            <span
                                class="text-xs text-rose-500"
                                v-if="formError.delivery_date"
                                >{{ formError.delivery_date }}</span
                            >
                        </div>
                        <VSelect
                            placeholder="Pilih Armada"
                            :required="true"
                            v-model="form.trailer_id"
                            :options="trailerList"
                            label="Pilih Armada"
                            :errorMessage="formError.trailer_id"
                            @update:modelValue="formError.trailer_id = ''"
                            :tooltip="true"
                            tooltipBg="white"
                        >
                            <template #tooltip>
                                <h2 class="text-xs font-semibold">
                                    Custom Rute
                                </h2>
                                <p class="text-xs text-slate-800">
                                    Maintenance
                                </p>
                            </template>
                        </VSelect>
                    </div>
                    <div class="grid gap-5 md:grid-cols-2 lg:grid-cols-2">
                        <VSelect
                            label="Profil Operasional Industri"
                            placeholder="Pilih Profil (Default: Car Carrier)"
                            v-model="form.operation_profile_code"
                            :required="false"
                            :options="additional.operation_profiles || {}"
                        />
                        <VSelect
                            label="Tipe Perjalanan"
                            placeholder="Pilih Tipe Perjalanan"
                            v-model="form.trip_type"
                            :required="false"
                            :options="additional.trip_types || {}"
                        />
                    </div>
                    <div class="grid gap-5 md:grid-cols-2 lg:grid-cols-2">
                        <VSelect
                            label="Pilih Driver"
                            placeholder="Pilih Driver"
                            v-model="form.driver_id"
                            :required="true"
                            :options="driverList"
                            :disabled="form.assistant_driver_id ? true : false"
                            :errorMessage="formError.driver_id"
                            @update:modelValue="selectedDriver($event)"
                        />
                        <VSelect
                            label="Pilih Asisten Driver (Opsional)"
                            placeholder="Pilih Asisten Driver"
                            v-model="form.assistant_driver_id"
                            :disabled="!form.driver_id"
                            :required="false"
                            :options="assistantDriverList"
                            :errorMessage="formError.assistant_driver_id"
                            @update:modelValue="
                                formError.assistant_driver_id = ''
                            "
                        />
                    </div>
                    <div class="grid gap-5 md:grid-cols-2 lg:grid-cols-2">
                        <div>
                            <VSelect
                                placeholder="Pilih Tujuan Loading"
                                :required="!customRoute"
                                v-model="form.destionation_loading_id"
                                :options="additional.loading_location_list"
                                label="Pilih Tujuan Loading"
                                :errorMessage="formError.destionation_loading_id"
                                @update:modelValue="
                                    formError.destionation_loading_id = ''
                                "
                            />
                            <p
                                v-if="customRoute && !form.destionation_loading_id && customLoadingStop"
                                class="mt-1 text-[11px] font-medium text-emerald-700 bg-emerald-50 border border-emerald-200 rounded px-2 py-1"
                            >
                                Otomatis dari Peta: {{ customLoadingStop.name || "Titik Loading" }}
                            </p>
                        </div>
                        <div>
                            <label
                                class="block mb-1 text-sm font-medium text-slate-600"
                            >
                                Estimasi Sampai Loading
                                <span class="text-rose-500">*</span>
                            </label>
                            <Datepicker
                                v-model="form.estimation_to_loading"
                                @update:modelValue="
                                    handleDate('estimation_to_loading')
                                "
                                time-picker-inline
                                enable-time-picker
                                :clearable="false"
                                placeholder="Pilih Tanggal & Waktu"
                                :class="{
                                    date_error: formError.estimation_to_loading,
                                }"
                            />
                            <span
                                class="text-xs text-rose-500"
                                v-if="formError.delivery_date"
                                >{{ formError.delivery_date }}</span
                            >
                        </div>
                        <div class="col-span-1">
                            <VSelect
                                placeholder="Pilih Tujuan Unloading"
                                :required="!customRoute"
                                v-model="form.destionation_unloading_id"
                                :options="additional.unloading_location_list"
                                label="Pilih Tujuan Unloading"
                                :errorMessage="
                                    formError.destionation_unloading_id
                                "
                                @update:modelValue="onSelectUnloading($event)"
                            />
                            <p
                                v-if="customRoute && !form.destionation_unloading_id && customUnloadingStop"
                                class="mt-1 text-[11px] font-medium text-emerald-700 bg-emerald-50 border border-emerald-200 rounded px-2 py-1"
                            >
                                Otomatis dari Peta: {{ customUnloadingStop.name || "Titik Unloading" }}
                            </p>
                        </div>
                    </div>
                </div>
                <div class="">
                    <div class="mb-3">
                        <h1 class="text-lg font-semibold">
                            Rute Perjalanan / Pool
                        </h1>
                    </div>

                    <!-- <div class="flex justify-end w-full my-2">
                        <div class="flex gap-2">
                            <label
                                class="mb-1 text-sm font-medium text-slate-600"
                            >
                                Custom
                            </label>
                            <VSwitch
                                label=""
                                v-model="customRoute"
                                type="inline"
                                :disabled="false"
                                :tooltip="true"
                            >
                                <template #tooltip>
                                    <h2 class="text-xs font-semibold">
                                        Custom Rute
                                    </h2>
                                    <p class="text-xs text-slate-800">
                                        Maintenance
                                    </p>
                                </template>
                            </VSwitch>
                        </div>
                    </div> -->
                    <div
                        class="w-full p-3 mt-6 space-y-6 rounded-lg bg-slate-50"
                    >
                        <!-- Custom Route View -->
                        <div v-if="customRoute" class="space-y-3">
                            <div class="flex flex-wrap items-center justify-between gap-2">
                                <div>
                                    <span class="text-xs font-bold text-[#163D64] block">Mode Rute Kustom & Peta Interaktif</span>
                                    <span class="text-[11px] text-slate-500">Klik peta atau pakai Isi Cepat untuk susun Keberangkatan → Kepulangan.</span>
                                </div>
                                <div class="flex items-center gap-2 shrink-0">
                                    <button
                                        type="button"
                                        @click="applyQuickFlowRoute"
                                        class="px-2.5 py-1 text-[11px] font-semibold rounded-md bg-emerald-50 text-emerald-700 border border-emerald-200 hover:bg-emerald-100"
                                    >
                                        Isi Cepat (Berangkat → Pulang)
                                    </button>
                                    <button
                                        type="button"
                                        @click="showMapModal = true"
                                        class="px-2.5 py-1 text-[11px] font-semibold rounded-md bg-[#E7F2FF] text-[#0876CD] border border-[#0876CD]/30 hover:bg-[#d6e8ff]"
                                    >
                                        Perbesar Peta (Pop-up)
                                    </button>
                                    <button
                                        type="button"
                                        @click="customRoute = false; form.route_template = 'template1';"
                                        class="text-xs font-semibold text-slate-500 hover:text-[#0876CD] hover:underline"
                                    >
                                        Template
                                    </button>
                                </div>
                            </div>

                            <!-- Quick Role Selector for Map Click -->
                            <div class="flex flex-wrap items-center gap-1.5 p-2 bg-white border border-slate-200 rounded-lg">
                                <span class="text-[11px] font-semibold text-slate-500 mr-1">Klik Peta Sebagai:</span>
                                <button
                                    v-for="opt in [
                                        { label: 'Otomatis', value: '' },
                                        { label: 'Keberangkatan', value: 'keberangkatan' },
                                        { label: 'Rest Point', value: 'pool' },
                                        { label: 'Loading', value: 'loading' },
                                        { label: 'Unloading', value: 'unloading' },
                                        { label: 'Pulang', value: 'pulang' },
                                    ]"
                                    :key="opt.value"
                                    type="button"
                                    @click="activeMapPoolType = opt.value"
                                    class="px-2 py-1 text-[11px] font-semibold rounded-md transition"
                                    :class="
                                        activeMapPoolType === opt.value
                                            ? 'bg-[#0876CD] text-white'
                                            : 'bg-slate-100 text-slate-600 hover:bg-slate-200'
                                    "
                                >
                                    {{ opt.label }}
                                </button>
                            </div>
                            <div class="space-y-2 overflow-visible">
                                <div
                                    class="flex flex-wrap sm:flex-nowrap items-center gap-2.5 p-2.5 bg-white border border-slate-200 rounded-lg shadow-xs"
                                    v-for="(data, index) in formCustomRoute"
                                    :key="index"
                                >
                                    <span class="w-6 h-6 rounded-full bg-[#E7F2FF] text-[#0876CD] text-xs font-bold flex items-center justify-center shrink-0">
                                        {{ index + 1 }}
                                    </span>

                                    <!-- Map-clicked custom point -->
                                    <div
                                        v-if="data.latitude && data.longitude && !data.location_pool_id"
                                        class="flex-1 min-w-[180px]"
                                    >
                                        <input
                                            type="text"
                                            v-model="formCustomRoute[index].name"
                                            placeholder="Nama titik lokasi..."
                                            class="w-full px-2.5 py-1.5 text-xs font-medium text-slate-700 bg-slate-50 border border-slate-200 rounded-md focus:outline-none focus:border-[#0876CD]"
                                        />
                                        <div class="flex items-center justify-between mt-1 text-[10px] text-slate-500">
                                            <span>Pin Peta: {{ Number(data.latitude).toFixed(4) }}, {{ Number(data.longitude).toFixed(4) }}</span>
                                            <button
                                                type="button"
                                                @click="switchRowToPool(index)"
                                                class="text-[#0876CD] hover:underline font-medium"
                                            >
                                                Ganti ke Pool
                                            </button>
                                        </div>
                                    </div>

                                    <!-- Pool dropdown -->
                                    <div v-else class="flex-1 min-w-[180px]">
                                        <VSelect
                                            class="w-full"
                                            placeholder="Pilih Lokasi Pool"
                                            :required="true"
                                            v-model="
                                                formCustomRoute[index]
                                                    .location_pool_id
                                            "
                                            :options="additional.location_pool_list"
                                            :errorMessage="
                                                getError('location_pool_id', index)
                                            "
                                            @update:modelValue="
                                                (val) => onSelectCustomPool(index, val)
                                            "
                                        />
                                    </div>

                                    <div class="w-full sm:w-44 shrink-0">
                                        <VSelect
                                            class="w-full"
                                            placeholder="Pilih Tipe Rute"
                                            :required="true"
                                            v-model="
                                                formCustomRoute[index].pool_type
                                            "
                                            :options="poolType"
                                            :errorMessage="
                                                getError('pool_type', index)
                                            "
                                            @update:modelValue="
                                                formError.pool_type = ''
                                            "
                                        />
                                    </div>

                                    <div class="flex items-center gap-1 shrink-0">
                                        <button
                                            type="button"
                                            @click="moveRouteRow(index, -1)"
                                            :disabled="index === 0"
                                            class="px-1.5 py-1 text-xs rounded bg-slate-100 hover:bg-slate-200 disabled:opacity-30"
                                            title="Naikkan urutan"
                                        >
                                            ↑
                                        </button>
                                        <button
                                            type="button"
                                            @click="moveRouteRow(index, 1)"
                                            :disabled="index === formCustomRoute.length - 1"
                                            class="px-1.5 py-1 text-xs rounded bg-slate-100 hover:bg-slate-200 disabled:opacity-30"
                                            title="Turunkan urutan"
                                        >
                                            ↓
                                        </button>
                                        <button
                                            type="button"
                                            @click="handleRemoveRow(index)"
                                            class="p-1.5 rounded-md hover:bg-rose-50 shrink-0"
                                            title="Hapus titik"
                                        >
                                            <VTrash
                                                class="!w-4 !h-4"
                                                color="danger"
                                            />
                                        </button>
                                    </div>
                                </div>
                            </div>
                            <div class="flex flex-wrap items-center gap-2 pt-1">
                                <button
                                    type="button"
                                    @click="handleAddRow"
                                    class="flex-1 px-3 py-2 text-xs font-semibold text-white rounded-lg bg-[#0876CD] hover:bg-[#163D64] transition"
                                >
                                    + Tambah Titik Pool
                                </button>
                                <button
                                    type="button"
                                    @click="optimizeCustomRoute"
                                    class="flex-1 px-3 py-2 text-xs font-semibold text-[#163D64] bg-white border border-slate-300 rounded-lg hover:bg-slate-100 transition"
                                >
                                    Optimalkan Urutan (VROOM)
                                </button>
                            </div>
                            <div class="mt-2 h-[380px] w-full rounded-lg overflow-hidden border border-slate-200">
                                <VMapRouteEngine
                                    mode="builder"
                                    :stops="formCustomRoute"
                                    :defaultPoolType="activeMapPoolType"
                                    @update:stops="handleMapStopsUpdate"
                                />
                            </div>
                        </div>

                        <div v-else>
                            <span
                                class="text-xs text-rose-500"
                                v-if="formError.route_template"
                                >{{ formError.route_template }}</span
                            >
                            <label for="template1" class="flex items-center mb-3 p-3 bg-white rounded-lg border border-slate-200 cursor-pointer hover:border-[#0876CD]">
                                <input
                                    type="radio"
                                    name="template_route"
                                    class="cursor-pointer form-radio text-[#0876CD]"
                                    id="template1"
                                    value="template1"
                                    v-model="form.route_template"
                                />
                                <span class="ml-2 text-sm font-medium text-slate-700">
                                    Rute NVDC Sunter/Cibitung/Karawang -> Relay Point Semarang (RPS)
                                </span>
                            </label>

                            <label for="template2" class="flex items-center mb-3 p-3 bg-white rounded-lg border border-slate-200 cursor-pointer hover:border-[#0876CD]">
                                <input
                                    type="radio"
                                    name="template_route"
                                    class="cursor-pointer form-radio text-[#0876CD]"
                                    id="template2"
                                    value="template2"
                                    v-model="form.route_template"
                                />
                                <span class="ml-2 text-sm font-medium text-slate-700">
                                    Rute NVDC Sunter/Cibitung/Karawang -> NVDC Ngoro Mojokerto
                                </span>
                            </label>

                            <label
                                for="custom"
                                @click="customRoute = true; form.route_template = 'custom';"
                                class="flex items-center mb-2 p-3 bg-white rounded-lg border border-slate-200 cursor-pointer hover:border-[#0876CD]"
                            >
                                <input
                                    type="radio"
                                    name="template_route"
                                    class="cursor-pointer form-radio text-[#0876CD]"
                                    id="custom"
                                    value="custom"
                                    v-model="form.route_template"
                                />
                                <span class="ml-2 text-sm font-semibold text-[#0876CD]">
                                    Custom Rute (Susun Titik & Peta Interaktif)
                                </span>
                            </label>

                            <div v-if="templatePreviewStops.length >= 2" class="mt-4 h-[340px] w-full rounded-lg overflow-hidden border border-slate-200">
                                <VMapRouteEngine
                                    mode="live_tracking"
                                    :stops="templatePreviewStops"
                                />
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- Pop-up Peta Rute Interaktif Besar -->
    <VDialog
        size="5xl"
        :showModal="showMapModal"
        title="Peta Interaktif & Penyusun Rute (Keberangkatan → Kepulangan)"
        @closed="showMapModal = false"
    >
        <template v-slot:close>
            <button
                type="button"
                class="text-slate-400 hover:text-slate-600"
                @click="showMapModal = false"
            >
                <span class="sr-only">Close</span>
                ✕
            </button>
        </template>
        <template v-slot:content>
            <div class="space-y-3">
                <div class="flex flex-wrap items-center justify-between gap-2 p-2.5 bg-slate-50 border border-slate-200 rounded-lg">
                    <div class="flex flex-wrap items-center gap-1.5">
                        <span class="text-xs font-semibold text-slate-600 mr-1">Klik Peta Sebagai:</span>
                        <button
                            v-for="opt in [
                                { label: 'Otomatis', value: '' },
                                { label: 'Keberangkatan', value: 'keberangkatan' },
                                { label: 'Rest Point', value: 'pool' },
                                { label: 'Loading', value: 'loading' },
                                { label: 'Unloading', value: 'unloading' },
                                { label: 'Pulang', value: 'pulang' },
                            ]"
                            :key="opt.value"
                            type="button"
                            @click="activeMapPoolType = opt.value"
                            class="px-2.5 py-1 text-xs font-semibold rounded-md transition"
                            :class="
                                activeMapPoolType === opt.value
                                    ? 'bg-[#0876CD] text-white'
                                    : 'bg-white border border-slate-200 text-slate-600 hover:bg-slate-100'
                            "
                        >
                            {{ opt.label }}
                        </button>
                    </div>
                    <button
                        type="button"
                        @click="applyQuickFlowRoute"
                        class="px-3 py-1.5 text-xs font-semibold rounded-md bg-emerald-600 text-white hover:bg-emerald-700"
                    >
                        Isi Cepat (Berangkat → Load → Unload → Pulang)
                    </button>
                </div>

                <div class="grid grid-cols-1 lg:grid-cols-12 gap-4">
                    <div class="lg:col-span-5 space-y-2 overflow-visible">
                        <div
                            v-for="(data, index) in formCustomRoute"
                            :key="index"
                            class="p-2.5 bg-white border border-slate-200 rounded-lg space-y-2"
                        >
                            <div class="flex items-center justify-between gap-2">
                                <span class="inline-flex items-center gap-1.5 text-xs font-bold text-[#163D64]">
                                    <span class="w-5 h-5 rounded-full bg-[#E7F2FF] text-[#0876CD] flex items-center justify-center">{{ index + 1 }}</span>
                                    {{ data.name || 'Titik Baru' }}
                                </span>
                                <div class="flex items-center gap-1">
                                    <button type="button" @click="moveRouteRow(index, -1)" :disabled="index === 0" class="px-1.5 py-0.5 text-xs rounded bg-slate-100 disabled:opacity-30">↑</button>
                                    <button type="button" @click="moveRouteRow(index, 1)" :disabled="index === formCustomRoute.length - 1" class="px-1.5 py-0.5 text-xs rounded bg-slate-100 disabled:opacity-30">↓</button>
                                    <button type="button" @click="handleRemoveRow(index)" class="px-1.5 py-0.5 text-xs rounded text-rose-600 hover:bg-rose-50">Hapus</button>
                                </div>
                            </div>
                            <div class="grid grid-cols-1 sm:grid-cols-2 gap-2">
                                <input
                                    v-if="data.latitude && data.longitude && !data.location_pool_id"
                                    type="text"
                                    v-model="formCustomRoute[index].name"
                                    placeholder="Nama titik..."
                                    class="w-full px-2.5 py-1.5 text-xs bg-slate-50 border border-slate-200 rounded-md"
                                />
                                <VSelect
                                    v-else
                                    class="w-full"
                                    placeholder="Pilih Lokasi Pool"
                                    v-model="formCustomRoute[index].location_pool_id"
                                    :options="additional.location_pool_list"
                                    @update:modelValue="(val) => onSelectCustomPool(index, val)"
                                />
                                <VSelect
                                    class="w-full"
                                    placeholder="Tipe Rute"
                                    v-model="formCustomRoute[index].pool_type"
                                    :options="poolType"
                                />
                            </div>
                        </div>
                        <button
                            type="button"
                            @click="handleAddRow"
                            class="w-full py-2 text-xs font-semibold text-[#0876CD] bg-[#E7F2FF] rounded-lg hover:bg-[#d6e8ff]"
                        >
                            + Tambah Titik Pool
                        </button>
                    </div>
                    <div class="lg:col-span-7 h-[500px] rounded-xl overflow-hidden border border-slate-200">
                        <VMapRouteEngine
                            v-if="showMapModal"
                            mode="builder"
                            :stops="formCustomRoute"
                            :defaultPoolType="activeMapPoolType"
                            @update:stops="handleMapStopsUpdate"
                        />
                    </div>
                </div>
            </div>
        </template>
        <template v-slot:footer>
            <div class="flex justify-end gap-2 px-5 py-3 border-t border-slate-200">
                <VButton
                    label="Selesai & Gunakan Rute"
                    type="primary"
                    @click="showMapModal = false"
                />
            </div>
        </template>
    </VDialog>
</template>
