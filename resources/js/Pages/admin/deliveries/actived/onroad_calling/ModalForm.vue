<script setup>
import axios from "axios";
import dayjs from "dayjs";
import { ref } from "vue";
import { bool, object } from "vue-types";
import { notify } from "notiwind";
import VDialog from "@/components/VDialog/index.vue";
import VButton from "@/components/VButton/Index.vue";
import VSelect from "@/components/VSelect/index.vue";
import VInput from "@/components/VInput/Index.vue";
import VTextarea from "@/components/VTextarea/index.vue";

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
        form.value = Object.assign(form.value, props.data);

        // format time to HH:mm string for time-picker
        form.value.estimation_report = dayjs(
            "01-10-1945 " + props.data.estimation_report
        ).format("HH:mm");

        if (props.data.actual_report) {
            form.value.actual_report = dayjs(
                "01-10-1945 " + props.data.actual_report
            ).format("HH:mm");
        }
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

const formatTime = (time) => {
    if (!time) return null;
    const hours = String(time.hours).padStart(2, "0");
    const minutes = String(time.minutes).padStart(2, "0");
    const seconds = String(time.seconds).padStart(2, "0");

    console.log(`${hours}:${minutes}:${seconds}`);
    return `${hours}:${minutes}:${seconds}`;
};

const update = async () => {
    isLoading.value = true;
    axios
        .post(
            route("deliveries.detail.onroad-calling.update", {
                id: props.data.id,
            }),
            form.value
        )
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
    axios
        .post(
            route("deliveries.detail.onroad-calling.store", {
                id: props.additional.id,
            }),
            form.value
        )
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
</script>

<template>
    <VDialog
        :showModal="openDialog"
        :title="updateAction ? 'Update Laporan' : 'Tambah Template Data'"
        @opened="openForm"
        @closed="closeForm"
        size="md"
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
                <div class="col-span-2">
                    <VSelect
                        label="Pilih Lokasi"
                        placeholder="Pilih Lokasi"
                        v-model="form.onroad_calling_step_id"
                        :required="true"
                        :options="additional.onroad_menu"
                        :errorMessage="formError.onroad_calling_step_id"
                        @update:modelValue="
                            formError.onroad_calling_step_id = ''
                        "
                    />
                </div>
                <div class="col-span-2">
                    <label
                        class="block mb-1 text-sm font-medium text-slate-600"
                    >
                        Waktu Estimation Laporan
                        <span class="text-rose-500">*</span>
                    </label>
                    <Datepicker
                        placeholder="Estimasi Laporan"
                        v-model="form.estimation_report"
                        @update:modelValue="formError.estimation_report = ''"
                        :teleport="true"
                        time-picker
                        :locale="locale"
                        :clearable="false"
                        :class="{ date_error: formError.estimation_report }"
                    />
                    <small
                        class="text-xs text-rose-500"
                        v-if="formError.estimation_report"
                    >
                        {{ formError.estimation_report }}
                    </small>
                </div>
                <div class="col-span-2" v-if="updateAction">
                    <label
                        class="block mb-1 text-sm font-medium text-slate-600"
                    >
                        Waktu Aktual Laporan
                        <span class="text-rose-500">*</span>
                    </label>
                    <Datepicker
                        placeholder="Aktual Laporan"
                        v-model="form.actual_report"
                        @update:modelValue="formError.actual_report = ''"
                        :teleport="true"
                        time-picker
                        :locale="locale"
                        :clearable="false"
                        :class="{ date_error: formError.actual_report }"
                    />
                    <small
                        class="text-xs text-rose-500"
                        v-if="formError.actual_report"
                    >
                        {{ formError.actual_report }}
                    </small>
                </div>
                <div class="col-span-2" v-if="updateAction">
                    <VTextarea
                        placeholder="Masukan Laporan"
                        label="Laporan"
                        v-model="form.report"
                        :required="true"
                        :errorMessage="formError.report"
                        @update:modelValue="formError.report = ''"
                        :rows="3"
                    />
                </div>
                <div class="col-span-2" v-if="updateAction">
                    <VTextarea
                        placeholder="Masukan Keterangan"
                        label="Keterangan"
                        v-model="form.note"
                        :required="true"
                        :errorMessage="formError.note"
                        @update:modelValue="formError.note = ''"
                        :rows="3"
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
                    label="Simpan"
                    type="primary"
                    @click="submit"
                />
            </div>
        </template>
    </VDialog>
</template>

<style>
.dp__select {
    color: #4f8cf6 !important;
}

.date_error {
    --dp-border-color: #dc3545 !important;
}
</style>
