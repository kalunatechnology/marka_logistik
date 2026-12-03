<script setup>
import axios from "axios";
import { computed, ref } from "vue";
import { bool, object } from "vue-types";
import { notify } from "notiwind";
import VDialog from "@/components/VDialog/index.vue";
import VButton from "@/components/VButton/index.vue";
import VSelect from "@/components/VSelect/index.vue";
import VInput from "@/components/VInput/index.vue";
import VTextarea from "@/components/VTextarea/index.vue";
import VMapPicker from "@/components/VMapPicker/index.vue";
import VSwitch from "@/components/VSwitch/index.vue";
import VTooltip from "@/components/VTooltip/index.vue";
const props = defineProps({
    openDialog: bool(),
    updateAction: bool().def(false),
    data: object().def({}),
    additional: object().def({}),
});

const poolTypeOptions = {
    keberangkatan: "Keberangkatan",
    pool: "Rest Point",
    loading: "Loading",
    unloading: "Unloading",
    pool_after_loading: "Rest Point Loading -> UnLoading",
    pulang: "Pulang",
};

const emit = defineEmits(["close", "successSubmit"]);

const isLoading = ref(false);
const formError = ref({});
const form = ref({});

const baseTypeAreaOptions = {
    Garasi: "Garasi",
    "Rest Area": "Rest Area",
    Loading: "Loading (Area Muat)",
    Unloading: "Unloading (Area Bongkar)",
    Gudang: "Gudang / Warehouse",
    Pabrik: "Pabrik / Plant",
    "Dalam Kota": "Dalam Kota",
    "Luar Kota": "Luar Kota",
};

const typeAreaOptions = computed(() => {
    const current = form.value?.type_area;
    if (current && !Object.prototype.hasOwnProperty.call(baseTypeAreaOptions, current)) {
        return {
            ...baseTypeAreaOptions,
            [current]: current,
        };
    }
    return baseTypeAreaOptions;
});

const openForm = () => {
    if (props.updateAction) {
        form.value = Object.assign(form.value, props.data);
    } else {
        form.value = ref({});
        form.value.is_active = true;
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
        .put(route("location-pool.update", { id: props.data.id }), form.value)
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
        .post(route("location-pool.create"), form.value)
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
        :title="updateAction ? 'Update Lokasi' : 'Tambah Lokasi'"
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
            <div class="relative">
                <div class="grid grid-cols-2 gap-3">
                    <VInput
                        placeholder="Masukan Nama Lokasi"
                        label="Nama"
                        :required="true"
                        v-model="form.name"
                        :errorMessage="formError.name"
                        @update:modelValue="formError.name = ''"
                    />
                    <VSelect
                        placeholder="Pilih Tipe Area"
                        label="Tipe Area"
                        :required="true"
                        :tooltip="true"
                        v-model="form.type_area"
                        :options="typeAreaOptions"
                        :errorMessage="formError.type_area"
                        @update:modelValue="formError.type_area = ''"
                    >
                        <template v-slot:tooltip>
                            <div class="text-xs text-white max-w-xs leading-relaxed">
                                Pilih kategori tipe area lokasi agar seragam di rute, peta, dan monitor pengiriman.
                            </div>
                        </template>
                    </VSelect>
                    <VSelect
                        placeholder="Pilih Lokasi Pemberhentian"
                        :required="true"
                        v-model="form.pool_type"
                        :options="poolTypeOptions"
                        label="Lokasi Pemberhentian"
                        :errorMessage="formError.pool_type"
                        @update:modelValue="formError.pool_type = ''"
                    />
                    <VInput
                        v-if="
                            form.pool_type &&
                            form.pool_type !== 'pool' &&
                            form.pool_type !== 'pool_after_loading'
                        "
                        placeholder="Kode Singkatan ex: JKT"
                        label="Kode Singkatan"
                        :required="true"
                        v-model="form.code"
                        :errorMessage="formError.code"
                        @update:modelValue="formError.code = ''"
                    />
                    <div
                        v-if="
                            form.pool_type &&
                            form.pool_type !== 'pool' &&
                            form.pool_type !== 'pool_after_loading'
                        "
                        class="col-span-2"
                    >
                        <label class="block text-sm font-medium text-slate-600 mb-1.5">
                            Pilih Titik Lokasi di Peta <span class="text-rose-500">*</span>
                        </label>
                        <VMapPicker
                            :latitude="form.latitude"
                            :longitude="form.longitude"
                            @update:latitude="
                                (val) => {
                                    form.latitude = val;
                                    formError.latitude = '';
                                }
                            "
                            @update:longitude="
                                (val) => {
                                    form.longitude = val;
                                    formError.longitude = '';
                                }
                            "
                            @placeSelected="
                                (place) => {
                                    if (!form.name && place?.label) {
                                        form.name = place.label;
                                    }
                                }
                            "
                        />
                    </div>
                    <VInput
                        v-if="
                            form.pool_type &&
                            form.pool_type !== 'pool' &&
                            form.pool_type !== 'pool_after_loading'
                        "
                        placeholder="Masukan Latitude"
                        label="Latitude"
                        :required="true"
                        v-model="form.latitude"
                        :errorMessage="formError.latitude"
                        @update:modelValue="formError.latitude = ''"
                    />
                    <VInput
                        v-if="
                            form.pool_type &&
                            form.pool_type !== 'pool' &&
                            form.pool_type !== 'pool_after_loading'
                        "
                        placeholder="Masukan Longitude"
                        label="Longitude"
                        :required="true"
                        v-model="form.longitude"
                        :errorMessage="formError.longitude"
                        @update:modelValue="formError.longitude = ''"
                    />

                    <div class="col-span-2">
                        <VTextarea
                            placeholder="Masukan Keterangan"
                            label="Keterangan"
                            :required="false"
                            v-model="form.description"
                            :errorMessage="formError.description"
                            @update:modelValue="formError.description = ''"
                        />
                    </div>
                    <div>
                        <label class="text-sm font-medium text-slate-600 mb-1">
                            Status Aktif
                            <small v-if="!updateAction">
                                (Default Aktif)
                            </small>
                        </label>
                        <VSwitch
                            label="Status Aktif"
                            v-model="form.is_active"
                            :errorMessage="formError.is_active"
                            @update:modelValue="formError.is_active = ''"
                        />
                    </div>
                </div>

                <div
                    v-if="props.data.is_default === 1"
                    class="absolute top-0 w-full h-full bg-slate-100/50 rounded z-40"
                ></div>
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
                    :label="updateAction ? 'Update' : 'Tambah'"
                    type="primary"
                    @click="submit"
                    :disabled="props.data.is_default === 1"
                />
                <VTooltip
                    size="sm"
                    bg="dark"
                    position="left"
                    v-if="props.data.is_default === 1"
                    class="-mt-2 ml-1"
                >
                    <p class="text-xs text-white">
                        Lokasi ini default sistem, tidak bisa diubah
                    </p>
                </VTooltip>
            </div>
        </template>
    </VDialog>
</template>
