<script>
export default {
    layout: AppLayout,
};
</script>
<script setup>
import axios from "axios";
import { notify } from "notiwind";
import { reactive, ref, onMounted } from "vue";
import { router } from "@inertiajs/vue3";
import { object, string } from "vue-types";
import { Head, Link } from "@inertiajs/vue3";
import AppLayout from "@/layouts/apps.vue";
import VBreadcrumb from "@/components/VBreadcrumb/index.vue";
import VAlert from "@/components/VAlert/index.vue";
import VBack from "@/components/src/icons/VBack.vue";
import VCircleCheck from "@/components/src/icons/VCircleCheck.vue";
import VCircleX from "@/components/src/icons/VCircleX.vue";
const breadcrumb = [
    {
        name: "Dashboard",
        active: false,
        to: route("dashboard.index"),
    },
    {
        name: "Data Pengiriman",
        active: false,
        to: route("deliveries.actived.index"),
    },
    {
        name: "Detail",
        active: false,
    },
    {
        name: "WAC Car Unit Check",
        active: true,
    },
];

const props = defineProps({
    title: string(),
    additional: object(),
});

const alertData = reactive({
    headerLabel: "",
    contentLabel: "",
    closeLabel: "",
    submitLabel: "",
});

const openAlert = ref(false);
const itemSelected = ref({});

const alertDelete = (data) => {
    itemSelected.value = data;
    openAlert.value = true;
    alertData.headerLabel = "Anda yakin ingin menghapus?";
    alertData.contentLabel =
        "Semua data yang berkaitan dengan data ini akan terhapus, dan tidak bisa dikembalikan lagi.";
    alertData.closeLabel = "Cancel";
    alertData.submitLabel = "Delete";
};

const closeAlert = () => {
    itemSelected.value = ref({});
    openAlert.value = false;
};

const formatDatetime = (datetime) => {
    return new Date(datetime).toLocaleString("id-ID", {
        weekday: "long",
        year: "numeric",
        month: "long",
        day: "numeric",
        hour: "2-digit",
        minute: "2-digit",
    });
};

console.log(props.additional.data);
</script>

