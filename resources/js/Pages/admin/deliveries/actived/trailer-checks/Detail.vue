<script>
export default {
    layout: AppLayout,
};
</script>
<script setup>
import { reactive, ref, onMounted } from "vue";
import { router } from "@inertiajs/vue3";
import { object, string } from "vue-types";
import { Head, Link } from "@inertiajs/vue3";
import AppLayout from "@/layouts/apps.vue";
import VBreadcrumb from "@/components/VBreadcrumb/index.vue";
import VAlert from "@/components/VAlert/index.vue";
import VBack from "@/components/src/icons/VBack.vue";
const breadcrumb = [
    {
        name: "Dashboard",
        active: false,
        to: route("dashboard.index"),
    },
    {
        name: "Pengiriman Aktif",
        active: false,
        to: route("deliveries.actived.index"),
    },
    {
        name: "Data Pengiriman",
        active: false,
        to: route("deliveries.actived.index"),
    },
    {
        name: "Walk Around Check",
        active: true,
    },
];
const alertData = reactive({
    headerLabel: "",
    contentLabel: "",
    closeLabel: "",
    submitLabel: "",
});
const openAlert = ref(false);

const props = defineProps({
    title: string(),
    additional: object(),
});
</script>

<template>
    <Head :title="title"></Head>
    <VBreadcrumb :routes="breadcrumb" />
    <div class="flex items-center justify-start space-x-2 mb-3">
        <Link
            :href="
                route('deliveries.detail.trailer-check.index', {
                    id: props.additional.id,
                })
            "
            class="cursor-pointer"
        >
            <VBack width="33" height="33" @mouseover="true" />
        </Link>
        <h1 class="text-2xl font-bold md:text-3xl text-slate-800">
            Detail Pengecekan Armada
        </h1>
    </div>

    <!-- Content -->
    <div
        class="bg-white border rounded-sm shadow-lg border-slate-200 min-h-[40vh] sm:min-h-[50vh]"
    >
        <div class="px-5 py-4 content">
            <div class="mb-5">
                <h1 class="text-lg font-semibold">Informasi Pool</h1>
                <table class="mt-3">
                    <tr>
                        <td class="w-1/4">Nama Pool</td>
                        <td class="px-4">
                            : {{ props.additional.data.data.pool.name }}
                        </td>
                    </tr>
                    <tr>
                        <td class="w-1/4">Tipe Area</td>
                        <td class="px-4">
                            : {{ props.additional.data.data.pool.type_area }}
                        </td>
                    </tr>
                    <tr>
                        <td class="w-1/4">Tipe Pool</td>
                        <td class="px-4 capitalize">
                            : {{ props.additional.data.data.pool.pool_type }}
                        </td>
                    </tr>
                    <tr v-if="props.additional.data.data.pool.status">
                        <td class="w-1/4">Waktu</td>
                        <td class="w-3/4 px-4">
                            :
                            {{ props.additional.data.data.checked_date ?? "-" }}
                        </td>
                    </tr>
                    <tr
                        v-if="
                            props.additional.data.data.latitude &&
                            props.additional.data.data.longitude
                        "
                    >
                        <td class="w-1/4">Lokasi</td>
                        <td class="w-3/4 px-4">
                            :
                            <a
                                :href="`https://www.google.com/maps/place/${props.additional.data.data.latitude},${props.additional.data.data.longitude}`"
                                target="_blank"
                                class="bg-sky-500 text-white px-2 py-1 rounded-full text-xs"
                            >
                                Lihat Peta
                            </a>
                        </td>
                    </tr>
                    <tr>
                        <td class="w-1/4">Dibuat Oleh</td>
                        <td class="w-3/4 px-4">
                            :
                            {{
                                props.additional.data.data.checked_by.name ??
                                "-"
                            }}
                        </td>
                    </tr>
                    <tr>
                        <td class="w-1/4">Status Pool</td>
                        <td class="w-3/4 px-4">
                            :
                            <label
                                :class="
                                    props.additional.data.data.pool.status
                                        ? 'text-teal-500'
                                        : 'text-rose-500'
                                "
                            >
                                {{
                                    props.additional.data.data.pool.status
                                        ? "Selesai"
                                        : "Belum Selesai"
                                }}
                            </label>
                        </td>
                    </tr>
                    <tr>
                        <td class="w-1/4">Status Pengecekan</td>
                        <td class="w-3/4 px-4">
                            :
                            <label
                                :class="
                                    props.additional.data.data.upload_status
                                        ? 'text-teal-500'
                                        : 'text-rose-500'
                                "
                            >
                                {{
                                    props.additional.data.data.upload_status
                                        ? "Selesai"
                                        : "Dalam Pengecekan"
                                }}
                            </label>
                        </td>
                    </tr>
                </table>
            </div>
            <div class="mb-5">
                <h1 class="text-lg font-semibold">Informasi Armada</h1>
                <table class="mt-3">
                    <tr>
                        <td class="w-1/4">Nama</td>
                        <td class="px-4">
                            : {{ props.additional.data.data.trailer.name }}
                        </td>
                    </tr>
                    <tr>
                        <td class="w-1/4">Nomor Polisi</td>
                        <td class="px-4">
                            :
                            {{
                                props.additional.data.data.trailer.plate_number
                            }}
                        </td>
                    </tr>
                    <tr>
                        <td class="w-1/4">Tipe</td>
                        <td class="px-4 capitalize">
                            :
                            {{
                                props.additional.data.data.trailer.type.replace(
                                    /-/g,
                                    " "
                                )
                            }}
                        </td>
                    </tr>
                </table>
            </div>
            <div class="mb-5">
                <h1 class="text-lg font-semibold">Informasi Pengecekan</h1>
                <table class="mt-3">
                    <tr>
                        <td class="w-1/4">Total Temuan</td>
                        <td class="w-3/4 px-4">
                            :
                            <span
                                :class="
                                    props.additional.data.data.count_trouble > 0
                                        ? 'text-rose-500'
                                        : 'text-teal-500'
                                "
                            >
                                {{ props.additional.data.data.count_trouble }}
                            </span>
                            dari
                            {{ props.additional.data.data.questions }}
                            Pengecekan
                        </td>
                    </tr>
                </table>

                <hr class="my-5" />
                <div class="grid gap-3 md:grid-cols-1 lg:grid-cols-2">
                    <div
                        v-for="(data, index) in props.additional.data.data
                            .delivery_trailer_check_title"
                        :key="index"
                    >
                        <h1 class="text-lg font-semibold">
                            {{ data.name }}

                            <!-- buttonn delete -->
                            <button
                                @click="openAlert = true"
                                class="text-xs text-white bg-rose-500 px-2 py-1 rounded-full"
                            >
                                Hapus
                            </button>
                        </h1>
                        <div class="mt-2">
                            <label class="font-semibold">
                                Catatan Temuan:
                            </label>
                            <p class="my-1">
                                {{ data.note ?? "-" }}
                            </p>
                            <div
                                class="mt-2 flex gap-3"
                                v-if="data.image_1_url || data.image_2_url"
                            >
                                <a
                                    v-if="data.image_1_url"
                                    :href="data.image_1_url"
                                    :data-lightbox="'finding-' + index"
                                    :data-title="'Foto Temuan 1 - ' + data.name"
                                >
                                    <img
                                        :src="data.image_1_url"
                                        alt="Foto Temuan 1"
                                        class="size-28 object-cover cursor-pointer hover:opacity-80 transition-opacity border rounded"
                                    />
                                </a>
                                <a
                                    v-if="data.image_2_url"
                                    :href="data.image_2_url"
                                    :data-lightbox="'finding-' + index"
                                    :data-title="'Foto Temuan 2 - ' + data.name"
                                >
                                    <img
                                        :src="data.image_2_url"
                                        alt="Foto Temuan 2"
                                        class="size-28 object-cover cursor-pointer hover:opacity-80 transition-opacity border rounded"
                                    />
                                </a>
                            </div>
                        </div>
                        <div
                            class="my-5"
                            v-for="(question, indexQuestion) in data.questions"
                            :key="indexQuestion"
                        >
                            <div class="mt-2">
                                <label class="text-slate-500 font-semibold">
                                    {{ question.name }} :
                                </label>
                                <ul class="ms-5">
                                    <li
                                        class="list-disc"
                                        :class="
                                            question.selected_answer.value
                                                ? 'text-teal-500'
                                                : 'text-rose-500'
                                        "
                                    >
                                        {{ question.selected_answer.name }}
                                    </li>
                                </ul>
                            </div>
                            <div
                                class="mt-2 ms-5 flex gap-3"
                                v-if="
                                    question.image_1_url || question.image_2_url
                                "
                            >
                                <a
                                    v-if="question.image_1_url"
                                    :href="question.image_1_url"
                                    :data-lightbox="'question-' + index + '-' + indexQuestion"
                                    :data-title="'Foto Pengecekan 1 - ' + question.name"
                                >
                                    <img
                                        :src="question.image_1_url"
                                        alt="Foto Pengecekan 1"
                                        class="size-28 object-cover cursor-pointer hover:opacity-80 transition-opacity border rounded"
                                    />
                                </a>
                                <a
                                    v-if="question.image_2_url"
                                    :href="question.image_2_url"
                                    :data-lightbox="'question-' + index + '-' + indexQuestion"
                                    :data-title="'Foto Pengecekan 2 - ' + question.name"
                                >
                                    <img
                                        :src="question.image_2_url"
                                        alt="Foto Pengecekan 2"
                                        class="size-28 object-cover cursor-pointer hover:opacity-80 transition-opacity border rounded"
                                    />
                                </a>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
    <VAlert
        :open-dialog="openAlert"
        @closeAlert="closeAlert"
        @submitAlert="deletePool"
        type="danger"
        :headerLabel="alertData.headerLabel"
        :content-label="alertData.contentLabel"
        :close-label="alertData.closeLabel"
        :submit-label="alertData.submitLabel"
    />
</template>
