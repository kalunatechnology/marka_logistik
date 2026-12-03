<script>
export default {
    layout: AppLayout,
};
</script>
<script setup>
import axios from "axios";
import dayjs from "dayjs";

import VBack from "@/components/src/icons/VBack.vue";
import VBreadcrumb from "@/components/VBreadcrumb/index.vue";
import VButton from "@/components/VButton/index.vue";
import VInput from "@/components/VInput/index.vue";
import VSelect from "@/components/VSelect/index.vue";
import VUpload from "@/components/VUpload/index.vue";
import VSwitch from "@/components/VSwitch/index.vue";
import VTooltip from "@/components/VTooltip/index.vue";
import AppLayout from "@/layouts/apps.vue";
import { router } from "@inertiajs/vue3";
import { Head, Link } from "@inertiajs/vue3";
import { notify } from "notiwind";
import { onMounted, ref } from "vue";
import { bool, object, string } from "vue-types";

const props = defineProps({
    title: string(),
    data: object(),
    is_working_on_delivery: bool(),
});

const isLoading = ref(false);
const isUpdateForm = ref(false);
const formError = ref({});
const form = ref({
    is_active: true, // default for create
});

const breadcrumb = [
    {
        name: "Dashboard",
        active: false,
        to: route("dashboard.index"),
    },
    {
        name: "Manajemen Armada",
        active: false,
    },
    {
        name: "Data Armada",
        active: false,
        to: route("trailers.trailer.index"),
    },
    {
        name: props.data ? "Ubah Armada" : "Tambah Armada",
        active: true,
    },
];

