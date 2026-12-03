<script setup>
import axios from "axios";
import dayjs from "dayjs";
import { ref } from "vue";
import { bool, object } from "vue-types";
import { notify } from "notiwind";
import VDialog from '@/components/VDialog/index.vue';
import VButton from '@/components/VButton/index.vue';
import VSelect from '@/components/VSelect/index.vue';
import VInput from '@/components/VInput/index.vue';
import VUpload from '@/components/VUpload/index.vue';
const props = defineProps({
    openDialog: bool(),
    updateAction: bool().def(false),
    data: object().def({}),
    additional: object().def({}),
});

const emit = defineEmits(["close", "successSubmit"]);

const isLoading = ref(false);
const formError = ref({});
const form = ref({});

const openForm = () => {
    if (props.updateAction) {
        form.value = Object.assign(form.value, props.data, {
            role: "super-admin",
        });
    } else {
        form.value = ref({});
    }
};

const closeForm = () => {
    form.value = ref({});
    formError.value = ref({});
};

const submit = async () => {
    props.updateAction ? update() : create();
};

const update = async () => {
    isLoading.value = true;

    const fd = new FormData();

    if (form.value.imgProfile != null) {
        fd.append(
            "imgProfile",
            form.value.imgProfile,
            form.value.imgProfile.name
        );
    }

    if (form.value.imgKtp != null) {
        fd.append("imgKtp", form.value.imgKtp, form.value.imgKtp.name);
    }

    Object.keys(form.value).forEach((key) => {
        fd.append(key, form.value[key]);
    });

    axios
        .post(route("users.super-admin.update", { id: props.data.id }), fd)
        .then((res) => {
            emit("close");
            emit("successSubmit");
            form.value = ref({});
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

const create = async () => {
    isLoading.value = true;
    const fd = new FormData();
    if (form.value.imgProfile != null) {
        fd.append(
            "imgProfile",
            form.value.imgProfile,
            form.value.imgProfile.name
        );
    }
    if (form.value.imgKtp != null) {
        fd.append("imgKtp", form.value.imgKtp, form.value.imgKtp.name);
    }
    Object.keys(form.value).forEach((key) => {
        fd.append(key, form.value[key]);
    });
    axios
        .post(route("users.super-admin.create"), fd)
        .then((res) => {
            emit("close");
            emit("successSubmit");
            form.value = ref({});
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

const handleDate = (field) => {
    if (form.value[field]) {
        formError.value[field] = "";
        form.value[field] = dayjs(form.value[field]).format("YYYY-MM-DD");
    }
};
</script>

<template>
    <VDialog
        :showModal="openDialog"
        :title="
            updateAction ? 'Update User Super Admin' : 'Tambah User Super Admin'
        "
        @opened="openForm"
        @closed="closeForm"
        size="xl"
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
            <div class="grid grid-cols-2 gap-3">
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
                    type="password"
                />
                <VInput
                    placeholder="Konfirmasi Password"
                    label="Password Konfirmasi"
                    :required="!updateAction"
                    v-model="form.password_confirmation"
                    :errorMessage="formError.password_confirmation"
                    @update:modelValue="
                        (formError.password_confirmation = ''),
                            (formError.password = '')
                    "
                    type="password"
                />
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
                <div class="col-span-2">
                    <VUpload
                        label="Foto Profil"
                        v-model="form.imgProfile"
                        :modelValue="form.imgProfile"
                        @update:modelValue="formError.imgProfile = ''"
                    />
                </div>
                <div class="col-span-2">
                    <VUpload
                        label="Foto KTP"
                        v-model="form.imgKtp"
                        :modelValue="form.imgKtp"
                        @update:modelValue="formError.imgKtp = ''"
                    />
                </div>
            </div>
        </template>
        <template v-slot:footer>
            <div class="flex flex-wrap justify-end space-x-2">
                <VButton
                    label="Cancel"
                    type="default"
                    @click="$emit('close')"
                />
                <VButton
                    :is-loading="isLoading"
                    :label="updateAction ? 'Update' : 'Create'"
                    type="primary"
                    @click="submit"
                />
            </div>
        </template>
    </VDialog>
</template>
