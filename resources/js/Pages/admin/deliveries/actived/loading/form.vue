<script>
export default {
    layout: AppLayout,
};
</script>
<script setup>
import axios from "axios";
import dayjs from "dayjs";
import { notify } from "notiwind";
import { reactive, ref, onMounted, nextTick } from "vue";
import debounce from "@/composables/debounce";
import { router } from "@inertiajs/vue3";
import { integer, object, string } from "vue-types";
import AppLayout from "@/layouts/apps.vue";
import VButton from "@/components/VButton/index.vue";
import VInput from "@/components/VInput/index.vue";
import VSelect from "@/components/VSelect/index.vue";
import VUpload from "@/components/VUpload/index.vue";
import VCheckbox from "@/components/VCheckbox/index.vue";
import VTextarea from "@/components/VTextarea/index.vue";
import DetailLayout from "./../../DetailLayout.vue";

const isLoading = ref(false);
const isCreateWithCurrent = ref(false);
const updateAction = ref(false);
const formError = ref({});
const form = ref({});

const props = defineProps({
    title: string(),
    additional: object(),
    data: object(),
    checkCarUniEquipments: object(),
});

const breadcrumb = [
    {
        name: "Dashboard",
        active: false,
        to: route("dashboard.index"),
    },
    {
        name: "Data Pengiriman",
        active: false,
    },
    {
        name: "Detail",
        active: false,
    },
    {
        name: "Loading",
        active: true,
    },
];

const valueRadio = ref([
    {
        label: "5",
        value: "5",
    },
    {
        label: "4",
        value: "4",
    },
    {
        label: "3",
        value: "3",
    },
    {
        label: "2",
        value: "2",
    },
    {
        label: "1",
        value: "1",
    },
]);

const posisi = ref([
    {
        label: "1",
        value: "1",
    },
    {
        label: "2",
        value: "2",
    },
    {
        label: "3",
        value: "3",
    },
    {
        label: "4",
        value: "4",
    },
    {
        label: "5",
        value: "5",
    },
    {
        label: "6",
        value: "6",
    },
]);

const checkCarUnitEquipments = ref([
    {
        car_unit_id: null,
        position_car: "",
        ...props.additional.carUnitEquipments.reduce((acc, equipment) => {
            acc[equipment.field] = false;
            return acc;
        }, {}),
        cek_side_note: "",
        cek_side_image_note_1: "",
        cek_side_image_note_2: "",
        cek_side: props.additional.carUnitCheck?.reduce((scc, cekSide) => {
            scc[cekSide.field_name] = cekSide.indicators.reduce(
                (acc, indicator) => {
                    acc[indicator.field_name] = false;
                    return acc;
                },
                {}
            );
            return scc;
        }, {}),
    },
]);

const deliveryPoolUnloading = props.additional.delivery.data.delivery_pools
    .filter((pool) => pool.pool_type === "unloading")
    .reduce((acc, pool) => {
        acc[pool.id] = pool.location_pool.name;
        return acc;
    }, {});

const getErrorCheckCar = (property, index) => {
    return formError.value["checkCarUnitEquipments." + index + "." + property];
};

const handleAddRow = () => {
    const maxCapacity = props.additional?.delivery?.data?.trailer?.max_unit_capacity ?? 6;
    if (checkCarUnitEquipments.value.length >= maxCapacity) {
        notify(
            {
                type: "warning",
                group: "top",
                text: "Maksimal 6 unit",
            },
            2500
        );
        return;
    }
    checkCarUnitEquipments.value.push({
        car_unit_id: null,
        position_car: "",
        cek_side_note: "",
        cek_side_image_note_1: "",
        cek_side_image_note_2: "",
        ...props.additional.carUnitEquipments.reduce((acc, equipment) => {
            acc[equipment.field] = false;
            return acc;
        }, {}),
        cek_side: props.additional.carUnitCheck?.reduce((scc, cekSide) => {
            scc[cekSide.field_name] = cekSide.indicators.reduce(
                (acc, indicator) => {
                    acc[indicator.field_name] = false;
                    return acc;
                },
                {}
            );
            return scc;
        }, {}),
    });

    // scroll to new row
    nextTick(() => {
        const el = document.getElementById(
            `unit-${checkCarUnitEquipments.value.length - 1}`
        );
        if (el) {
            el.scrollIntoView({ behavior: "smooth" });
        }
    });
};