<template>
    <Head :title="title"></Head>
    <VBreadcrumb :routes="breadcrumb" />
    <div class="flex items-center justify-start mb-3 space-x-2">
        <Link
            :href="
                route('deliveries.detail.wac-monitor.index', {
                    id: props.additional.id,
                })
            "
            class="cursor-pointer"
        >
            <VBack width="33" height="33" @mouseover="true" />
        </Link>
        <h1 class="text-2xl font-bold md:text-3xl text-slate-800">
            Detail Pengecekan Unit
        </h1>
    </div>

    <!-- Content -->
    <div
        class="bg-white border rounded-sm shadow-lg border-slate-200 min-h-[40vh] sm:min-h-[50vh]"
    >
        <div class="px-5 py-4 content">
            <div class="grid grid-cols-1 md:grid-cols-2">
                <div class="mb-5">
                    <h1 class="text-lg font-semibold">Informasi Pool</h1>
                    <table class="mt-3">
                        <tr>
                            <td class="w-1/4">Nama Pool</td>
                            <td class="px-4">
                                :
                                {{
                                    props.additional.delivery_pool.location_pool
                                        .name
                                }}
                            </td>
                        </tr>
                        <tr>
                            <td class="w-1/4">Tipe Area</td>
                            <td class="px-4">
                                :
                                {{
                                    props.additional.delivery_pool.location_pool
                                        .type_area
                                }}
                            </td>
                        </tr>
                        <tr>
                            <td class="w-1/4">Tipe Pool</td>
                            <td class="px-4 capitalize">
                                :
                                {{
                                    props.additional.delivery_pool.location_pool
                                        .pool_type
                                }}
                            </td>
                        </tr>
                    </table>
                </div>
            </div>
            <div class="space-y-5">
                <h1 class="text-lg font-semibold">Informasi Pengecekan</h1>

                <div
                    class="w-full p-5 space-y-5 rounded-lg bg-slate-50"
                    v-for="(item, index) in additional.data"
                    :key="index"
                >
                    <div class="flex flex-col md:flex-row gap-10">
                        <div>
                            <h1 class="font-semibold">
                                {{ index + 1 }}. {{ item.chassis_number }}
                            </h1>
                            <p class="mt-5">
                                Nama Unit : {{ item.car_name }} <br />
                                Tipe Unit : {{ item.car_type }} <br />
                                Warna Unit : {{ item.car_color }} <br />
                                Posisi Unit :
                                {{ item.unit_position ?? "Tidak Diketahui" }}
                                <br />
                            </p>
                        </div>
                        <div
                            v-if="item.carUnitEquipment.length > 0"
                            class="space-y-4"
                        >
                            <h1 class="font-semibold">
                                Kelengkapan Unit (Loading)
                            </h1>
                            <div class="space-y-1">
                                <div
                                    v-for="(
                                        equipment, indexQ
                                    ) in item.carUnitEquipment"
                                    :key="indexQ"
                                    class="flex items-center gap-2"
                                >
                                    <VCircleCheck
                                        v-if="equipment.answer"
                                        class="size-5 text-white bg-green-500 rounded-full"
                                    />
                                    <VCircleX
                                        v-else
                                        class="size-5 text-white bg-red-500 rounded-full"
                                    />
                                    <span>
                                        {{ equipment.car_unit_equipment.name }}
                                    </span>
                                </div>
                            </div>
                        </div>
                        <div
                            v-if="item.carUnitEquipmentUnloading.length > 0"
                            class="space-y-4"
                        >
                            <h1 class="font-semibold">
                                Kelengkapan Unit (Unloading)
                            </h1>
                            <div class="space-y-1">
                                <div
                                    v-for="(
                                        equipment, indexQu
                                    ) in item.carUnitEquipmentUnloading"
                                    :key="indexQu"
                                    class="flex items-center gap-2"
                                >
                                    <VCircleCheck
                                        v-if="equipment.answer"
                                        class="size-5 text-white bg-green-500 rounded-full"
                                    />
                                    <VCircleX
                                        v-else
                                        class="size-5 text-white bg-red-500 rounded-full"
                                    />
                                    <span>
                                        {{ equipment.car_unit_equipment.name }}
                                    </span>
                                </div>
                            </div>
                        </div>
                        <div>
                            <h1 class="mb-5 font-semibold">
                                Kondisi Unit
                                <span class="text-xs text-yellow-600"
                                    >(Hanya menampilkan kondisi yang di
                                    pilih)</span
                                >
                            </h1>
                            <div
                                v-if="item.deliveryCheckSide"
                                class="space-y-1"
                            >
                                <div
                                    v-for="(
                                        checkParam, indexParams
                                    ) in additional.check_side_param"
                                    :key="indexParams"
                                >
                                    <span class="font-medium">{{
                                        checkParam.name
                                    }}</span>
                                    :
                                    <template
                                        v-for="(answer, indexW) in item
                                            .deliveryCheckSide.answers"
                                    >
                                        <span
                                            v-if="
                                                answer.answer &&
                                                answer.check_side_car_units
                                                    .id == checkParam.id
                                            "
                                            class="inline-flex items-center px-2 py-[0.15px] text-xs font-medium rounded-full border"
                                            :class="
                                                answer
                                                    .check_side_car_unit_indicators
                                                    .name === 'Tidak Ada'
                                                    ? 'bg-green-100 text-green-700 border-green-500'
                                                    : 'bg-red-100 text-red-700 border-red-500'
                                            "
                                        >
                                            {{
                                                answer
                                                    .check_side_car_unit_indicators
                                                    .name
                                            }}
                                        </span>
                                    </template>
                                </div>
                            </div>
                            <p v-else>Belum Cek Kondisi</p>
                        </div>
                    </div>
                    <div
                        v-if="!item.loading_detail_id"
                        class="p-2 mt-5 text-center rounded-lg bg-rose-100"
                    >
                        <p class="text-sm text-danger">
                            Unit belum terdaftar dalam surat SJKB atau
                            pengiriman
                        </p>
                    </div>

                    <div class="flex gap-10" v-if="item.deliveryCheckSide">
                        <div class="flex-1">
                            <h1 class="font-semibold">Catatan Cek</h1>
                            <p>
                                {{
                                    item.deliveryCheckSide.note == null
                                        ? "-"
                                        : item.deliveryCheckSide?.note
                                }}
                            </p>
                        </div>
                        <div>
                            <h1 class="font-semibold">Foto Cek</h1>
                            <div
                                v-if="item.deliveryCheckSide"
                                class="flex gap-5"
                            >
                                <a
                                    v-if="item.deliveryCheckSide.image_1_path"
                                    :href="item.deliveryCheckSide.image_1_path"
                                    :data-lightbox="'car-unit-' + index"
                                    :data-title="'Foto Cek 1 - ' + item.chassis_number"
                                >
                                    <img
                                        :src="item.deliveryCheckSide.image_1_path"
                                        alt="Foto Cek 1"
                                        class="object-cover w-20 h-32 border rounded cursor-pointer hover:opacity-80 transition-opacity"
                                    />
                                </a>
                                <a
                                    v-if="item.deliveryCheckSide.image_2_path"
                                    :href="item.deliveryCheckSide.image_2_path"
                                    :data-lightbox="'car-unit-' + index"
                                    :data-title="'Foto Cek 2 - ' + item.chassis_number"
                                >
                                    <img
                                        :src="item.deliveryCheckSide.image_2_path"
                                        alt="Foto Cek 2"
                                        class="object-cover w-20 h-32 border rounded cursor-pointer hover:opacity-80 transition-opacity"
                                    />
                                </a>
                                <div
                                    v-if="
                                        !item.deliveryCheckSide.image_1_path &&
                                        !item.deliveryCheckSide.image_2_path
                                    "
                                >
                                    <p class="text-center italic text-xs">-</p>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</template>
