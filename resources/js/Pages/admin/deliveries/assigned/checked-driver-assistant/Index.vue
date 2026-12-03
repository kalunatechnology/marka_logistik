<script>
export default {
    layout: AppLayout,
};
</script>
<script setup>
import axios from "axios";
import { notify } from "notiwind";
import { reactive, ref, onMounted } from "vue";
import { router } from "@inertiajs/vue3";
import { integer, object, string } from "vue-types";
import { Head } from "@inertiajs/vue3";
import debounce from "@/composables/debounce";
import AppLayout from "@/layouts/apps.vue";
import VBreadcrumb from "@/components/VBreadcrumb/index.vue";
import VSelect from "@/components/VSelect/index.vue";
import VLoading from "@/components/VLoading/index.vue";
import VSidebarDetailDelivery from "@/components/VSidebarDetailDelivery/index.vue";
import VButton from "@/components/VButton/Index.vue";
import VInput from "@/components/VInput/Index.vue";
import VTextarea from "@/components/VTextarea/index.vue";
import VRadio from "@/components/VRadio/Index.vue";
import VAlert from "@/components/VAlert/index.vue";
import DetailLayout from "./../../DetailLayout.vue";

const props = defineProps({
    title: string(),
    additional: object(),
});

const query = ref([]);
const isCheckedHealth = ref(false);
const isCheckedApd = ref(false);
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
        name: "Cek Driver & Asisten",
        active: true,
    },
];

const valueRadio = ref([
    {
        value: 1,
        label: "Good",
    },
    {
        value: 0,
        label: "Not Good",
    },
]);

const alertData = reactive({
    headerLabel: "",
    contentLabel: "",
    closeLabel: "",
    submitLabel: "",
    type: "",
});

const alertConfirm = (data) => {
    itemSelected.value = data;
    openAlert.value = true;
    alertData.headerLabel = "Persiapan pengiriman siap berangkat?";
    alertData.contentLabel =
        "Pastikan cek kesehatan dan APD driver & asisten sudah selesai dan baik.";
    alertData.closeLabel = "Kembali";
    alertData.submitLabel = "Berangkat";
    alertData.type = "warning";
};

const confirmHandler = async () => {
    await submitOnTheWay();
    openAlert.value = false;
};

const itemSelected = ref({});
const openAlert = ref(false);
const isLoading = ref(true);
const form = ref([]);
const formError = ref([]);
const stepForm = ref(1);

const closeAlert = () => {
    itemSelected.value = ref({});
    openAlert.value = false;
};

