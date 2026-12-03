<script>
export default {
    layout: AppLayout,
};
</script>
<script setup>
import dayjs from "dayjs";
import axios from "axios";

import { notify } from "notiwind";
import { object, string } from "vue-types";
import { Head, Link } from "@inertiajs/vue3";
import { ref, onMounted, reactive } from "vue";
import AppLayout from "@/layouts/apps.vue";
import VBack from "@/components/src/icons/VBack.vue";
import VButton from "@/components/VButton/Index.vue";
import VInput from "@/components/VInput/Index.vue";
import VUpload from "@/components/VUpload/index.vue";
import VSelect from "@/components/VSelect/index.vue";
import VBreadcrumb from "@/components/VBreadcrumb/index.vue";
import debounce from "@/composables/debounce";
import { router } from "@inertiajs/vue3";

const props = defineProps({
    title: string(),
    data: object(),
    id: string(),
});

const isLoading = ref(false);
const isUpdateForm = ref(false);
const formError = ref({});
const form = ref({});

const breadcrumb = [
    {
        name: "Dashboard",
        active: false,
        to: route("dashboard.index"),
    },
    {
        name: "Manajemen Pelaporan",
        active: false,
    },
    {
        name: "Data Pelaporan",
        active: false,
        to: route("incidents.index"),
    },
    {
        name: "Detail Pelaporan",
        active: true,
    },
];

const statusType = [
    {
        id: 1,
        label: "Open",
        value: "open",
    },
    {
        id: 2,
        label: "Process",
        value: "process",
    },
    {
        id: 3,
        label: "Review",
        value: "review",
    },
    {
        id: 3,
        label: "Resolved",
        value: "resolved",
    },
    {
        id: 3,
        label: "Close",
        value: "close",
    },
];

const handleCancel = () => {
    router.visit(route("trailers.trailer.index"));
};

const handleDate = (field) => {
    if (form.value[field]) {
        formError.value[field] = "";
        form.value[field] = dayjs(form.value[field]).format("YYYY-MM-DD");
    }
};

const detailData = async () => {
    Object.assign(form.value, {
        resolve_note: props.data.data.resolve_note,
        status: props.data.data.status,
    });
};