const handleDeleteRow = (index) => {
    if (checkCarUnitEquipments.value.length == 1) {
        return;
    }
    checkCarUnitEquipments.value.splice(index, 1);
};

const create = () => {
    const data = {
        travel_letter_number: form.value.travel_letter_number,
        pic_coordinator: form.value.pic_coordinator,
        loading_in:
            form.value.loading_in &&
            dayjs(form.value.loading_in).format("YYYY-MM-DD HH:mm:ss"),
        loading_out:
            form.value.loading_out &&
            dayjs(form.value.loading_out).format("YYYY-MM-DD HH:mm:ss"),
        destination_unloading_id: form.value.destination_unloading_id,
        estimation_to_unloading:
            form.value.estimation_to_unloading &&
            dayjs(form.value.estimation_to_unloading).format(
                "YYYY-MM-DD HH:mm:ss"
            ),
        checkCarUnitEquipments: checkCarUnitEquipments.value.map((item) => {
            return {
                car_unit_id: item.car_unit_id,
                position_car: item.position_car,
                ...props.additional.carUnitEquipments.reduce(
                    (acc, equipment) => {
                        acc[equipment.field] =
                            item[equipment.field] == true ? 1 : 0;
                        return acc;
                    },
                    {}
                ),
                cek_side_note: item.cek_side_note,
                cek_side_image_note_1: item.cek_side_image_note_1,
                cek_side_image_note_2: item.cek_side_image_note_2,
                cek_side: props.additional.carUnitCheck?.reduce(
                    (scc, cekSide) => {
                        scc[cekSide.field_name] = cekSide.indicators.reduce(
                            (acc, indicator) => {
                                acc[indicator.field_name] =
                                    item.cek_side[cekSide.field_name][
                                        indicator.field_name
                                    ];
                                return acc;
                            },
                            {}
                        );
                        return scc;
                    },
                    {}
                ),
            };
        }),
    };

    isLoading.value = true;
    debounce(
        axios
            .post(
                route("deliveries.detail.loading.store", props.additional.id),
                data,
                {
                    headers: {
                        "Content-Type": "multipart/form-data",
                    },
                }
            )
            .then((res) => {
                isLoading.value = false;
                form.value = ref({});

                router.visit(
                    route(
                        "deliveries.detail.loading.index",
                        props.additional.id
                    )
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
            .finally(() => (isLoading.value = false)),
        1000
    );
};

const update = () => {
    const data = {
        travel_letter_number: form.value.travel_letter_number,
        pic_coordinator: form.value.pic_coordinator,
        loading_in:
            form.value.loading_in &&
            dayjs(form.value.loading_in).format("YYYY-MM-DD HH:mm:ss"),
        loading_out:
            form.value.loading_out &&
            dayjs(form.value.loading_out).format("YYYY-MM-DD HH:mm:ss"),
        destination_unloading_id: form.value.destination_unloading_id,
        estimation_to_unloading:
            form.value.estimation_to_unloading &&
            dayjs(form.value.estimation_to_unloading).format(
                "YYYY-MM-DD HH:mm:ss"
            ),
        checkCarUnitEquipments: checkCarUnitEquipments.value.map((item) => {
            return {
                car_unit_id: item.car_unit_id,
                position_car: item.position_car,
                ...props.additional.carUnitEquipments.reduce(
                    (acc, equipment) => {
                        acc[equipment.field] =
                            item[equipment.field] == true ? 1 : 0;
                        return acc;
                    },
                    {}
                ),
                cek_side_note: item.cek_side_note,
                cek_side_image_note_1: item.cek_side_image_note_1,
                cek_side_image_note_2: item.cek_side_image_note_2,
                cek_side: props.additional.carUnitCheck?.reduce(
                    (scc, cekSide) => {
                        scc[cekSide.field_name] = cekSide.indicators.reduce(
                            (acc, indicator) => {
                                acc[indicator.field_name] =
                                    item.cek_side[cekSide.field_name][
                                        indicator.field_name
                                    ];
                                return acc;
                            },
                            {}
                        );
                        return scc;
                    },
                    {}
                ),
            };
        }),
    };

    isLoading.value = true;
    debounce(
        axios
            .post(
                route("deliveries.detail.loading.update", {
                    id: props.additional.id,
                    ld_id: props.additional.ld_id,
                }),
                data,
                {
                    headers: {
                        "Content-Type": "multipart/form-data",
                    },
                }
            )
            .then((res) => {
                isLoading.value = false;
                form.value = ref({});

                router.visit(
                    route(
                        "deliveries.detail.loading.index",
                        props.additional.id
                    )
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
            .finally(() => (isLoading.value = false)),
        1000
    );
};

const submit = async () => {
    props.data ? update() : create();
};

const fetchData = async () => {
    try {
        const response = await axios.get(
            route(
                "deliveries.detail.loading.loading-exist.getdata",
                props.additional.id
            )
        );
        isCreateWithCurrent.value = true;
        Object.assign(form.value, response.data.data);
    } catch (error) {
        console.error("Error fetching data:", error);
    }
};

const isUpdated = async () => {
    // if (props.additional.isUpdate) {
    form.value = Object.assign(form.value, props.data.data);

    updateAction.value = true;
    checkCarUnitEquipments.value = props.checkCarUniEquipments;
};

onMounted(async () => {
    props.data ? await isUpdated() : await fetchData();
});
</script>

<template>
    <DetailLayout
        :title="title"
        :additional="props.additional"
        :breadcrumb="breadcrumb"
    >
        <div class="px-6 py-3 border-b">
            <h2 class="text-xl font-bold text-slate-800">
                {{ props.data ? "Update Data" : "Tambah Data" }}
            </h2>
        </div>
        <div class="px-6 mt-5 space-y-6">
            <section>
                <div>
                    <div class="grid grid-cols-1 md:grid-cols-2 gap-3 my-2">
                        <VInput
                            placeholder="Masukan Nomor SJKB"
                            label="Nomor SJKB"
                            :required="true"
                            v-model="form.travel_letter_number"
                            :errorMessage="formError.travel_letter_number"
                            @update:modelValue="
                                formError.travel_letter_number = ''
                            "
                        />

                        <VSelect
                            placeholder="Pilih PIC Koordinator"
                            :required="true"
                            v-model="form.pic_coordinator"
                            :options="additional.coordinators"
                            label="PIC Coordinator"
                            :errorMessage="formError.pic_coordinator"
                            @update:modelValue="formError.pic_coordinator = ''"
                        />

                        <div>
                            <label
                                class="block mb-1 text-sm font-medium text-slate-600"
                            >
                                Waktu Loading Masuk
                                <span class="text-rose-500">*</span>
                            </label>
                            <Datepicker
                                v-model="form.loading_in"
                                :clearable="false"
                                time-picker-inline
                                enable-time-picker
                                placeholder="Pilih Waktu"
                                :class="{
                                    date_error: formError.loading_in,
                                }"
                            />
                            <div
                                class="text-xs"
                                :class="[
                                    {
                                        'text-rose-500': formError.loading_in,
                                    },
                                ]"
                                v-if="formError.loading_in"
                            >
                                {{ formError.loading_in }}
                            </div>
                        </div>
                        <div>
                            <label
                                class="block mb-1 text-sm font-medium text-slate-600"
                            >
                                Waktu Loading Keluar
                                <span class="text-rose-500">*</span>
                            </label>
                            <Datepicker
                                v-model="form.loading_out"
                                time-picker-inline
                                enable-time-picker
                                :clearable="false"
                                placeholder="Pilih Waktu"
                                :class="{
                                    date_error: formError.loading_out,
                                }"
                            />
                            <div
                                class="text-xs"
                                :class="[
                                    {
                                        'text-rose-500': formError.loading_out,
                                    },
                                ]"
                                v-if="formError.loading_out"
                            >
                                {{ formError.loading_out }}
                            </div>
                        </div>

                        <VSelect
                            placeholder="Tujuan Unloading"
                            :required="true"
                            v-model="form.destination_unloading_id"
                            :options="deliveryPoolUnloading"
                            label="Tujuan Unloading"
                            :errorMessage="formError.destination_unloading_id"
                            @update:modelValue="
                                formError.destination_unloading_id = ''
                            "
                            :tooltip="true"
                        >
                            <template #tooltip>
                                <div class="text-xs text-white">
                                    Data pada dropdown merupakan tujuan sesuai
                                    unloading pada data rute
                                </div>
                            </template>
                        </VSelect>
                        <div>
                            <label
                                class="block mb-1 text-sm font-medium text-slate-600"
                            >
                                Estimasi Sampai Unloading
                                <span class="text-rose-500">*</span>
                            </label>
                            <Datepicker
                                v-model="form.estimation_to_unloading"
                                time-picker-inline
                                enable-time-picker
                                :clearable="false"
                                placeholder="Pilih Waktu"
                                :class="{
                                    date_error:
                                        formError.estimation_to_unloading,
                                }"
                            />
                            <div
                                class="text-xs"
                                :class="[
                                    {
                                        'text-rose-500':
                                            formError.estimation_to_unloading,
                                    },
                                ]"
                                v-if="formError.estimation_to_unloading"
                            >
                                {{ formError.estimation_to_unloading }}
                            </div>
                        </div>
                    </div>
                </div>
                <div class="flex flex-row items-center justify-between mt-10">
                    <h2 class="py-2 text-lg font-bold text-slate-800">
                        Car Unit
                    </h2>
                    <VButton
                        label="Tambah Unit"
                        type="primary"
                        @click="handleAddRow"
                        size="small"
                    />
                    <!-- </td> -->
                </div>

                <div
                    v-for="(data, index) in checkCarUnitEquipments"
                    :key="index"
                    :id="`unit-${index}`"
                >
                    <div class="p-5 mb-3 space-y-8 bg-slate-100">
                        <!-- Car Unit -->
                        <div class="flex flex-col gap-10 lg:flex-row">
                            <div class="flex flex-col gap-2 lg:w-1/2">
                                <h2 class="font-bold text-md text-slate-800">
                                    Unit - {{ index + 1 }}
                                </h2>
                                <VSelect
                                    label="Pilih Unit"
                                    placeholder="Pilih Unit"
                                    :required="true"
                                    v-model="
                                        checkCarUnitEquipments[index]
                                            .car_unit_id
                                    "
                                    :options="props.additional.carUnits"
                                    :clearable="false"
                                    :error-message="
                                        getErrorCheckCar('car_unit_id', index)
                                    "
                                />
                                <VSelect
                                    placeholder="Pilih Posisi"
                                    :required="true"
                                    v-model="
                                        checkCarUnitEquipments[index]
                                            .position_car
                                    "
                                    :options="posisi"
                                    :clearable="false"
                                    label="Pilih Posisi"
                                    :error-message="
                                        getErrorCheckCar('position_car', index)
                                    "
                                />
                            </div>
                            <div>
                                <h2 class="font-bold text-md text-slate-800">
                                    Kelengkapan Unit
                                </h2>
                                <div class="grid gap-5 mt-7 md:grid-cols-2">
                                    <div
                                        v-for="(equipment, outer) in props
                                            .additional.carUnitEquipments"
                                        :key="outer"
                                    >
                                        <VCheckbox
                                            :label="equipment.name"
                                            :id="index + equipment.field"
                                            v-model="
                                                checkCarUnitEquipments[index][
                                                    equipment.field
                                                ]
                                            "
                                            @update:modelValue="
                                                checkCarUnitEquipments[index][
                                                    equipment.field
                                                ] = $event
                                            "
                                        />
                                    </div>
                                </div>
                            </div>
                        </div>

                        <!-- Car Unit Cek Side Position Condition -->
                        <div class="flex flex-col gap-5">
                            <div class="flex flex-col gap-2 lg:w-1/2">
                                <h2 class="font-bold text-md text-slate-800">
                                    Cek Kondisi Unit
                                </h2>
                                <small class="text-yellow-500">
                                    (Pilih salah satu atau tidak, by default
                                    false)
                                </small>
                            </div>
                            <div
                                class="grid grid-cols-2 gap-5 lg:grid-cols-3 xl:grid-cols-5"
                            >
                                <div
                                    v-for="(
                                        checkCarUnit, indexCheckCarUnit
                                    ) in props.additional.carUnitCheck"
                                    :key="indexCheckCarUnit"
                                >
                                    <h3 class="mb-2 font-base">
                                        {{ checkCarUnit.name }}
                                    </h3>
                                    <div class="space-y-2">
                                        <VCheckbox
                                            v-for="(
                                                indicator, indexIndicator
                                            ) in checkCarUnit.indicators"
                                            :key="indexIndicator"
                                            :label="indicator.name"
                                            :id="
                                                index +
                                                indicator.field_name +
                                                checkCarUnit.field_name
                                            "
                                            v-model="
                                                checkCarUnitEquipments[index]
                                                    .cek_side[
                                                    checkCarUnit.field_name
                                                ][indicator.field_name]
                                            "
                                        />
                                    </div>
                                </div>
                            </div>

                            <div class="flex flex-col md:flex-row gap-4">
                                <VTextarea
                                    class="md:w-1/3"
                                    placeholder="Catatan"
                                    label="Catatan"
                                    :required="false"
                                    :rows="5"
                                    v-model="
                                        checkCarUnitEquipments[index]
                                            .cek_side_note
                                    "
                                    :errorMessage="
                                        getErrorCheckCar('cek_side_note', index)
                                    "
                                />
                                <div>
                                    <VUpload
                                        class="mb-2"
                                        label="Foto Catatan"
                                        v-model="
                                            checkCarUnitEquipments[index]
                                                .cek_side_image_note_1
                                        "
                                        :errorMessage="
                                            getErrorCheckCar(
                                                'cek_side_image_note_1',
                                                index
                                            )
                                        "
                                        :previewImage="
                                            props.data
                                                ? props.checkCarUniEquipments[
                                                      index
                                                  ]
                                                      ?.cek_side_image_note_1_preview
                                                : ''
                                        "
                                        @update:modelValue="
                                            checkCarUnitEquipments[index][
                                                'cek_side_image_note_1'
                                            ] = $event
                                        "
                                    />
                                    <VUpload
                                        class="mb-2"
                                        label="Foto Catatan 2"
                                        v-model="
                                            checkCarUnitEquipments[index]
                                                .cek_side_image_note_2
                                        "
                                        :previewImage="
                                            props.data
                                                ? props?.checkCarUniEquipments[
                                                      index
                                                  ]
                                                      ?.cek_side_image_note_2_preview
                                                : ''
                                        "
                                        :errorMessage="
                                            getErrorCheckCar(
                                                'cek_side_image_note_2',
                                                index
                                            )
                                        "
                                        @update:modelValue="
                                            checkCarUnitEquipments[index][
                                                'cek_side_image_note_2'
                                            ] = $event
                                        "
                                    />
                                </div>
                            </div>
                        </div>

                        <div class="mt-10 text-end">
                            <VButton
                                label="Hapus"
                                type="danger"
                                @click="handleDeleteRow(index)"
                                size="small"
                            />
                        </div>
                    </div>
                </div>
                <div class="flex flex-row items-center justify-end">
                    <VButton
                        label="Tambah Unit"
                        type="primary"
                        @click="handleAddRow"
                        size="small"
                    />
                </div>

                <div class="mt-10 mb-5 text-end">
                    <VButton
                        :is-loading="isLoading"
                        label="Simpan Data Loading"
                        type="primary"
                        @click="submit"
                    />
                </div>
            </section>
        </div>
    </DetailLayout>
</template>
<style>
.dp__select {
    color: #4f8cf6 !important;
}

.date_error {
    --dp-border-color: #dc3545 !important;
}
</style>
