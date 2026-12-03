<script setup>
import axios from "axios";
import { ref } from "vue";
import { bool, object } from "vue-types";
import { notify } from "notiwind";
import VDialog from "@/components/VDialog/index.vue";
import VButton from "@/components/VButton/Index.vue";
import VInput from "@/components/VInput/Index.vue";
import VSelect from "@/components/VSelect/index.vue";
import dayjs from "dayjs";

const props = defineProps({
    openDialog: bool(),
    data: object().def({}),
    additional: object().def({}),
});

const emit = defineEmits(["close", "successSubmit"]);

const isLoading = ref(false);
const formError = ref({});
const form = ref({});

const trailerList = ref([]);
const driverList = ref([]);
const assistantDriverList = ref([]);

const openForm = async () => {
    form.value = Object.assign(form.value, props.data);

    form.value.delivery_date = dayjs(form.value.delivery_date).format(
        "YYYY-MM-DD HH:mm:ss"
    );

    form.value.estimation_to_loading = dayjs(
        form.value.estimation_to_loading
    ).format("YYYY-MM-DD HH:mm:ss");

    onSelectUnloading(props.data.destionation_unloading_id);

    await getTrailer();
    await getDriver();
    getAssistantDriver(props.data.driver_id);
    console.log(props.additional);

    onSelectUnloading(props.data.destionation_unloading_id);
};

const getTrailer = async () => {
    isLoading.value = true;
    const trailer = "?trailer=" + props.data.trailer_id;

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
        .finally(() => (isLoading.value = false));
};

const getDriver = async () => {
    isLoading.value = true;
    let driver =
        "?driver=" +
        props.data.driver_id +
        "&assistant=" +
        props.data.assistant_driver_id;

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
        .finally(() => (isLoading.value = false));
};

const selectedDriver = async (driverId) => {
    await getAssistantDriver(driverId);

    form.value.assistant_driver_id = null;
};

const getAssistantDriver = async (driverId) => {
    let assistant =
        "?driver=" +
        props.data.driver_id +
        "&assistant=" +
        props.data.assistant_driver_id;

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
        .finally(() => (isLoading.value = false));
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

const handleDate = (field) => {
    if (form.value[field]) {
        formError.value[field] = "";
        form.value[field] = dayjs(form.value[field]).format(
            "YYYY-MM-DD HH:mm:ss"
        );
    }
};

const update = async () => {
    isLoading.value = true;

    axios
        .post(
            route("deliveries.assigned.update", { id: props.data.id }),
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

const closeForm = () => {
    form.value = ref({});
    formError.value = ref({});
};
</script>

<template>
    <VDialog
        :showModal="openDialog"
        title="Update Penugasan"
        @opened="openForm"
        @closed="closeForm"
        size="2xl"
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
                    placeholder="Nomor Penugasan"
                    label="Nomor Penugasan"
                    :required="true"
                    v-model="form.delivery_number"
                    :errorMessage="formError.delivery_number"
                    @update:modelValue="formError.delivery_number = ''"
                    :tooltip="true"
                    tooltipBg="white"
                    tooltipPosition="bottom"
                >
                    <template #tooltip>
                        <h2 class="text-xs font-semibold">Nomor Penugasan.</h2>
                        <p class="text-xs text-slate-800">
                            Nomor penugasan akan otomatis digenerate oleh sistem
                            jika tidak diisi.
                        </p>
                    </template>
                </VInput>
                <div>
                    <label
                        class="block text-sm font-medium text-slate-600 mb-1"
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
                />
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
                    label="Pilih Asisten Driver"
                    placeholder="Pilih Asisten Driver"
                    v-model="form.assistant_driver_id"
                    :disabled="!form.driver_id"
                    :required="true"
                    :options="assistantDriverList"
                    :errorMessage="formError.assistant_driver_id"
                    @update:modelValue="formError.assistant_driver_id = ''"
                />
                <VSelect
                    placeholder="Pilih Tujuan Loading"
                    :required="true"
                    v-model="form.destionation_loading_id"
                    :options="additional.loading_location_list"
                    label="Pilih Tujuan Loading"
                    :errorMessage="formError.destionation_loading_id"
                    @update:modelValue="formError.destionation_loading_id = ''"
                />
                <div>
                    <label
                        class="block text-sm font-medium text-slate-600 mb-1"
                    >
                        Estimasi Sampai Loading
                        <span class="text-rose-500">*</span>
                    </label>
                    <Datepicker
                        v-model="form.estimation_to_loading"
                        @update:modelValue="handleDate('estimation_to_loading')"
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
                        :required="true"
                        v-model="form.destionation_unloading_id"
                        :options="additional.unloading_location_list"
                        label="Pilih Tujuan Unloading"
                        :errorMessage="formError.destionation_unloading_id"
                        @update:modelValue="onSelectUnloading($event)"
                    />
                </div>
            </div>

            <p class="mt-4 text-xs text-yellow-600">
                )* Note: Jika mengubah tujuan, maka
                <b class="italic text-yellow-700">
                    nomor penugasan & rute perjalanan
                </b>
                akan digenerate ulang
                <br />
                dan data rute perjalanan akan direset, pastikan data yang
                diinputkan sudah benar.
            </p>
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
                    label="Update"
                    type="primary"
                    @click="update"
                />
            </div>
        </template>
    </VDialog>
</template>

<style scoped>
.dp__select {
    color: #4f8cf6 !important;
}

.date_error {
    --dp-border-color: #dc3545 !important;
}
</style>
