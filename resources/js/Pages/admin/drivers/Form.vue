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
import VTextarea from "@/components/VTextarea/index.vue";
import VUpload from "@/components/VUpload/index.vue";
import VBreadcrumb from "@/components/VBreadcrumb/index.vue";
import VSelect from "@/components/VSelect/index.vue";
import debounce from "@/composables/debounce";
import { router } from "@inertiajs/vue3";

const props = defineProps({
    title: string(),
    data: object(),
});

const isLoading = ref(false);
const isUpdateForm = ref(false);
const formError = ref({});
const form = ref({});
const coba = ref(null);

const breadcrumb = [
    {
        name: "Dashboard",
        active: false,
        to: route("dashboard.index"),
    },
    {
        name: "Manajemen Driver",
        active: false,
    },
    {
        name: "Data Driver",
        active: false,
        to: route("drivers.index"),
    },
    {
        name: props.data ? "Ubah Driver" : "Tambah Driver",
        active: true,
    },
];

const handleCancel = () => {
    router.visit(route("drivers.index"));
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

        if (
            typeof props?.data?.data?.photo_ktp_file_path === "string" &&
            props.data.data.photo_ktp_file_path.startsWith("/storage/")
        ) {
            getPrivateAttachment(
                "photo_ktp_url",
                props.data.data.photo_ktp_file_path
            );
        }

        if (
            typeof props?.data?.data?.license_file_path === "string" &&
            props.data.data.license_file_path.startsWith("/storage/")
        ) {
            getPrivateAttachment(
                "license_file_url",
                props.data.data.license_file_path
            );
        }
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
        ? route("drivers.update", { id: props.data.data.id })
        : route("drivers.create.data");

    isLoading.value = true;

    form.value.password_confirmation = form.value.password;

    const fd = new FormData();
    if (form.value.profile_path != null) {
        fd.append(
            "profile_path",
            form.value.profile_path,
            form.value.profile_path.name
        );
    }

    if (form.value.photo_ktp_path != null) {
        fd.append(
            "photo_ktp_path",
            form.value.photo_ktp_path,
            form.value.photo_ktp_path.name
        );
    }
    if (form.value.license_file != null) {
        fd.append(
            "license_file",
            form.value.license_file,
            form.value.license_file.name
        );
    }

    Object.keys(form.value).forEach((key) => {
        fd.append(key, form.value[key]);
    });

    axios
        .post(url, fd)
        .then((res) => {
            form.value = ref({});

            router.visit(route("drivers.index"));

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
            <Link :href="route('drivers.index')" class="cursor-pointer">
                <VBack width="33" height="33" @mouseover="true" />
            </Link>
            <h1 class="text-2xl font-bold md:text-3xl text-slate-800">
                {{ props.data ? "Ubah" : "Tambah" }} Driver
            </h1>
        </div>
    </div>
    <div
        class="bg-white border rounded-sm shadow-lg border-slate-200 min-h-[40vh] sm:min-h-[50vh]"
    >
        <div class="px-5 py-4 content">
            <div class="mb-3">
                <h1 class="text-lg font-semibold">Informasi Driver</h1>
            </div>
            <div class="md:w-full lg:w-[100%]">
                <div class="grid gap-3 md:grid-cols-1 lg:grid-cols-2">
                    <VInput
                        placeholder="Masukan Nama"
                        label="Nama"
                        :required="true"
                        v-model="form.name"
                        :errorMessage="formError.name"
                        @update:modelValue="formError.name = ''"
                    />
                    <VInput
                        placeholder="Masukan Email"
                        label="Email"
                        :required="true"
                        v-model="form.email"
                        :errorMessage="formError.email"
                        @update:modelValue="formError.email = ''"
                        type="email"
                    />
                    <VInput
                        placeholder="Masukan Password"
                        label="Password"
                        :required="!updateAction"
                        v-model="form.password"
                        :errorMessage="formError.password"
                        @update:modelValue="formError.password = ''"
                    />
                    <!-- <VInput placeholder="Konfirmasi Password" label="Password Konfirmasi" :required="!updateAction"
                        v-model="form.password_confirmation" :errorMessage="formError.password_confirmation"
                        @update:modelValue="formError.password_confirmation = '', formError.password = ''"
                        type="password" /> -->
                    <VInput
                        placeholder="Masukan Nomor Telepon"
                        label="Nomor Telepon"
                        :required="true"
                        v-model="form.phone_number"
                        :errorMessage="formError.phone_number"
                        @update:modelValue="formError.phone_number = ''"
                    />
                    <VInput
                        placeholder="Masukan Kota Kelahiran"
                        label="Kota Kelahiran"
                        :required="true"
                        v-model="form.born_city"
                        :errorMessage="formError.born_city"
                        @update:modelValue="formError.born_city = ''"
                    />
                    <VInput
                        placeholder="Masukan Nomor KTP"
                        label="Nomor KTP"
                        :required="true"
                        v-model="form.ktp_number"
                        :errorMessage="formError.ktp_number"
                        @update:modelValue="formError.ktp_number = ''"
                    />
                    <div>
                        <label
                            class="block mb-1 text-sm font-medium text-slate-600"
                        >
                            Tanggal Lahir <span class="text-rose-500">*</span>
                        </label>
                        <Datepicker
                            v-model="form.born_date"
                            @update:modelValue="handleDate('born_date')"
                            :enableTimePicker="false"
                            position="left"
                            :clearable="false"
                            format="dd MMMM yyyy"
                            previewFormat="dd MMMM yyyy"
                            placeholder="Tanggal Lahir"
                            :class="{ date_error: formError.born_date }"
                        />
                        <div
                            class="text-xs"
                            :class="[{ 'text-rose-500': formError.born_date }]"
                            v-if="formError.born_date"
                        >
                            {{ formError.born_date }}
                        </div>
                    </div>
                    <VTextarea
                        placeholder="Masukkan Alamat"
                        label="Alamat"
                        v-model="form.address"
                        rows="1"
                        :errorMessage="formError.address"
                        @update:modelValue="formError.address = ''"
                    />
                    <VUpload
                        label="Foto Profil"
                        :previewImage="props?.data?.data?.profile_url"
                        v-model="form.profile_path"
                        roundedPreview="full"
                        :modelValue="form.profile_path"
                        @update:modelValue="formError.profile_path = ''"
                    />
                    <VUpload
                        label="Foto KTP"
                        :previewImage="form?.photo_ktp_url"
                        v-model="form.photo_ktp_path"
                        :modelValue="form.photo_ktp_path"
                        @update:modelValue="formError.photo_ktp_path = ''"
                    />
                </div>
            </div>
        </div>
        <div class="px-5 py-4 content">
            <div class="mb-3">
                <h1 class="text-lg font-semibold">
                    Informasi Surat Izin Mengemudi (SIM)
                </h1>
            </div>
            <div class="md:w-full lg:w-[100%]">
                <div class="grid gap-3 md:grid-cols-1 lg:grid-cols-2">
                    <VInput
                        placeholder="Nomor SIM"
                        label="Nomor SIM"
                        :required="true"
                        v-model="form.license_number"
                        :errorMessage="formError.license_number"
                        @update:modelValue="formError.license_number = ''"
                    />
                    <VSelect
                        placeholder="Pilih Tipe SIM"
                        :required="true"
                        v-model="form.license_category"
                        :options="[
                            'A',
                            'B1',
                            'B2',
                            'C',
                            'D',
                            'A Umum',
                            'B1 Umum',
                            'B2 Umum',
                        ]"
                        label="Tipe SIM"
                        :errorMessage="formError.license_category"
                        @update:modelValue="formError.license_category = ''"
                    />
                    <div>
                        <label
                            class="block mb-1 text-sm font-medium text-slate-600"
                        >
                            Masa Berlaku SIM
                            <span class="text-rose-500">*</span>
                        </label>
                        <Datepicker
                            v-model="form.license_expires"
                            @update:modelValue="handleDate('license_expires')"
                            :enableTimePicker="false"
                            position="left"
                            :clearable="false"
                            format="dd MMMM yyyy"
                            previewFormat="dd MMMM yyyy"
                            placeholder="Masa Berlaku SIM"
                            :class="{ date_error: formError.license_expires }"
                        />
                        <div
                            class="text-xs"
                            :class="[
                                { 'text-rose-500': formError.license_expires },
                            ]"
                            v-if="formError.license_expires"
                        >
                            {{ formError.license_expires }}
                        </div>
                    </div>
                    <!-- <img :src="form.license_file_path" alt="" /> -->
                    <VUpload
                        label="File SIM"
                        :previewImage="form?.license_file_url"
                        :required="true"
                        v-model="form.license_file"
                        :modelValue="form.license_file"
                        @update:modelValue="formError.license_file = ''"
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