const submit = () => {
    isLoading.value = true;
    const fd = new FormData();
    fd.append("resolve_note", form.value.resolve_note);
    fd.append("status", form.value.status);
    axios
        .post(
            route("incidents.resolved", { id: props.data.data.id }),
            form.value
        )
        .then((res) => {
            form.value = ref({});

            router.visit(
                route("incidents.detail", { id: props.data.data.id }),
                {
                    replace: true,
                }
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
            console.log("Error", res);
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
    await detailData();
});
</script>

<template>
    <Head :title="props.title" />
    <VBreadcrumb :routes="breadcrumb" />
    <div class="flex items-center justify-between mb-4 sm:mb-6">
        <div class="flex items-center justify-start space-x-2">
            <Link :href="route('incidents.index')" class="cursor-pointer">
                <VBack width="33" height="33" @mouseover="true" />
            </Link>
            <h1 class="text-2xl font-bold md:text-3xl text-slate-800">
                Detail Pelaporan
            </h1>
        </div>
    </div>
    <div
        class="bg-white border rounded-sm shadow-lg border-slate-200 min-h-[40vh] sm:min-h-[50vh]"
    >
        <div class="px-5 py-4 content">
            <div class="mb-3">
                <h1 class="text-lg font-semibold">Informasi Pelaporan</h1>
            </div>
            <div class="md:w-full lg:w-[100%]">
                <div class="grid grid-cols-1 gap-3">
                    <p class="text-md md:text:lg text-slate-800">
                        Tanggal Pelaporan :
                        {{ props.data.data.created_at }}
                    </p>
                    <p class="text-md md:text:lg text-slate-800">
                        Nama Driver :
                        {{ props.data.data.user.name }}
                    </p>
                    <p class="text-md md:text:lg text-slate-800">
                        Judul Laporan :
                        {{ props.data.data.title }}
                    </p>
                    <p class="text-md md:text:lg text-slate-800">
                        Catatan Laporan :
                        {{ props.data.data.note }}
                    </p>
                    <p class="text-md md:text:lg text-slate-800">
                        Nomor Pengiriman :
                        {{
                            props.data.delivery_id == null
                                ? "Tidak dalam pengiriman"
                                : props.data.delivery.delivery_number
                        }}
                    </p>
                    <p class="text-md md:text:lg text-slate-800">
                        Foto Pelaporan :
                    </p>
                    <div class="flex gap-2">
                        <img
                            v-if="props.data.data.image_1_path"
                            class="mb-1 rounded-sm w-28 h-28"
                            :src="props.data.data.image_1_path"
                        />
                        <img
                            v-if="props.data.data.image_2_path"
                            class="mb-1 rounded-sm w-28 h-28"
                            :src="props.data.data.image_2_path"
                        />
                    </div>
                    <p class="text-md md:text:lg text-slate-800">
                        Status Laporan :
                        <span
                            :class="{
                                'bg-red-500 text-white px-2 py-1 rounded-full':
                                    props.data.data.status === 'open',
                                'bg-yellow-500 text-white px-2 py-1 rounded-full':
                                    props.data.data.status === 'process',
                                'bg-blue-500 text-white px-2 py-1 rounded-full':
                                    props.data.data.status === 'review',
                                'bg-purple-500 text-white px-2 py-1 rounded-full':
                                    props.data.data.status === 'resolved',
                                'bg-green-500 text-white px-2 py-1 rounded-full':
                                    props.data.data.status === 'close',
                            }"
                        >
                            {{ props.data.data.status }}
                        </span>
                    </p>
                    <p class="text-md md:text:lg text-slate-800">
                        Tipe Pelaporan :
                        <span
                            :class="{
                                'bg-gray-300  text-slate-800 px-2 py-1 rounded-full':
                                    props.data.data.type === 'general',
                                'bg-yellow-400 text-white px-2 py-1 rounded-full':
                                    props.data.data.type === 'medium',
                                'bg-red-500 text-white px-2 py-1 rounded-full':
                                    props.data.data.type === 'urgent',
                            }"
                        >
                            {{ props.data.data.type }}
                        </span>
                    </p>
                    <template
                        v-if="
                            props.data.data.resolvedBy &&
                            props.data.data.resolvedBy.id
                        "
                    >
                        <p class="text-md md:text:lg text-slate-800">
                            Resolved By : {{ props.data.data.resolvedBy.name }}
                        </p>
                        <p class="text-md md:text:lg text-slate-800">
                            Resolved At : {{ props.data.data.resolved_at }}
                        </p>
                        <p class="text-md md:text:lg text-slate-800">
                            Catatan Resolved :
                            {{ props.data.data.resolve_note }}
                        </p>
                    </template>
                    <template v-else>
                        <p class="text-md md:text:lg text-slate-800">
                            Pelaporan belum diresolve oleh Admin
                        </p>
                    </template>
                </div>
                <div class="my-3">
                    <h1 class="text-lg font-semibold">Catatan Pelaporan</h1>
                </div>
                <div class="md:w-full lg:w-[100%]">
                    <div>
                        <VInput
                            placeholder="Catatan dari Admin"
                            label="Catatan Admin"
                            :required="true"
                            v-model="form.resolve_note"
                            :errorMessage="formError.resolve_note"
                            @update:modelValue="formError.resolve_note = ''"
                        />
                    </div>
                    <div>
                        <VSelect
                            placeholder="Pilih Status Laporan"
                            :required="true"
                            v-model="form.status"
                            :options="statusType"
                            label="Status Laporan"
                        />
                    </div>
                </div>
            </div>
        </div>

        <div class="p-5 footer">
            <div class="flex flex-wrap justify-end space-x-2">
                <VButton
                    :is-loading="isLoading"
                    label="Update"
                    type="primary"
                    @click="submit"
                />
            </div>
        </div>
    </div>
</template>
