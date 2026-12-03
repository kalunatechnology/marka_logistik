<script setup>
import axios from "axios";
import { ref } from "vue";
import { bool, object } from "vue-types";
import { notify } from "notiwind";
import VDialog from "@/components/VDialog/index.vue";
import VButton from "@/components/VButton/index.vue";
import VSelect from "@/components/VSelect/index.vue";
import VInput from "@/components/VInput/index.vue";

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
const listCarTypeOptions = ref([]);
const listCarColorOptions = ref([]);

const openForm = () => {
    if (props.updateAction) {
        form.value = Object.assign(form.value, props.data);
        getCarType(props.data.car_id);
        getCarColor(props.data.car_id, props.data.car_type_id);
    } else {
        form.value = ref({});
    }
};

const closeForm = () => {
    form.value = ref({});
    formError.value = ref({});
};

const onSelectCar = (value) => {
    form.value.car_id = value;
    form.value.car_type_id = "";
    form.value.car_color_id = "";
    listCarTypeOptions.value = [];
    listCarColorOptions.value = [];
    getCarColor(value, null);
    getCarType(value);
};

const onSelectCarType = (value) => {
    form.value.car_type_id = value;
    form.value.car_color_id = "";
    getCarColor(form.value.car_id, value);
};

const getCarType = (carId) => {
    axios
        .get(
            route("deliveries.detail.car-unit.car-type", {
                car_id: carId,
            })
        )
        .then((res) => {
            listCarTypeOptions.value = res.data;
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
        })
        .finally(() => (isLoading.value = false));
};

const getCarColor = (carId, carTypeId) => {
    axios
        .get(
            route("deliveries.detail.car-unit.car-color", {
                car_id: carId,
                car_type_id: carTypeId,
            })
        )
        .then((res) => {
            listCarColorOptions.value = res.data;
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
        })
        .finally(() => (isLoading.value = false));
};

const submit = async () => {
    props.updateAction ? update() : create();
};

const update = async () => {
    isLoading.value = true;
    axios
        .post(
            route("deliveries.detail.car-unit.update", { id: props.data.id }),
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
            route("deliveries.detail.car-unit.store", {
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
        :title="updateAction ? 'Ubah Unit' : 'Tambah Unit'"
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
            <div class="grid grid-cols-1 md:grid-cols-2 gap-3">
                <VSelect
                    placeholder="Pilih Jenis Mobil"
                    :required="true"
                    v-model="form.car_id"
                    :options="additional.cars_options"
                    label="Jenis Mobil"
                    :errorMessage="formError.car_id"
                    @update:modelValue="onSelectCar($event)"
                />
                <VSelect
                    placeholder="Pilih Tipe Mobil"
                    :required="false"
                    v-model="form.car_type_id"
                    :options="listCarTypeOptions"
                    label="Tipe Mobil (Optional)"
                    :errorMessage="formError.car_type_id"
                    @update:modelValue="onSelectCarType($event)"
                />
                <VSelect
                    placeholder="Pilih Warna Mobil"
                    :required="true"
                    v-model="form.car_color_id"
                    :options="listCarColorOptions"
                    label="Warna Mobil"
                    :errorMessage="formError.car_color_id"
                    @update:modelValue="formError.car_color_id = ''"
                />
                <VInput
                    placeholder="Masukan Nomor Rangka Mobil"
                    label="Nomor Rangka"
                    :required="true"
                    v-model="form.chassis_number"
                    :errorMessage="formError.chassis_number"
                    @update:modelValue="formError.chassis_number = ''"
                />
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
                    :label="updateAction ? 'Ubah' : 'Tambah'"
                    type="primary"
                    @click="submit"
                />
            </div>
        </template>
    </VDialog>
</template>
