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
import VButton from "@/components/VButton/index.vue";
import VInput from "@/components/VInput/index.vue";
import VUpload from "@/components/VUpload/index.vue";
import VSelect from "@/components/VSelect/index.vue";
import VBreadcrumb from "@/components/VBreadcrumb/index.vue";
import debounce from "@/composables/debounce";
import { router } from "@inertiajs/vue3";

const props = defineProps({
    title: string(),
    data: object(),
});

const isLoading = ref(false);
const isLoadingPassword = ref(false);
const formError = ref({});
const form = ref({});
const formPW = ref({});
const InitialState = ref({});
const show = ref(false);
const show1 = ref(false);
const show2 = ref(false);

const breadcrumb = [
    {
        name: "Dashboard",
        active: false,
        to: route("dashboard.index"),
    },
    {
        name: "Profile Information",
        active: false,
    },
];

const inputValue = () => {
    if (props.data) {
        form.value = Object.assign(form.value, props.data);
    }
};

const getData = () => {
    axios.get(route("profiles.get-data")).then((res) => {
        form.value = Object.assign(form.value, res.data);
    });
};

const updateProfile = () => {
    isLoading.value = true;
    axios
        .post(route("profiles.update-profile"), form.value)
        .then((res) => {
            notify(
                {
                    type: "success",
                    group: "top",
                    text: res.data.meta.message,
                },
                2500
            );
            getData();
            isLoading.value = false;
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

const updatePassword = () => {
    isLoadingPassword.value = true;
    axios
        .post(route("profiles.update-password"), formPW.value)
        .then((res) => {
            notify(
                {
                    type: "success",
                    group: "top",
                    text: res.data.meta.message,
                },
                2500
            );
            formPW.value = ref({});
            isLoadingPassword.value = false;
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
        .finally(() => (isLoadingPassword.value = false));
};

onMounted(async () => {
    getData();
});
</script>

<template>
    <Head :title="props.title" />
    <VBreadcrumb :routes="breadcrumb" />
    <div class="flex items-center justify-between mb-4 sm:mb-6">
        <div class="flex items-center justify-start space-x-2">
            <h1 class="text-2xl font-bold md:text-3xl text-slate-800">
                Profile Information
            </h1>
        </div>
    </div>
    <div
        class="bg-white border rounded-sm shadow-lg border-slate-200 min-h-[40vh] sm:min-h-[50vh]"
    >
        <div class="px-5 pt-4 content">
            <div class="mb-3">
                <h1 class="text-xl font-semibold">Profile Information</h1>
                <h1 class="text-md">
                    Update your profile Information and email address
                </h1>
            </div>
            <div class="md:w-full lg:w-[100%]">
                <div class="grid max-w-screen-lg grid-cols-1 gap-3">
                    <VInput
                        placeholder="Nama User"
                        label="Nama"
                        :required="true"
                        v-model="form.name"
                        :errorMessage="formError.name"
                        @update:modelValue="formError.name = ''"
                    />
                    <VInput
                        placeholder="Email User"
                        label="Email"
                        :required="true"
                        v-model="form.email"
                        :errorMessage="formError.email"
                        @update:modelValue="formError.email = ''"
                    />
                </div>
            </div>
        </div>
        <div class="p-5 footer">
            <div class="flex flex-wrap space-x-2">
                <VButton
                    :is-loading="isLoading"
                    :label="props.data ? 'Simpan' : 'Tambah'"
                    type="primary"
                    @click="updateProfile()"
                />
            </div>
        </div>
    </div>

    <div
        class="bg-white border rounded-sm shadow-lg border-slate-200 min-h-[40vh] sm:min-h-[50vh] mt-5"
    >
        <div class="px-5 pt-4 content">
            <div class="mb-3">
                <h1 class="text-xl font-semibold">Update Password</h1>
                <h1 class="text-md">
                    Update your password to secure your account
                </h1>
            </div>
            <div class="md:w-full lg:w-[100%]">
                <div class="grid max-w-screen-lg grid-cols-1 gap-3">
                    <VInput
                        :type="show ? 'text' : 'password'"
                        placeholder="Masukan Password Lama"
                        label="Password Lama"
                        v-model="formPW.old_password"
                        :errorMessage="formError.old_password"
                        @update:modelValue="formError.old_password = ''"
                    >
                        <template v-slot:icon>
                            <span
                                class="absolute inset-y-0 right-0 flex items-center pr-2 cursor-pointer"
                                @click="show = !show"
                            >
                                <svg
                                    v-if="!show"
                                    width="24"
                                    height="24"
                                    viewBox="0 0 12 22"
                                    fill="none"
                                    xmlns="http://www.w3.org/2000/svg"
                                >
                                    <path
                                        d="M2.5 7L10 15.25"
                                        stroke="#475569"
                                        stroke-linecap="round"
                                        stroke-linejoin="round"
                                    />
                                    <path
                                        d="M7.51074 12.5123C7.16664 12.8275 6.71645 13.0016 6.2498 12.9998C5.87136 12.9998 5.50179 12.8852 5.18968 12.6712C4.87756 12.4572 4.63751 12.1537 4.50108 11.8008C4.36465 11.4478 4.33823 11.0617 4.42529 10.6935C4.51235 10.3252 4.70882 9.99185 4.98886 9.7373"
                                        stroke="#475569"
                                        stroke-linecap="round"
                                        stroke-linejoin="round"
                                    />
                                    <path
                                        d="M3.71875 8.34082C1.80625 9.30645 1 11.1252 1 11.1252C1 11.1252 2.5 14.5002 6.25 14.5002C7.12871 14.5074 7.99645 14.3049 8.78125 13.9096"
                                        stroke="#475569"
                                        stroke-linecap="round"
                                        stroke-linejoin="round"
                                    />
                                    <path
                                        d="M10.0277 13.0516C11.0496 12.1375 11.4996 11.125 11.4996 11.125C11.4996 11.125 9.99961 7.75001 6.24961 7.75001C5.92451 7.74937 5.59993 7.77603 5.2793 7.8297"
                                        stroke="#475569"
                                        stroke-linecap="round"
                                        stroke-linejoin="round"
                                    />
                                    <path
                                        d="M6.60156 9.2832C7.0003 9.35875 7.36365 9.56195 7.63677 9.86213C7.90989 10.1623 8.07797 10.5432 8.11563 10.9473"
                                        stroke="#475569"
                                        stroke-linecap="round"
                                        stroke-linejoin="round"
                                    />
                                </svg>
                                <svg
                                    v-else
                                    width="24"
                                    height="24"
                                    viewBox="0 0 12 22"
                                    fill="none"
                                    xmlns="http://www.w3.org/2000/svg"
                                >
                                    <path
                                        d="M6 7.625C2.25 7.625 0.75 11 0.75 11C0.75 11 2.25 14.375 6 14.375C9.75 14.375 11.25 11 11.25 11C11.25 11 9.75 7.625 6 7.625Z"
                                        stroke="#475569"
                                        stroke-linecap="round"
                                        stroke-linejoin="round"
                                    />
                                    <path
                                        d="M6 12.875C7.03553 12.875 7.875 12.0355 7.875 11C7.875 9.96447 7.03553 9.125 6 9.125C4.96447 9.125 4.125 9.96447 4.125 11C4.125 12.0355 4.96447 12.875 6 12.875Z"
                                        stroke="#475569"
                                        stroke-linecap="round"
                                        stroke-linejoin="round"
                                    />
                                </svg>
                            </span>
                        </template>
                    </VInput>
                    <VInput
                        :type="show1 ? 'text' : 'password'"
                        placeholder="Masukan Password Baru"
                        label="Password Baru"
                        v-model="formPW.new_password"
                        :errorMessage="formError.new_password"
                        @update:modelValue="formError.new_password = ''"
                    >
                        <template v-slot:icon>
                            <span
                                class="absolute inset-y-0 right-0 flex items-center pr-2 cursor-pointer"
                                @click="show1 = !show1"
                            >
                                <svg
                                    v-if="!show1"
                                    width="24"
                                    height="24"
                                    viewBox="0 0 12 22"
                                    fill="none"
                                    xmlns="http://www.w3.org/2000/svg"
                                >
                                    <path
                                        d="M2.5 7L10 15.25"
                                        stroke="#475569"
                                        stroke-linecap="round"
                                        stroke-linejoin="round"
                                    />
                                    <path
                                        d="M7.51074 12.5123C7.16664 12.8275 6.71645 13.0016 6.2498 12.9998C5.87136 12.9998 5.50179 12.8852 5.18968 12.6712C4.87756 12.4572 4.63751 12.1537 4.50108 11.8008C4.36465 11.4478 4.33823 11.0617 4.42529 10.6935C4.51235 10.3252 4.70882 9.99185 4.98886 9.7373"
                                        stroke="#475569"
                                        stroke-linecap="round"
                                        stroke-linejoin="round"
                                    />
                                    <path
                                        d="M3.71875 8.34082C1.80625 9.30645 1 11.1252 1 11.1252C1 11.1252 2.5 14.5002 6.25 14.5002C7.12871 14.5074 7.99645 14.3049 8.78125 13.9096"
                                        stroke="#475569"
                                        stroke-linecap="round"
                                        stroke-linejoin="round"
                                    />
                                    <path
                                        d="M10.0277 13.0516C11.0496 12.1375 11.4996 11.125 11.4996 11.125C11.4996 11.125 9.99961 7.75001 6.24961 7.75001C5.92451 7.74937 5.59993 7.77603 5.2793 7.8297"
                                        stroke="#475569"
                                        stroke-linecap="round"
                                        stroke-linejoin="round"
                                    />
                                    <path
                                        d="M6.60156 9.2832C7.0003 9.35875 7.36365 9.56195 7.63677 9.86213C7.90989 10.1623 8.07797 10.5432 8.11563 10.9473"
                                        stroke="#475569"
                                        stroke-linecap="round"
                                        stroke-linejoin="round"
                                    />
                                </svg>
                                <svg
                                    v-else
                                    width="24"
                                    height="24"
                                    viewBox="0 0 12 22"
                                    fill="none"
                                    xmlns="http://www.w3.org/2000/svg"
                                >
                                    <path
                                        d="M6 7.625C2.25 7.625 0.75 11 0.75 11C0.75 11 2.25 14.375 6 14.375C9.75 14.375 11.25 11 11.25 11C11.25 11 9.75 7.625 6 7.625Z"
                                        stroke="#475569"
                                        stroke-linecap="round"
                                        stroke-linejoin="round"
                                    />
                                    <path
                                        d="M6 12.875C7.03553 12.875 7.875 12.0355 7.875 11C7.875 9.96447 7.03553 9.125 6 9.125C4.96447 9.125 4.125 9.96447 4.125 11C4.125 12.0355 4.96447 12.875 6 12.875Z"
                                        stroke="#475569"
                                        stroke-linecap="round"
                                        stroke-linejoin="round"
                                    />
                                </svg>
                            </span>
                        </template>
                    </VInput>
                    <VInput
                        :type="show2 ? 'text' : 'password'"
                        placeholder="Masukan Password Konfirmasi"
                        label="Password Konfirmasi"
                        v-model="formPW.new_password_confirmation"
                        :errorMessage="formError.new_password_confirmation"
                        @update:modelValue="
                            formError.new_password_confirmation = ''
                        "
                    >
                        <template v-slot:icon>
                            <span
                                class="absolute inset-y-0 right-0 flex items-center pr-2 cursor-pointer"
                                @click="show2 = !show2"
                            >
                                <svg
                                    v-if="!show2"
                                    width="24"
                                    height="24"
                                    viewBox="0 0 12 22"
                                    fill="none"
                                    xmlns="http://www.w3.org/2000/svg"
                                >
                                    <path
                                        d="M2.5 7L10 15.25"
                                        stroke="#475569"
                                        stroke-linecap="round"
                                        stroke-linejoin="round"
                                    />
                                    <path
                                        d="M7.51074 12.5123C7.16664 12.8275 6.71645 13.0016 6.2498 12.9998C5.87136 12.9998 5.50179 12.8852 5.18968 12.6712C4.87756 12.4572 4.63751 12.1537 4.50108 11.8008C4.36465 11.4478 4.33823 11.0617 4.42529 10.6935C4.51235 10.3252 4.70882 9.99185 4.98886 9.7373"
                                        stroke="#475569"
                                        stroke-linecap="round"
                                        stroke-linejoin="round"
                                    />
                                    <path
                                        d="M3.71875 8.34082C1.80625 9.30645 1 11.1252 1 11.1252C1 11.1252 2.5 14.5002 6.25 14.5002C7.12871 14.5074 7.99645 14.3049 8.78125 13.9096"
                                        stroke="#475569"
                                        stroke-linecap="round"
                                        stroke-linejoin="round"
                                    />
                                    <path
                                        d="M10.0277 13.0516C11.0496 12.1375 11.4996 11.125 11.4996 11.125C11.4996 11.125 9.99961 7.75001 6.24961 7.75001C5.92451 7.74937 5.59993 7.77603 5.2793 7.8297"
                                        stroke="#475569"
                                        stroke-linecap="round"
                                        stroke-linejoin="round"
                                    />
                                    <path
                                        d="M6.60156 9.2832C7.0003 9.35875 7.36365 9.56195 7.63677 9.86213C7.90989 10.1623 8.07797 10.5432 8.11563 10.9473"
                                        stroke="#475569"
                                        stroke-linecap="round"
                                        stroke-linejoin="round"
                                    />
                                </svg>
                                <svg
                                    v-else
                                    width="24"
                                    height="24"
                                    viewBox="0 0 12 22"
                                    fill="none"
                                    xmlns="http://www.w3.org/2000/svg"
                                >
                                    <path
                                        d="M6 7.625C2.25 7.625 0.75 11 0.75 11C0.75 11 2.25 14.375 6 14.375C9.75 14.375 11.25 11 11.25 11C11.25 11 9.75 7.625 6 7.625Z"
                                        stroke="#475569"
                                        stroke-linecap="round"
                                        stroke-linejoin="round"
                                    />
                                    <path
                                        d="M6 12.875C7.03553 12.875 7.875 12.0355 7.875 11C7.875 9.96447 7.03553 9.125 6 9.125C4.96447 9.125 4.125 9.96447 4.125 11C4.125 12.0355 4.96447 12.875 6 12.875Z"
                                        stroke="#475569"
                                        stroke-linecap="round"
                                        stroke-linejoin="round"
                                    />
                                </svg>
                            </span>
                        </template>
                    </VInput>
                </div>
            </div>
        </div>
        <div class="p-5 footer">
            <div class="flex flex-wrap space-x-2">
                <VButton
                    :is-loading="isLoadingPassword"
                    :label="props.data ? 'Simpan' : 'Tambah'"
                    type="primary"
                    @click="updatePassword()"
                />
            </div>
        </div>
    </div>
</template>