const trailerType = [
    {
        id: 1,
        label: "Semi Trailer",
        value: "semi-trailer",
    },
    {
        id: 2,
        label: "Tansya",
        value: "tansya",
    },
    {
        id: 3,
        label: "Triple Carrier",
        value: "triple-carrier",
    },
    {
        id: 4,
        label: "Single Carrier",
        value: "single-carrier",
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

const isUpdated = async () => {
    if (props.data) {
        form.value = Object.assign(form.value, props.data.data);
        isUpdateForm.value = true;

        const attachments = [
            ["stnk_file_url", props?.data?.data?.stnk_file_path],
            ["kir_file_url", props?.data?.data?.kir_file_path],
            ["bpkb_file_url", props?.data?.data?.bpkb_file_path],
            ["cc_assurance_file_url", props?.data?.data?.cc_assurance_file_path],
        ];

        attachments.forEach(([key, path]) => {
            if (typeof path === "string" && path.startsWith("/storage/")) {
                getPrivateAttachment(key, path);
            }
        });
    }
};

function getPrivateAttachment(key, file) {
    axios
        .get(route("api.get.attachment", { p: file }), { responseType: "blob" })
        .then((res) => {
            const data = URL.createObjectURL(res.data);

            form.value[key] = data;

            return true;
        })
        .catch((err) => {
            notify(
                {
                    type: "error",
                    group: "top",
                    text: "Something went wrong in get private attachment",
                },
                2500
            );

            return false;
        });
}

const submit = () => {
    const url = props.data
        ? route("trailers.trailer.update", { id: props.data.data.id })
        : route("trailers.trailer.create.data");

    isLoading.value = true;

    const fd = new FormData();
    if (form.value.image != null) {
        fd.append("image", form.value.image, form.value.image.name);
    }

    if (form.value.stnk_file != null) {
        fd.append("stnk_file", form.value.stnk_file, form.value.stnk_file.name);
    }
    if (form.value.kir_file != null) {
        fd.append("kir_file", form.value.kir_file, form.value.kir_file.name);
    }
    if (form.value.bpkb_file != null) {
        fd.append("bpkb_file", form.value.bpkb_file, form.value.bpkb_file.name);
    }
    if (form.value.cc_assurance_file != null) {
            fd.append(
                "cc_assurance_file",
                form.value.cc_assurance_file,
                form.value.cc_assurance_file.name
            );
        }

    // convert is_active to integer
    form.value.is_active = form.value.is_active ? 1 : 0;
    form.value.is_working = form.value.is_working ? 1 : 0;

    Object.keys(form.value).forEach((key) => {
        fd.append(key, form.value[key]);
    });

    axios
        .post(url, fd)
        .then((res) => {
            form.value = ref({});

            router.visit(route("trailers.trailer.index"));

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
    await isUpdated();
});
</script>

<template>
    <Head :title="props.title" />
    <VBreadcrumb :routes="breadcrumb" />
    <div class="flex items-center justify-between mb-4 sm:mb-6">
        <div class="flex items-center justify-start space-x-2">
            <Link
                :href="route('trailers.trailer.index')"
                class="cursor-pointer"
            >
                <VBack width="33" height="33" @mouseover="true" />
            </Link>
            <h1 class="text-2xl font-bold md:text-3xl text-slate-800">
                {{ props.data ? "Ubah Armada" : "Tambah Armada" }}
            </h1>
        </div>
    </div>
    <div
        class="bg-white border rounded-sm shadow-lg border-slate-200 min-h-[40vh] sm:min-h-[50vh]"
    >
        <div class="px-5 py-4 content">
            <div class="mb-3">
                <h1 class="text-lg font-semibold">Informasi Armada</h1>
            </div>
            <div class="md:w-full lg:w-[100%]">
                <div class="grid gap-3 md:grid-cols-1 lg:grid-cols-2">
                    <VInput
                        placeholder="Nama Armada"
                        label="Nama"
                        :required="true"
                        v-model="form.name"
                        :errorMessage="formError.name"
                        @update:modelValue="formError.name = ''"
                    />
                    <VInput
                        placeholder="Nomor Polisi Armada"
                        label="Nomor Polisi"
                        :required="true"
                        v-model="form.plate_number"
                        :errorMessage="formError.plate_number"
                        @update:modelValue="formError.plate_number = ''"
                    />
                    <VSelect
                        placeholder="Pilih Tipe"
                        :required="true"
                        v-model="form.type"
                        :options="trailerType"
                        label="Tipe Armada"
                        :errorMessage="formError.type"
                        @update:modelValue="formError.type = ''"
                    />
                    <VInput
                        placeholder="Merek Armada"
                        label="Merek"
                        :required="false"
                        v-model="form.brand"
                        :errorMessage="formError.brand"
                        @update:modelValue="formError.brand = ''"
                    />
                    <VInput
                        placeholder="Tahun Armada"
                        label="Tahun"
                        :required="false"
                        v-model="form.year"
                        :errorMessage="formError.year"
                        @update:modelValue="formError.year = ''"
                    />
                    <VInput
                        placeholder="Nomor Rangka Armada"
                        label="No. Rangka"
                        :required="false"
                        v-model="form.chassis_number"
                        :errorMessage="formError.chassis_number"
                        @update:modelValue="formError.chassis_number = ''"
                    />
                    <VInput
                        placeholder="Nomor Mesin Armada"
                        label="No. Mesin"
                        :required="false"
                        v-model="form.engine_number"
                        :errorMessage="formError.engine_number"
                        @update:modelValue="formError.engine_number = ''"
                    />
                    <VInput
                        placeholder="Warna Armada"
                        label="Warna"
                        :required="false"
                        v-model="form.color"
                        :errorMessage="formError.color"
                        @update:modelValue="formError.color = ''"
                    />
                    <VUpload
                        label="Foto Armada"
                        :previewImage="props?.data?.data?.image_url"
                        v-model="form.image"
                        :modelValue="form.image"
                        @update:modelValue="formError.image = ''"
                    />
                    <VInput
                        placeholder="Jenis Asuransi"
                        label="Asuransi"
                        :required="false"
                        v-model="form.insurance_type"
                        :errorMessage="formError.insurance_type"
                        @update:modelValue="formError.insurance_type = ''"
                        :tooltip="true"
                        tooltipBg="white"
                    >
                        <template #tooltip>
                            <h2 class="text-xs font-semibold">Asuransi.</h2>
                            <p class="text-xs text-slate-800">
                                Asuransi yang digunakan ACA, Interasia, Staco
                                dll.
                            </p>
                        </template>
                    </VInput>
                    <div>
                        <label
                            class="block mb-1 text-sm font-medium text-slate-600"
                        >
                            General Checkup
                        </label>
                        <Datepicker
                            v-model="form.general_checkup"
                            @update:modelValue="handleDate('general_checkup')"
                            :enableTimePicker="false"
                            position="left"
                            :clearable="false"
                            format="dd MMMM yyyy"
                            previewFormat="dd MMMM yyyy"
                            placeholder="Masa Berlaku STNK"
                            :class="{ date_error: formError.general_checkup }"
                        />
                        <div
                            class="text-xs"
                            :class="[
                                { 'text-rose-500': formError.general_checkup },
                            ]"
                            v-if="formError.general_checkup"
                        >
                            {{ formError.general_checkup }}
                        </div>
                    </div>
                    <div class="flex gap-10">
                        <div class="">
                            <div class="flex items-center my-auto">
                                <label
                                    class="block text-sm font-medium text-slate-600"
                                >
                                    Status
                                </label>
                                <VTooltip
                                    size="md"
                                    bg="white"
                                    class="-mt-2 ml-1"
                                    position="top"
                                >
                                    <h2 class="text-xs font-semibold">
                                        Status.
                                    </h2>
                                    <p class="text-xs text-slate-800">
                                        Status Armada Aktif atau Tidak Aktif.
                                        <br /><br />
                                        Tidak dapat diubah ketika armada sedang
                                        digunakan.
                                    </p>
                                </VTooltip>
                            </div>
                            <VSwitch
                                label="Active"
                                v-model="form.is_active"
                                type="inline"
                                :disabled="props.is_working_on_delivery"
                            />
                        </div>
                        <div v-show="props.data">
                            <div class="flex items-center my-auto">
                                <label
                                    class="block text-sm font-medium text-slate-600"
                                >
                                    Is Working
                                </label>
                                <VTooltip
                                    size="md"
                                    bg="white"
                                    class="-mt-2 ml-1"
                                    position="top"
                                >
                                    <h2 class="text-xs font-semibold">
                                        Working Status.
                                    </h2>
                                    <p class="text-xs text-slate-800">
                                        Status Armada dalam delivery (working)
                                        atau tidak (parking).

                                        <br /><br />
                                        Hanya dapat diubah ketika armada tidak
                                        pada delivery status assigned & on the
                                        way
                                    </p>
                                </VTooltip>
                            </div>
                            <VSwitch
                                label="True"
                                v-model="form.is_working"
                                type="inline"
                                :disabled="props.is_working_on_delivery"
                                v-on:update:model-value="
                                    form.is_working
                                        ? (form.is_active = true)
                                        : null
                                "
                            />
                        </div>
                    </div>
                </div>
            </div>
        </div>
        <div class="px-5 py-4 content">
            <div class="mb-3">
                <h1 class="text-lg font-semibold">
                    Informasi Surat Tanda Nomor Kendaraan (STNK)
                </h1>
            </div>
            <div class="md:w-full lg:w-[100%]">
                <div class="grid gap-3 md:grid-cols-1 lg:grid-cols-2">
                    <VInput
                        placeholder="Nomor STNK"
                        label="Nomor STNK"
                        :required="true"
                        v-model="form.stnk_number"
                        :errorMessage="formError.stnk_number"
                        @update:modelValue="formError.stnk_number = ''"
                    />
                    <div>
                        <label
                            class="block mb-1 text-sm font-medium text-slate-600"
                        >
                            Masa Berlaku STNK
                            <span class="text-rose-500">*</span>
                        </label>
                        <Datepicker
                            v-model="form.stnk_expired"
                            @update:modelValue="handleDate('stnk_expired')"
                            :enableTimePicker="false"
                            position="left"
                            :clearable="false"
                            format="dd MMMM yyyy"
                            previewFormat="dd MMMM yyyy"
                            placeholder="Masa Berlaku STNK"
                            :class="{ date_error: formError.stnk_expired }"
                        />
                        <div
                            class="text-xs"
                            :class="[
                                { 'text-rose-500': formError.stnk_expired },
                            ]"
                            v-if="formError.stnk_expired"
                        >
                            {{ formError.stnk_expired }}
                        </div>
                    </div>
                    <VUpload
                        label="File STNK"
                        :previewImage="form?.stnk_file_url"
                        v-model="form.stnk_file"
                        :modelValue="form.stnk_file"
                        @update:modelValue="formError.stnk_file = ''"
                    />
                </div>
            </div>
        </div>
        <div class="px-5 py-4 content">
            <div class="mb-3">
                <h1 class="text-lg font-semibold">Informasi Surat KIR</h1>
            </div>
            <div class="md:w-full lg:w-[100%]">
                <div class="grid gap-3 md:grid-cols-1 lg:grid-cols-2">
                    <VInput
                        placeholder="Nomor KIR"
                        label="Nomor KIR"
                        :required="true"
                        v-model="form.kir_number"
                        :errorMessage="formError.kir_number"
                        @update:modelValue="formError.kir_number = ''"
                    />
                    <div>
                        <label
                            class="block mb-1 text-sm font-medium text-slate-600"
                        >
                            Masa Berlaku KIR
                            <span class="text-rose-500">*</span>
                        </label>
                        <Datepicker
                            v-model="form.kir_expired"
                            @update:modelValue="handleDate('kir_expired')"
                            :enableTimePicker="false"
                            position="left"
                            :clearable="false"
                            format="dd MMMM yyyy"
                            previewFormat="dd MMMM yyyy"
                            placeholder="Masa Berlaku KIR"
                            :class="{ date_error: formError.kir_expired }"
                        />
                        <div
                            class="text-xs"
                            :class="[
                                { 'text-rose-500': formError.kir_expired },
                            ]"
                            v-if="formError.kir_expired"
                        >
                            {{ formError.kir_expired }}
                        </div>
                    </div>
                    <VUpload
                        label="File KIR"
                        :previewImage="form?.kir_file_url"
                        v-model="form.kir_file"
                        :modelValue="form.kir_file"
                        @update:modelValue="formError.kir_file = ''"
                    />
                </div>
            </div>
        </div>
        <div class="px-5 py-4 content">
            <div class="mb-3">
                <h1 class="text-lg font-semibold">
                    Informasi Surat Buku Pemilik Kendaraan Bermotor (BPKB)
                </h1>
            </div>
            <div class="md:w-full lg:w-[100%]">
                <div class="grid gap-3 md:grid-cols-1 lg:grid-cols-2">
                    <VInput
                        placeholder="Nomor BPKB"
                        label="Nomor BPKB"
                        :required="true"
                        v-model="form.bpkb_number"
                        :errorMessage="formError.bpkb_number"
                        @update:modelValue="formError.bpkb_number = ''"
                    />
                    <div>
                        <label
                            class="block mb-1 text-sm font-medium text-slate-600"
                        >
                            Masa Berlaku BPKB
                            <span class="text-rose-500">*</span>
                        </label>
                        <Datepicker
                            v-model="form.bpkb_expired"
                            @update:modelValue="handleDate('bpkb_expired')"
                            :enableTimePicker="false"
                            position="left"
                            :clearable="false"
                            format="dd MMMM yyyy"
                            previewFormat="dd MMMM yyyy"
                            placeholder="Masa Berlaku BPKB"
                            :class="{ date_error: formError.bpkb_expired }"
                        />
                        <div
                            class="text-xs"
                            :class="[
                                { 'text-rose-500': formError.bpkb_expired },
                            ]"
                            v-if="formError.bpkb_expired"
                        >
                            {{ formError.bpkb_expired }}
                        </div>
                    </div>
                    <VUpload
                        label="File BPKB"
                        :previewImage="form?.bpkb_file_url"
                        v-model="form.bpkb_file"
                        :modelValue="form.bpkb_file"
                        @update:modelValue="formError.bpkb_file = ''"
                    />
                </div>
            </div>
        </div>
        <div class="px-5 py-4 content">
            <div class="mb-3">
                <h1 class="text-lg font-semibold">
                    Informasi CC Asuransi Kendaraan
                </h1>
            </div>
            <div class="md:w-full lg:w-[100%]">
                <div class="grid gap-3 md:grid-cols-1 lg:grid-cols-2">
                    <VInput
                        placeholder="Nomor CC Asuransi"
                        label="Nomor CC Asuransi"
                        :required="true"
                        v-model="form.cc_assurance_number"
                        :errorMessage="formError.cc_assurance_number"
                        @update:modelValue="formError.cc_assurance_number = ''"
                    />
                    <div>
                        <label
                            class="block mb-1 text-sm font-medium text-slate-600"
                        >
                            Masa Berlaku CC Asuransi
                            <span class="text-rose-500">*</span>
                        </label>
                        <Datepicker
                            v-model="form.cc_assurance_expired"
                            @update:modelValue="
                                handleDate('cc_assurance_expired')
                            "
                            :enableTimePicker="false"
                            position="left"
                            :clearable="false"
                            format="dd MMMM yyyy"
                            previewFormat="dd MMMM yyyy"
                            placeholder="Masa Berlaku CC Asuransi"
                            :class="{
                                date_error: formError.cc_assurance_expired,
                            }"
                        />
                        <div
                            class="text-xs"
                            :class="[
                                {
                                    'text-rose-500':
                                        formError.cc_assurance_expired,
                                },
                            ]"
                            v-if="formError.cc_assurance_expired"
                        >
                            {{ formError.cc_assurance_expired }}
                        </div>
                    </div>
                    <VUpload
                        label="File CC Asuransi"
                        :previewImage="form?.cc_assurance_file_url"
                        v-model="form.cc_assurance_file"
                        @update:modelValue="formError.cc_assurance_file = ''"
                    />
                </div>
            </div>
        </div>

        <div class="p-5 footer">
            <div class="flex flex-wrap justify-end space-x-2">
                <VButton label="Batal" type="default" @click="handleCancel" />
                <VButton
                    :is-loading="isLoading"
                    :label="props.data ? 'Ubah' : 'Tambah'"
                    type="primary"
                    @click="submit"
                />
            </div>
        </div>
    </div>
</template>
