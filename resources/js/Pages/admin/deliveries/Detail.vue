<script>
export default {
    layout: AppLayout,
};
</script>
<script setup>
import axios from "axios";
import { notify } from "notiwind";
import { object, string } from "vue-types";
import { Head, Link } from "@inertiajs/vue3";
import { onMounted, ref, reactive } from "vue";
import AppLayout from "@/layouts/apps.vue";
import VBreadcrumb from "@/components/VBreadcrumb/index.vue";
import VSidebarDetailDelivery from "@/components/VSidebarDetailDelivery/index.vue";
import ModalMapPoolChecked from "./ModalMapPoolChecked.vue";
import VButton from "@/components/VButton/Index.vue";
import VAlert from "@/components/VAlert/index.vue";
import DetailLayout from "./DetailLayout.vue";
import ModalEditDelivery from "./ModalEditDelivery.vue";
import VMapRouteEngine from "@/components/VMapRouteEngine/index.vue";
import { router } from "@inertiajs/vue3";

const props = defineProps({
    title: string(),
    additional: object(),
});
const breadcrumb = [
    {
        name: "Dashboard",
        active: false,
        to: route("dashboard.index"),
    },
    {
        name: "Data Pengiriman",
        active: false,
    },
    {
        name: "Detail",
        active: true,
    },
];

const openDialog = ref(false);
const openModal = ref(false);
const openAlert = ref(false);

const alertData = reactive({
    headerLabel: "",
    contentLabel: "",
    closeLabel: "",
    submitLabel: "",
});

const successEdit = () => {
    window.location.reload();
};

const alertDelete = () => {
    openAlert.value = true;
    alertData.headerLabel = "Are you sure to delete this?";
    alertData.contentLabel = "You won't be able to revert this!";
    alertData.closeLabel = "Cancel";
    alertData.submitLabel = "Delete";
};

const closeAlert = () => {
    openAlert.value = false;
};

const deleteHandle = async () => {
    axios
        .delete(
            route("deliveries.assigned.delete", { id: props.additional.id })
        )
        .then((res) => {
            notify(
                {
                    type: "success",
                    group: "top",
                    text: res.data.meta.message,
                },
                2500
            );
            openAlert.value = false;

            router.visit(route("deliveries.assigned.index"));
        })
        .catch((res) => {
            notify(
                {
                    type: "error",
                    group: "top",
                    text: res.response.data.message,
                },
                2500
            );
        });
};
</script>

