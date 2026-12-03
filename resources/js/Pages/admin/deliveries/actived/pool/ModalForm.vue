<script setup>
import axios from "axios";
import { ref } from "vue";
import { bool, object } from "vue-types";
import { notify } from "notiwind";
import VDialog from "@/components/VDialog/index.vue";
import VButton from "@/components/VButton/Index.vue";
import VSelect from "@/components/VSelect/index.vue";
import VInput from "@/components/VInput/Index.vue";

const props = defineProps({
    openDialog: bool(),
    updateAction: bool().def(false),
    data: object().def({}),
    additional: object().def({}),
});

const emit = defineEmits(["close", "successSubmit"]);

const pool_type = [
    {
        id: 1,
        label: "Keberangkatan",
        value: "keberangkatan",
    },
    {
        id: 2,
        label: "Rest Point",
        value: "pool",
    },
    {
        id: 3,
        label: "Loading",
        value: "loading",
    },
    {
        id: 4,
        label: "Rest Point Loading -> Unloading",
        value: "pool_after_loading",
    },
    {
        id: 5,
        label: "Unloading",
        value: "unloading",
    },
    {
        id: 6,
        label: "Pulang",
        value: "pulang",
    },
];

const isLoading = ref(false);
const formError = ref({});
const form = ref({});

const openForm = () => {
    if (props.updateAction) {
        form.value = Object.assign(form.value, props.data);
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
    axios
        .post(
            route("deliveries.detail.pool.update", {
                id: props.additional.id, // delivery_id
                delivery_pool_id: props.data.id,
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
            route("deliveries.detail.pool.store", { id: props.additional.id }),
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
        :title="updateAction ? 'Update Rute' : 'Tambah Rute'"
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
                        v-model="form.location_pool_id"
                        :required="true"
                        :options="additional.location_pool_list"
                        :errorMessage="formError.location_pool_id"
                        @update:modelValue="formError.location_pool_id = ''"
                    />
                </div>
                <div class="col-span-2">
                    <VSelect
                        required="true"
                        placeholder="Lokasi Pemberhentian"
                        label="Pilih Lokasi Pemberhentian"
                        :options="pool_type"
                        v-model="form.pool_type"
                        :errorMessage="formError.pool_type"
                        @update:modelValue="formError.pool_type = ''"
                    />
                </div>
                <div class="col-span-2">
                    <VInput
                        placeholder="Masukan Urutan Data"
                        label="Urutan"
                        v-model="form.order"
                        type="number"
                        :required="true"
                        :errorMessage="formError.order"
                        @update:modelValue="formError.order = ''"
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
