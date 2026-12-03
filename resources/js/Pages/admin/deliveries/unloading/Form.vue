<script>
export default {
    layout: AppLayout,
};
</script>
<script setup>
import axios from "axios";
import dayjs from "dayjs";
import { notify } from "notiwind";
import { reactive, ref, onMounted } from "vue";
import debounce from "@/composables/debounce";
import { router } from "@inertiajs/vue3";
import { integer, object, string } from "vue-types";
import { Head } from "@inertiajs/vue3";
import AppLayout from "@/layouts/apps.vue";
import VBreadcrumb from "@/components/VBreadcrumb/index.vue";
import VButton from "@/components/VButton/Index.vue";
import VInput from "@/components/VInput/Index.vue";
import VSidebarDetailDelivery from "@/components/VSidebarDetailDelivery/index.vue";
import VSelect from "@/components/VSelect/index.vue";
import VUpload from "@/components/VUpload/index.vue";
import VCheckbox from "@/components/VCheckbox/index.vue";
import VTextarea from "@/components/VTextarea/index.vue";
import DetailLayout from "./../DetailLayout.vue";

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
        name: "Unloading",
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

const checkCarUnitEquipments = ref([]);

const create = () => {
    const data = {
        loading_detail_id: props.additional.loading_detail.id,
        travel_letter_number:
            props.additional.loading_detail.travel_letter_number,
        pic_coordinator: form.value.pic_coordinator,
        unloading_in:
            form.value.unloading_in &&
            dayjs(form.value.unloading_in).format("YYYY-MM-DD HH:mm:ss"),
        unloading_out:
            form.value.unloading_out &&
            dayjs(form.value.unloading_out).format("YYYY-MM-DD HH:mm:ss"),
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
                route("deliveries.detail.unloading.store", props.additional.id),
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
                        "deliveries.detail.unloading.index",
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
    // no use
    const data = {
        travel_letter_number: form.value.travel_letter_number,
        pic_coordinator: form.value.pic_coordinator,
        loading_in:
            form.value.loading_in &&
            dayjs(form.value.loading_in).format("YYYY-MM-DD HH:mm:ss"),
        loading_out:
            form.value.loading_out &&
            dayjs(form.value.loading_out).format("YYYY-MM-DD HH:mm:ss"),
        checkCarUnitEquipments: checkCarUnitEquipments.value,
    };

    isLoading.value = true;
    debounce(
        axios
            .post(
                route("deliveries.detail.loading.update", {
                    id: props.additional.id,
                    ld_id: props.additional.ld_id,
                }),
                data
            )
            .then((res) => {
                isLoading.value = false;
                form.value = ref({});

                checkCarUnitEquipments.value = ref([
                    {
                        car_unit_id: null,
                        position_car: "",
                        ...props.additional.carUnitEquipments.reduce(
                            (acc, equipment) => {
                                acc[equipment.field] = false;
                                return acc;
                            },
                            {}
                        ),
                        cek_side: props.additional.carUnitCheck?.reduce(
                            (scc, cekSide) => {
                                scc[cekSide.field_name] =
                                    cekSide.indicators.reduce(
                                        (acc, indicator) => {
                                            acc[indicator.field_name] = false;
                                            return acc;
                                        },
                                        {}
                                    );
                                return scc;
                            },
                            {}
                        ),
                    },
                ]);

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

const isUpdated = async () => {
    // if (props.additional.isUpdate) {
    form.value = Object.assign(form.value, props.data.data);

    updateAction.value = true;
    checkCarUnitEquipments.value = props.checkCarUniEquipments;
};

const getErrorCheckCar = (property, index) => {
    return formError.value["checkCarUnitEquipments." + index + "." + property];
};

onMounted(async () => {
    if (props.data) {
        await isUpdated();
    } else {
        //loop props.additional.car_units and add to checkCarUnitEquipments
        props.additional.car_units.forEach((carUnit) => {
            checkCarUnitEquipments.value.push({
                car_unit_id: carUnit.id,
                position_car: carUnit.unit_position,
                car_name: carUnit.car.name,
                car_type: carUnit.car_type.type,
                car_color: carUnit.car_color.color,
                ...props.additional.carUnitEquipments.reduce(
                    (acc, equipment) => {
                        acc[equipment.field] = false;
                        return acc;
                    },
                    {}
                ),
                cek_side_note: "",
                cek_side_image_note_1: "",
                cek_side_image_note_2: "",
                cek_side: props.additional.carUnitCheck?.reduce(
                    (scc, cekSide) => {
                        scc[cekSide.field_name] = cekSide.indicators.reduce(
                            (acc, indicator) => {
                                acc[indicator.field_name] = false;
                                return acc;
                            },
                            {}
                        );
                        return scc;
                    },
                    {}
                ),
            });
        });
    }
});
</script>

<template>
    <DetailLayout
        :title="title"
        :additional="props.additional"
        :breadcrumb="breadcrumb"
    >
        <div class="border-b px-6 py-3">
            <h2 class="text-xl font-bold text-slate-800">
                {{
                    props.data
                        ? "Update Unloading Data"
                        : "Unloading Pengiriman"
                }}
            </h2>
        </div>
        <div class="mt-5 px-6 space-y-6">
            <section>
                <div>
                    <div class="grid grid-cols-1 md:grid-cols-2 gap-3 my-2">
                        <VInput
                            label="Nomor SJKB"
                            v-model="
                                additional.loading_detail.travel_letter_number
                            "
                            disabled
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
                                Waktu Unloading Masuk
                                <span class="text-rose-500">*</span>
                            </label>
                            <Datepicker
                                v-model="form.unloading_in"
                                :clearable="false"
                                time-picker-inline
                                enable-time-picker
                                placeholder="Waktu Unloading Masuk"
                                :class="{
                                    date_error: formError.unloading_in,
                                }"
                            />
                            <div
                                class="text-xs"
                                :class="[
                                    {
                                        'text-rose-500': formError.unloading_in,
                                    },
                                ]"
                                v-if="formError.unloading_in"
                            >
                                {{ formError.unloading_in }}
                            </div>
                        </div>
                        <div>
                            <label
                                class="block mb-1 text-sm font-medium text-slate-600"
                            >
                                Waktu Unloading Keluar
                                <span class="text-rose-500">*</span>
                            </label>
                            <Datepicker
                                v-model="form.unloading_out"
                                time-picker-inline
                                enable-time-picker
                                :clearable="false"
                                placeholder="Waktu Unloading Keluar"
                                :class="{
                                    date_error: formError.unloading_out,
                                }"
                            />
                            <div
                                class="text-xs"
                                :class="[
                                    {
                                        'text-rose-500':
                                            formError.unloading_out,
                                    },
                                ]"
                                v-if="formError.unloading_out"
                            >
                                {{ formError.unloading_out }}
                            </div>
                        </div>
                    </div>
                </div>
                <div class="mt-10 flex flex-row justify-between items-center">
                    <h2 class="py-2 text-lg font-bold text-slate-800">
                        Unit Pengiriman
                    </h2>
                </div>

                <div
                    v-for="(data, index) in checkCarUnitEquipments"
                    :key="index"
                >
                    <div class="mb-3 p-5 bg-slate-100 space-y-8">
                        <!-- Car Unit -->
                        <div class="flex flex-col lg:flex-row gap-10">
                            <div class="flex flex-col lg:w-1/2 gap-2">
                                <h2 class="font-bold text-md text-slate-800">
                                    Unit Position
                                    {{
                                        checkCarUnitEquipments[index]
                                            .position_car
                                    }}
                                </h2>

                                <div class="space-y-3 mt-5">
                                    <p>
                                        Nama Unit :
                                        {{
                                            props.additional.car_units[index]
                                                .car.name
                                        }}
                                    </p>
                                    <p>
                                        Tipe Unit :
                                        {{
                                            props.additional.car_units[index]
                                                .car_type.type ?? "-"
                                        }}
                                    </p>
                                    <p>
                                        Warna Unit :
                                        {{
                                            props.additional.car_units[index]
                                                .car_color.color ?? "-"
                                        }}
                                    </p>
                                </div>
                            </div>
                            <div>
                                <h2 class="font-bold text-md text-slate-800">
                                    Kelengkapan Unit
                                </h2>
                                <div class="mt-7 grid md:grid-cols-2 gap-5">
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
                            <div class="flex flex-col lg:w-1/2 gap-2">
                                <h2 class="font-bold text-md text-slate-800">
                                    Cek Kondisi Unit
                                </h2>
                                <small class="text-yellow-500">
                                    (Pilih salah satu atau tidak, by default
                                    false)
                                </small>
                            </div>
                            <div
                                class="grid gap-5 grid-cols-2 lg:grid-cols-3 xl:grid-cols-5"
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
                    </div>
                </div>

                <div class="mt-10 mb-5 text-end">
                    <VButton
                        :is-loading="isLoading"
                        label="Simpan Data Unloading"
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