const getData = debounce(async (page) => {
    axios
        .get(
            route("deliveries.detail.check-driver-assistant.get-data", {
                id: props.additional.id,
            })
        )
        .then((res) => {
            query.value = res.data.data;
            formatedFormData(res.data.data);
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
}, 200);

const formatedFormData = (data) => {
    // reset form
    form.value = [];
    // loop data
    data.forEach((item) => {
        form.value.push({
            id: item.id,
            name: item.name,
            is_checked: item?.delivery_check,
            delivery_check_id: item?.delivery_check?.id,
            is_assistant: item?.is_assistant,
            temperature: item.delivery_check?.temperature,
            alcohol: item.delivery_check?.alcohol,
            blood_pressure_sistolik:
                item.delivery_check?.blood_pressure_sistolik,
            blood_pressure_diastolik:
                item.delivery_check?.blood_pressure_diastolik,
            status: item.delivery_check?.status_health,
            responsibility: item.delivery_check?.responsibility,
            note_health_check: item.delivery_check?.note_health_check,

            // apd
            is_check_apd: item.delivery_check?.status_apd,
            uniform: item.delivery_check?.uniform,
            glove: item.delivery_check?.glove,
            helm: item.delivery_check?.helm,
            shoes: item.delivery_check?.shoes,
            note_apd_check: item.delivery_check?.note_apd_check,
            status_apd: item.delivery_check?.status_apd,
        });
    });

    if (form.value[0].is_checked && form.value[1].is_checked) {
        isCheckedHealth.value = true;
    } else {
        isCheckedHealth.value = false;
    }

    if (form.value[0].status_apd && form.value[1].status_apd) {
        isCheckedApd.value = true;
    } else {
        isCheckedApd.value = false;
    }
};

/**
 * Index is the index of the form
 */
const submitHealthCheck = (index, is_checked) => {
    let body = {
        driver_id: form.value[index].id,
        is_assistant: form.value[index].is_assistant,
        temperature: form.value[index].temperature,
        alcohol: form.value[index].alcohol,
        blood_pressure_sistolik: form.value[index].blood_pressure_sistolik,
        blood_pressure_diastolik: form.value[index].blood_pressure_diastolik,
        responsibility: form.value[index].responsibility,
        note_health_check: form.value[index].note_health_check ?? null,
        status_health: form.value[index].status,
    };

    isLoading.value = true;

    let url = "";

    if (is_checked) {
        // Updated Data
        url = route(
            "deliveries.detail.check-driver-assistant.update.health-check",
            {
                id: props.additional.id,
                delivery_driver_check_id: form.value[index].delivery_check_id,
            }
        );
    } else {
        url = route(
            "deliveries.detail.check-driver-assistant.create.health-check",
            {
                id: props.additional.id,
            }
        );
    }

    axios
        .post(url, body)
        .then((res) => {
            // Inertia Reload Page
            getData(1);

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
            console.log("Error", res);
            // Handle validation errors
            const result = res.response.data;
            const metaError = res.response.data.meta?.error;
            if (result.hasOwnProperty("errors")) {
                formError.value = ref([]);
                Object.keys(result.errors).map((key) => {
                    formError.value = {
                        [index]: {
                            [key]: result.errors[key].toString(),
                        },
                    };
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

/**
 * Index is the index of the form
 */
const submitApdCheck = (index) => {
    let body = {
        driver_id: form.value[index].id,
        is_assistant: form.value[index].is_assistant,
        uniform: form.value[index].uniform,
        glove: form.value[index].glove,
        helm: form.value[index].helm,
        shoes: form.value[index].shoes,
        note_apd_check: form.value[index].note_apd_check ?? null,
        status_apd: form.value[index].status_apd,
    };

    isLoading.value = true;

    const url = route(
        "deliveries.detail.check-driver-assistant.update.apd-check",
        {
            id: props.additional.id,
            delivery_driver_check_id: form.value[index].delivery_check_id,
        }
    );

    axios
        .post(url, body)
        .then((res) => {
            // Inertia Reload Page
            getData(1);

            notify(
                {
                    type: res.data.meta.alert_type,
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
                formError.value = ref([]);
                Object.keys(result.errors).map((key) => {
                    formError.value = {
                        [index]: {
                            [key]: result.errors[key].toString(),
                        },
                    };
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

const submitOnTheWay = async () => {
    const url = route("deliveries.detail.otw", {
        id: props.additional.id,
    });

    axios
        .post(url)
        .then((res) => {
            notify(
                {
                    type: "success",
                    group: "top",
                    text: res.data.meta.message,
                },
                2500
            );
            router.visit(
                route("deliveries.detail.index", { id: props.additional.id })
            );
        })
        .catch((res) => {
            notify(
                {
                    type: "error",
                    group: "top",
                    text: res.response.data.meta.message,
                },
                2500
            );
        });
};

onMounted(() => {
    getData(1);
});
</script>

<template>
    <DetailLayout
        :title="title"
        :additional="props.additional"
        :breadcrumb="breadcrumb"
    >
        <!-- Panel Header -->
        <div class="border-b px-6 py-3">
            <h2 class="text-xl font-bold text-slate-800">
                Cek Kesehatan & APD Driver & Asisten
            </h2>
        </div>

        <div class="px-6 space-y-6 min-h-96">
            <section>
                <!-- Step Indicator -->
                <div class="p-4">
                    <div class="w-full max-w-md mx-auto">
                        <div class="relative">
                            <div
                                class="absolute left-0 top-1/2 -mt-[11px] w-1/2 h-0.5"
                                :class="{
                                    'bg-blue-500': stepForm === 1,
                                    'bg-emerald-400': stepForm === 2,
                                }"
                                aria-hidden="true"
                            ></div>
                            <div
                                class="absolute right-0 top-1/2 -mt-[11px] w-1/2 h-0.5"
                                :class="{
                                    'bg-slate-200': stepForm === 1,
                                    'bg-emerald-400': stepForm === 2,
                                }"
                                aria-hidden="true"
                            ></div>
                            <ul class="relative flex justify-between w-full">
                                <li>
                                    <div
                                        class="flex items-center justify-center w-6 h-6 text-xs font-semibold text-white rounded-full"
                                        :class="{
                                            'bg-blue-500': stepForm === 1,
                                            'bg-emerald-400': stepForm === 2,
                                        }"
                                    >
                                        1
                                    </div>
                                </li>
                                <li>
                                    <div
                                        class="flex items-center justify-center w-6 h-6 text-xs font-semibold text-white rounded-full"
                                        :class="{
                                            'bg-slate-300': stepForm === 1,
                                            'bg-emerald-400': stepForm === 2,
                                        }"
                                    >
                                        2
                                    </div>
                                </li>
                            </ul>
                            <ul class="relative flex justify-between w-full">
                                <li>
                                    <div
                                        class="text-xs font-semibold -ml-[35px] flex items-center justify-center"
                                        :class="{
                                            'text-blue-500': stepForm === 1,
                                            'text-emerald-400': stepForm === 2,
                                        }"
                                    >
                                        Cek Kesehatan
                                    </div>
                                </li>
                                <li>
                                    <div
                                        class="text-xs font-semibold -mr-3.5 flex items-center justify-center"
                                        :class="{
                                            'text-slate-300': stepForm === 1,
                                            'text-emerald-400': stepForm === 2,
                                        }"
                                    >
                                        Cek APD
                                    </div>
                                </li>
                            </ul>
                        </div>
                    </div>
                </div>

                <!-- Content -->
                <div v-if="stepForm === 1" class="p-6">
                    <div
                        class="mt-20 flex items-center justify-center"
                        v-if="isLoading"
                    >
                        <div><VLoading /> <span> Fetching data... </span></div>
                    </div>
                    <div v-else>
                        <div
                            v-for="(data, index) in form"
                            :key="index"
                            class="mb-5 p-4 bg-slate-50 rounded-lg"
                        >
                            <h3 class="text-lg font-semibold text-slate-800">
                                {{ data.is_assistant ? "Asisten" : "Driver" }}
                                -
                                {{ data.name }}
                            </h3>
                            <div
                                class="mt-3 grid grid-cols-2 gap-5 md:grid-cols-3 lg:grid-cols-4"
                            >
                                <div>
                                    <VInput
                                        placeholder="Temperatur Suhu"
                                        label="Temperatur Suhu"
                                        :required="true"
                                        v-model="form[index].temperature"
                                        :errorMessage="
                                            formError[index] &&
                                            formError[index].temperature
                                        "
                                        @update:modelValue="
                                            formError[index].temperature = ''
                                        "
                                        type="number"
                                    />
                                    <span class="text-xs text-yellow-500">
                                        Minimal 35 dan Maksimal 37, jika selain
                                        itu berarti
                                        <b>tidak normal</b>
                                    </span>
                                </div>
                                <div>
                                    <label
                                        class="block text-sm font-medium text-slate-600 mb-1"
                                    >
                                        Tekanan Darah
                                        <span class="text-rose-500">*</span>
                                    </label>
                                    <div class="w-full flex gap-1">
                                        <VInput
                                            placeholder="Atas"
                                            v-model="
                                                form[index]
                                                    .blood_pressure_sistolik
                                            "
                                            :errorMessage="
                                                formError[index] &&
                                                formError[index]
                                                    .blood_pressure_sistolik
                                            "
                                            @update:modelValue="
                                                formError[
                                                    index
                                                ].blood_pressure_sistolik = ''
                                            "
                                            type="number"
                                            class="w-1/2"
                                        />
                                        <span
                                            class="mb-1 self-end text-xl text-slate-500"
                                            >/</span
                                        >
                                        <VInput
                                            placeholder="Bawah"
                                            v-model="
                                                form[index]
                                                    .blood_pressure_diastolik
                                            "
                                            :errorMessage="
                                                formError[index] &&
                                                formError[index]
                                                    .blood_pressure_diastolik
                                            "
                                            @update:modelValue="
                                                formError[
                                                    index
                                                ].blood_pressure_diastolik = ''
                                            "
                                            type="number"
                                            class="w-1/2"
                                        />
                                    </div>
                                </div>
                                <VSelect
                                    placeholder="Pilih Kadar Alkohol"
                                    :required="true"
                                    v-model="form[index].alcohol"
                                    :options="{
                                        '0': 'GOOD',
                                        '1': 'NOT GOOD',
                                    }"
                                    label="Kadar Alkohol"
                                    :errorMessage="
                                        formError[index] &&
                                        formError[index].alcohol
                                    "
                                    @update:modelValue="
                                        formError[index].alcohol = ''
                                    "
                                />
                                <VInput
                                    label="Ready2Drive (Skala 1-10)"
                                    placeholder="Masukan Ready2Drive"
                                    type="number"
                                    v-model="form[index].responsibility"
                                    :required="true"
                                    :errorMessage="
                                        formError[index] &&
                                        formError[index].responsibility
                                    "
                                    @update:modelValue="
                                        formError[index].responsibility = ''
                                    "
                                    min="1"
                                    max="10"
                                />
                                <VTextarea
                                    placeholder="Catatan"
                                    label="Catatan"
                                    v-model="form[index].note_health_check"
                                    :rows="1"
                                    :errorMessage="
                                        formError[index] &&
                                        formError[index].note_health_check
                                    "
                                    @update:modelValue="
                                        formError[index].note_health_check = ''
                                    "
                                />
                                <VSelect
                                    placeholder="Pilih Status"
                                    :required="true"
                                    v-model="form[index].status"
                                    :options="{
                                        '1': 'GOOD',
                                        '0': 'NOT GOOD',
                                    }"
                                    label=" Pilih Status"
                                    :errorMessage="
                                        formError[index] &&
                                        formError[index].status
                                    "
                                    @update:modelValue="
                                        formError[index].status = ''
                                    "
                                />
                            </div>
                            <div class="flex justify-end">
                                <VButton
                                    :label="data.is_checked ? 'Ubah' : 'Simpan'"
                                    type="primary"
                                    @click="
                                        submitHealthCheck(
                                            index,
                                            data.is_checked
                                        )
                                    "
                                />
                            </div>
                        </div>
                        <div class="mt-8 flex flex-col items-end">
                            <VButton
                                label="Lanjut Cek APD"
                                type="primary"
                                :disabled="!isCheckedHealth"
                                @click="stepForm = 2"
                            />
                            <label class="text-xs text-slate-500 mt-2">
                                NB: Tombol lanjut hanya aktif jika cek kesehatan
                                telah selesai / good
                            </label>
                        </div>
                    </div>
                </div>
                <div v-if="stepForm === 2" class="p-6">
                    <div
                        class="mt-20 flex items-center justify-center"
                        v-if="isLoading"
                    >
                        <div><VLoading /> <span> Fetching data... </span></div>
                    </div>
                    <div v-else>
                        <div
                            v-for="(data, index) in form"
                            :key="index"
                            class="mb-5 p-4 bg-slate-50 rounded-lg"
                        >
                            <h3 class="text-lg font-semibold text-slate-800">
                                {{ data.is_assistant ? "Asisten" : "Driver" }}
                                -
                                {{ data.name }}
                            </h3>
                            <div
                                class="mt-3 grid grid-cols-2 gap-5 md:grid-cols-3 lg:grid-cols-4"
                            >
                                <VRadio
                                    label="Cek Seragam"
                                    v-model="form[index].uniform"
                                    :name="`cek-seragam-${index}`"
                                    :options="valueRadio"
                                    :errorMessage="
                                        formError[index] &&
                                        formError[index].uniform
                                    "
                                    @update:modelValue="
                                        formError[index].uniform = ''
                                    "
                                />
                                <VRadio
                                    label="Cek Sarung Tangan"
                                    v-model="form[index].glove"
                                    :name="`cek-sarung-tangan-${index}`"
                                    :options="valueRadio"
                                    :errorMessage="
                                        formError[index] &&
                                        formError[index].glove
                                    "
                                    @update:modelValue="
                                        formError[index].glove = ''
                                    "
                                />
                                <VRadio
                                    label="Cek Helm"
                                    v-model="form[index].helm"
                                    :name="`cek-helm-${index}`"
                                    :options="valueRadio"
                                    :errorMessage="
                                        formError[index] &&
                                        formError[index].helm
                                    "
                                    @update:modelValue="
                                        formError[index].helm = ''
                                    "
                                />
                                <VRadio
                                    label="Cek Sepatu"
                                    v-model="form[index].shoes"
                                    :name="`cek-sepatu-${index}`"
                                    :options="valueRadio"
                                    :errorMessage="
                                        formError[index] &&
                                        formError[index].shoes
                                    "
                                    @update:modelValue="
                                        formError[index].shoes = ''
                                    "
                                />
                                <VTextarea
                                    placeholder="Catatan"
                                    label="Catatan"
                                    v-model="form[index].note_apd_check"
                                    :rows="1"
                                    :errorMessage="
                                        formError[index] &&
                                        formError[index].note_apd_check
                                    "
                                    @update:modelValue="
                                        formError[index].note_apd_check = ''
                                    "
                                />
                                <VSelect
                                    placeholder="Pilih Status"
                                    :required="true"
                                    v-model="form[index].status_apd"
                                    :options="{
                                        '1': 'GOOD',
                                        '0': 'NOT GOOD',
                                    }"
                                    label=" Pilih Status"
                                    :errorMessage="
                                        formError[index] &&
                                        formError[index].status_apd
                                    "
                                    @update:modelValue="
                                        formError[index].status_apd = ''
                                    "
                                />
                            </div>
                            <div class="flex justify-end">
                                <VButton
                                    :label="
                                        data.is_check_apd == null
                                            ? 'Simpan'
                                            : 'Ubah'
                                    "
                                    type="primary"
                                    :is-loading="isLoading"
                                    @click="submitApdCheck(index)"
                                />
                            </div>
                        </div>
                        <div class="flex flex-col items-end">
                            <div class="flex gap-2">
                                <VButton
                                    label="Kembali"
                                    type="danger"
                                    @click="stepForm = 1"
                                />
                                <VButton
                                    label="Penugasan Siap Berangkat"
                                    type="primary"
                                    :disabled="!isCheckedApd"
                                    @click="alertConfirm"
                                />
                            </div>
                            <label class="text-xs text-slate-500 mt-2">
                                NB: Tombol lanjut hanya aktif jika cek
                                kesehatan/apd telah selesai / good
                            </label>
                        </div>
                    </div>
                </div>
            </section>
        </div>
    </DetailLayout>
    <VAlert
        :open-dialog="openAlert"
        @closeAlert="closeAlert"
        @submitAlert="confirmHandler"
        :type="alertData.type"
        :headerLabel="alertData.headerLabel"
        :content-label="alertData.contentLabel"
        :close-label="alertData.closeLabel"
        :submit-label="alertData.submitLabel"
    />
</template>