<template>
    <!-- Content -->
    <DetailLayout
        :title="title"
        :additional="props.additional"
        :breadcrumb="breadcrumb"
    >
        <div class="border-b px-6 py-3 flex justify-between items-center">
            <h2 class="text-md md:text-xl font-bold text-slate-800">
                {{
                    additional.delivery.data.status === "assigned"
                        ? "Informasi Penugasan Pengiriman"
                        : "Informasi Pengiriman"
                }}
            </h2>
            <div
                class="flex gap-1"
                v-if="additional.delivery.data.status === 'assigned'"
            >
                <VButton @click="alertDelete" label="Hapus" type="danger" />
                <VButton
                    @click="openModal = true"
                    label="Ubah"
                    type="primary"
                />
            </div>
            <div v-if="additional.delivery.data.status === 'on_the_way'">
                <a
                    :href="
                        route('deliveries.generate-letter-assigment', {
                            id: props.additional.id,
                        })
                    "
                    target="_blank"
                    class="px-2 py-1 md:px-4 md:py-2 text-sm font-medium text-white bg-blue-600 border border-transparent rounded-md shadow-sm hover:bg-blue-700 focus:outline-none focus:ring-2 focus:ring-offset-2 focus:ring-blue-500"
                >
                    Cetak Surat Tugas
                </a>
            </div>
        </div>

        <div class="p-6">
            <div class="md:flex grid grid-cols-2 gap-5 md:gap-10">
                <div>
                    <QRCode
                        :value="
                            `delivery-` +
                            props.additional.delivery.data.delivery_number
                        "
                        :options="{ width: 80 }"
                    />
                </div>
                <div>
                    <label class="text-sm font-semibold">
                        Nomor Pengiriman
                    </label>
                    <p class="text-teal-500 text-sm font-medium">
                        #
                        {{ props.additional.delivery.data.delivery_number }}
                    </p>
                </div>
                <div>
                    <label class="text-sm font-semibold"> Status </label>
                    <p
                        class="text-sm font-medium capitalize"
                        :class="{
                            'text-yellow-600':
                                props.additional.delivery.data.status ===
                                'assigned',
                            'text-yellow-500':
                                props.additional.delivery.data.status ===
                                'on_the_way',
                            'text-teal-500':
                                props.additional.delivery.data.status ===
                                'completed',
                        }"
                    >
                        {{
                            props.additional.delivery.data.status === "assigned"
                                ? "Ditugaskan"
                                : props.additional.delivery.data.status ===
                                  "on_the_way"
                                ? "Sedang Dalam Perjalanan"
                                : "Selesai"
                        }}
                    </p>
                </div>
                <div>
                    <label class="text-sm font-semibold">
                        Tgl Pengiriman
                    </label>
                    <p class="text-slate-600 text-sm font-medium">
                        {{ props.additional.delivery.data.delivery_date }}
                    </p>
                </div>
                <div class="space-y-3">
                    <div>
                        <label class="text-sm font-semibold"> Tujuan </label>
                        <p class="text-slate-600 text-sm font-medium">
                            {{
                                props.additional.delivery.data
                                    .destination_loading
                            }}
                            <br />
                            ->
                            {{
                                props.additional.delivery.data
                                    .destination_unloading
                            }}
                        </p>
                    </div>
                </div>
                <div>
                    <label class="text-sm font-semibold">
                        Est. To Loading
                    </label>
                    <p class="text-slate-600 text-sm font-medium">
                        {{
                            props.additional.delivery.data
                                .estimation_to_loading
                        }}
                    </p>
                </div>
            </div>

            <!-- button open pool check map -->
            <div
                class="mt-4 mb-10"
                v-if="additional.delivery.data.status != 'assigned'"
            >
                <button
                    @click="openDialog = true"
                    class="flex items-center justify-center px-4 py-2 text-sm font-medium text-white bg-blue-600 border border-transparent rounded-md shadow-sm hover:bg-blue-700 focus:outline-none focus:ring-2 focus:ring-offset-2 focus:ring-blue-500"
                >
                    <svg
                        class="w-4 h-4 mr-2 fill-current"
                        xmlns="http://www.w3.org/2000/svg"
                        viewBox="0 0 20 20"
                    >
                        <path
                            fill-rule="evenodd"
                            d="M10 18a8 8 0 100-16 8 8 0 000 16zm0-2a6 6 0 100-12 6 6 0 000 12zm-1-5a1 1 0 112 0v-3h3a1 1 0 110 2h-3v3a1 1 0 01-2 0z"
                            clip-rule="evenodd"
                        />
                    </svg>
                    Pool Check Map
                </button>
            </div>

            <div class="flex flex-col 2xl:flex-row gap-5">
                <section class="w-full md:w-[40%] space-y-5">
                    <div class="space-y-5 md:space-y-0 md:flex gap-10">
                        <div>
                            <label class="font-semibold">
                                Informasi Armada
                            </label>
                            <p class="mt-2 text-slate-600">
                                Nama :
                                {{
                                    props.additional.delivery.data.trailer.name
                                }}
                            </p>
                            <p class="mt-1 text-slate-600">
                                No Polisi :
                                {{
                                    props.additional.delivery.data.trailer
                                        .plate_number
                                }}
                            </p>
                            <p class="mt-1 text-slate-600">
                                Tipe :
                                {{
                                    props.additional.delivery.data.trailer.type
                                }}
                            </p>
                        </div>
                        <div>
                            <label class="font-semibold">
                                Informasi Driver & Asisten
                            </label>
                            <p class="mt-2 text-slate-600">
                                Driver :
                                {{ props.additional.delivery.data.driver_name }}
                            </p>
                            <p class="mt-1 text-slate-600">
                                Asisten :
                                {{
                                    props.additional.delivery.data
                                        .assistant_driver_name
                                }}
                            </p>
                        </div>
                    </div>
                    <div>
                        <label class="font-semibold"> Rute Perjalanan </label>
                        <ul class="ms-6 mt-2 list-decimal">
                            <li
                                class="text-slate-600"
                                v-for="(data, index) in props.additional
                                    .delivery.data.delivery_pools"
                                :key="index"
                            >
                                {{ data.location_pool.name }} -
                                {{ data.location_pool.type_area }}
                            </li>
                        </ul>
                    </div>
                </section>
                <div
                    class="overflow-auto"
                    v-if="
                        props.additional.delivery.data.log_driver_checked &&
                        props.additional.delivery.data
                            .log_assistant_driver_checked
                    "
                >
                    <label class="font-semibold"> Kesehatan & APD </label>
                    <table
                        class="mt-3 w-full border border-black overflow-x-auto"
                    >
                        <thead>
                            <tr class="border-b border-black">
                                <th
                                    class="px-1 border-x border-black uppercase text-xs"
                                >
                                    #
                                </th>
                                <th
                                    class="px-1 border-x border-black uppercase text-xs"
                                >
                                    Tensi
                                </th>
                                <th
                                    class="px-1 border-x border-black uppercase text-xs"
                                >
                                    Suhu Tubuh
                                </th>
                                <th
                                    class="px-1 border-x border-black uppercase text-xs"
                                >
                                    Alkohol
                                </th>
                                <th
                                    class="px-1 border-x border-black uppercase text-xs"
                                >
                                    Ready2Drive
                                </th>
                                <th
                                    class="px-1 border-x border-black uppercase text-xs"
                                >
                                    Seragam
                                </th>
                                <th
                                    class="px-1 border-x border-black uppercase text-xs"
                                >
                                    Sarung Tangan
                                </th>
                                <th
                                    class="px-1 border-x border-black uppercase text-xs"
                                >
                                    Helm
                                </th>
                                <th
                                    class="px-1 border-x border-black uppercase text-xs"
                                >
                                    Sepatu
                                </th>
                            </tr>
                        </thead>
                        <tbody>
                            <tr class="border-b border-black text-center">
                                <td
                                    class="p-1 border-x border-black uppercase text-xs font-semibold"
                                >
                                    {{
                                        props.additional.delivery.data
                                            .driver_name
                                    }}
                                </td>
                                <td
                                    class="p-1 border-x border-black uppercase text-xs"
                                >
                                    {{
                                        props.additional.delivery.data
                                            .log_driver_checked
                                            .blood_pressure_sistolik
                                    }}
                                    /
                                    {{
                                        props.additional.delivery.data
                                            .log_driver_checked
                                            .blood_pressure_diastolik
                                    }}
                                </td>
                                <td
                                    class="p-1 border-x border-black uppercase text-xs"
                                >
                                    {{
                                        props.additional.delivery.data
                                            .log_driver_checked.temperature
                                    }}
                                </td>
                                <td
                                    class="p-1 border-x border-black uppercase text-xs"
                                >
                                    {{
                                        props.additional.delivery.data
                                            .log_driver_checked.alcohol
                                            ? "NG"
                                            : "OK"
                                    }}
                                </td>
                                <td
                                    class="p-1 border-x border-black uppercase text-xs"
                                >
                                    {{
                                        props.additional.delivery.data
                                            .log_driver_checked.responsibility
                                    }}
                                </td>
                                <td
                                    class="p-1 border-x border-black uppercase text-xs"
                                >
                                    {{
                                        props.additional.delivery.data
                                            .log_driver_checked.uniform
                                            ? "OK"
                                            : "NG"
                                    }}
                                </td>
                                <td
                                    class="p-1 border-x border-black uppercase text-xs"
                                >
                                    {{
                                        props.additional.delivery.data
                                            .log_driver_checked.glove
                                            ? "OK"
                                            : "NG"
                                    }}
                                </td>
                                <td
                                    class="p-1 border-x border-black uppercase text-xs"
                                >
                                    {{
                                        props.additional.delivery.data
                                            .log_driver_checked.helm
                                            ? "OK"
                                            : "NG"
                                    }}
                                </td>
                                <td
                                    class="p-1 border-x border-black uppercase text-xs"
                                >
                                    {{
                                        props.additional.delivery.data
                                            .log_driver_checked.shoes
                                            ? "OK"
                                            : "NG"
                                    }}
                                </td>
                            </tr>
                            <tr class="border-b border-black text-center">
                                <td
                                    class="p-1 border-x border-black uppercase text-xs font-semibold"
                                >
                                    {{
                                        props.additional.delivery.data
                                            .assistant_driver_name
                                    }}
                                </td>
                                <td
                                    class="p-1 border-x border-black uppercase text-xs"
                                >
                                    {{
                                        props.additional.delivery.data
                                            .log_assistant_driver_checked
                                            .blood_pressure_sistolik
                                    }}
                                    /
                                    {{
                                        props.additional.delivery.data
                                            .log_assistant_driver_checked
                                            .blood_pressure_diastolik
                                    }}
                                </td>
                                <td
                                    class="p-1 border-x border-black uppercase text-xs"
                                >
                                    {{
                                        props.additional.delivery.data
                                            .log_assistant_driver_checked
                                            .temperature
                                    }}
                                </td>
                                <td
                                    class="p-1 border-x border-black uppercase text-xs"
                                >
                                    {{
                                        props.additional.delivery.data
                                            .log_assistant_driver_checked
                                            .alcohol
                                            ? "NG"
                                            : "OK"
                                    }}
                                </td>
                                <td
                                    class="p-1 border-x border-black uppercase text-xs"
                                >
                                    {{
                                        props.additional.delivery.data
                                            .log_assistant_driver_checked
                                            .responsibility
                                    }}
                                </td>
                                <td
                                    class="p-1 border-x border-black uppercase text-xs"
                                >
                                    {{
                                        props.additional.delivery.data
                                            .log_assistant_driver_checked
                                            .uniform
                                            ? "OK"
                                            : "NG"
                                    }}
                                </td>
                                <td
                                    class="p-1 border-x border-black uppercase text-xs"
                                >
                                    {{
                                        props.additional.delivery.data
                                            .log_assistant_driver_checked.glove
                                            ? "OK"
                                            : "NG"
                                    }}
                                </td>
                                <td
                                    class="p-1 border-x border-black uppercase text-xs"
                                >
                                    {{
                                        props.additional.delivery.data
                                            .log_assistant_driver_checked.helm
                                            ? "OK"
                                            : "NG"
                                    }}
                                </td>
                                <td
                                    class="p-1 border-x border-black uppercase text-xs"
                                >
                                    {{
                                        props.additional.delivery.data
                                            .log_assistant_driver_checked.shoes
                                            ? "OK"
                                            : "NG"
                                    }}
                                </td>
                            </tr>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>

        <div class="px-6 pb-4">
            <div class="grid grid-cols-1 xl:grid-cols-3 gap-6 mt-4">
                <div
                    v-if="additional.delivery.data.delivery_pools && additional.delivery.data.delivery_pools.length"
                    :class="additional.delivery.data.tracking_events?.length ? 'xl:col-span-2' : 'xl:col-span-3'"
                >
                    <div class="mb-2 text-sm font-semibold text-[#163D64]">
                        Peta Rute & Live Transit Control
                    </div>
                    <div class="h-[460px] w-full">
                        <VMapRouteEngine
                            mode="live_tracking"
                            :stops="
                                additional.delivery.data.delivery_pools.map((p) => ({
                                    ...p,
                                    name: p.location_pool?.name || p.pool_type,
                                    latitude: p.checkin_latitude || p.location_pool?.latitude,
                                    longitude: p.checkin_longitude || p.location_pool?.longitude,
                                    geofence_radius_meters: p.location_pool?.geofence_radius_meters || 400,
                                }))
                            "
                        />
                    </div>
                </div>

                <div
                    v-if="additional.delivery.data.tracking_events && additional.delivery.data.tracking_events.length"
                    class="p-4 border rounded-xl border-slate-200 bg-slate-50/70 h-fit max-h-[492px] overflow-y-auto"
                >
                    <div class="mb-3 text-sm font-semibold text-[#163D64]">
                        Unified Tracking Timeline
                    </div>
                    <div class="space-y-3.5">
                        <div
                            v-for="ev in additional.delivery.data.tracking_events"
                            :key="ev.id"
                            class="flex items-start gap-3 text-xs pb-3 border-b border-slate-200/70 last:border-0 last:pb-0"
                        >
                            <span class="w-2.5 h-2.5 mt-1 rounded-full bg-[#0876CD] shrink-0"></span>
                            <div class="flex-1 min-w-0">
                                <div class="font-semibold text-slate-800">
                                    {{ ev.title }}
                                </div>
                                <div class="text-[10px] font-mono text-[#0876CD] mt-0.5">
                                    {{ ev.event_code }}
                                </div>
                                <div v-if="ev.description" class="text-slate-600 mt-1">
                                    {{ ev.description }}
                                </div>
                                <div class="text-slate-400 mt-1">
                                    {{ new Date(ev.occurred_at).toLocaleString('id-ID') }}
                                    <span v-if="ev.actor"> • {{ ev.actor.name }}</span>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <div class="px-6 pb-6 flex justify-end">
            <label class="text-xs italic text-slate-400">
                Dibuat oleh
                {{ additional.delivery.data.created_by.name }}, updated at
                {{ additional.delivery.data.updated_at }}
            </label>
        </div>
    </DetailLayout>
    <VAlert
        :open-dialog="openAlert"
        @closeAlert="closeAlert"
        @submitAlert="deleteHandle"
        type="danger"
        :headerLabel="alertData.headerLabel"
        :content-label="alertData.contentLabel"
        :close-label="alertData.closeLabel"
        :submit-label="alertData.submitLabel"
    />
    <ModalMapPoolChecked
        v-if="openDialog"
        :openDialog="openDialog"
        @close="openDialog = false"
        :additional="props.additional"
    />
    <ModalEditDelivery
        :openDialog="openModal"
        @close="openModal = false"
        :data="props.additional.delivery.data"
        :additional="props.additional"
        @successSubmit="successEdit"
    />
</template>
