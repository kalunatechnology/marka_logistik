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
import { any, object, string } from "vue-types";
import { Link } from "@inertiajs/vue3";
import AppLayout from "@/layouts/apps.vue";
import VAlert from "@/components/VAlert/index.vue";
import VRadio from "@/components/VRadio/index.vue";
import VButton from "@/components/VButton/index.vue";
import VCheckbox from "@/components/VCheckbox/index.vue";
import VBack from "@/components/src/icons/VBack.vue";
import DetailLayout from "./../../DetailLayout.vue";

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
        name: "Pengecekan SOP (Loading)",
        active: true,
    },
];

const valueRadio = ref([
    {
        label: "OK",
        value: true,
    },
    {
        label: "NG",
        value: false,
    },
]);

const alertData = reactive({
    headerLabel: "",
    contentLabel: "",
    closeLabel: "",
    submitLabel: "",
});
const openAlert = ref(false);

const props = defineProps({
    title: string(),
    id: any(),
    isEdit: any(),
    additional: object(),
});

const isLoading = ref(false);
const formError = ref({});
const form = ref(props.additional.data);

const handleForm = (k, value, type) => {
    const key = k;
    form.value[type] = {
        ...form.value[type],
        [key]: {
            answer: value,
        },
    };
};

const onSelectFalseAnswer = (parent, k, value, type) => {
    const key = k;

    form.value[type][parent] = {
        ...form.value[type][parent],
        answerFalse: {
            ...form.value[type][parent]?.answerFalse,
            [key]: value,
        },
    };
};

const create = async () => {
    isLoading.value = true;
    axios
        .post(
            route("deliveries.detail.sop-check-unloading.unloading.store", {
                delivery_id: props.additional.id,
                loading_detail_id: props.additional.loading_detail.id,
            }),
            form.value
        )
        .then((res) => {
            notify(
                {
                    type: "success",
                    group: "top",
                    text: res.data.meta.message,
                },
                2500
            );
            window.location.href = route(
                "deliveries.detail.sop-check-unloading.index",
                {
                    delivery_id: props.additional.id,
                }
            );
        })
        .catch((res) => {
            // Handle validation errors
            console.log("Error", res);

            if (!res.response?.data) {
                notify(
                    {
                        type: "error",
                        group: "top",
                        text: "Terjadi kesalahan, silahkan refresh halaman",
                    },
                    2500
                );
                return;
            }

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

const update = async () => {
    isLoading.value = true;
    const id = props.additional.data.id;
    axios
        .put(
            route("deliveries.detail.sop-check-unloading.unloading.update", {
                delivery_id: props.additional.id,
                loading_detail_id: props.additional.loading_detail.id,
                delivery_check_sop_id: id,
            }),
            form.value
        )
        .then((res) => {
            notify(
                {
                    type: "success",
                    group: "top",
                    text: res.data.meta.message,
                },
                2500
            );
            window.location.href = route(
                "deliveries.detail.sop-check-unloading.index",
                {
                    delivery_id: props.additional.id,
                }
            );
        })
        .catch((res) => {
            // Handle validation errors
            console.log("Error", res);

            if (!res.response?.data) {
                notify(
                    {
                        type: "error",
                        group: "top",
                        text: "Terjadi kesalahan, silahkan refresh halaman",
                    },
                    2500
                );
                return;
            }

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

const submit = () => {
    props.isEdit ? update() : create();
};

onMounted(async () => {
    const detail = props.additional.data;

    form.value = detail;
});
</script>

<template>
    <DetailLayout
        :title="title"
        :additional="props.additional"
        :breadcrumb="breadcrumb"
    >
        <!-- Panel Header -->
        <div class="flex items-center gap-1 px-6 py-3 border-b">
            <Link
                :href="
                    route(
                        'deliveries.detail.sop-check-unloading.index',
                        additional.id
                    )
                "
                class="cursor-pointer"
            >
                <VBack width="33" height="33" @mouseover="true" />
            </Link>
            <h2 class="text-xl font-bold text-slate-800">
                Pengecekan SOP Driver & Asisten (Unloading #{{
                    additional.loading_detail.travel_letter_number
                }})
            </h2>
        </div>

        <div class="p-6 space-y-6">
            <div class="grid gap-3 md:grid-cols-1 lg:grid-cols-2">
                <div>
                    <h3 class="font-semibold">
                        Driver : {{ additional.delivery.data.driver_name }}
                    </h3>

                    <div class="mt-5 space-y-5">
                        <div
                            v-for="(
                                data, index
                            ) in additional.sopQuestionDriver"
                            :key="index"
                        >
                            <VRadio
                                behavior="horizontal"
                                :options="valueRadio"
                                :label="`${index + 1}.
                            ${data.name}`"
                                :name="'driver_' + data.field_name"
                                :selected="
                                    form.driver?.[data.field_name]?.answer
                                "
                                paramSelected="selected"
                                @update:modelValue="
                                    handleForm(
                                        data.field_name,
                                        $event,
                                        'driver'
                                    )
                                "
                            />

                            <div
                                v-if="
                                    formError[
                                        'driver.' + data.field_name + '.answer'
                                    ]
                                "
                                class="text-sm text-red-500"
                            >
                                {{
                                    formError[
                                        "driver." + data.field_name + ".answer"
                                    ]
                                }}
                            </div>
                            <div
                                v-if="
                                    data.field_name in form?.driver &&
                                    !form.driver[data.field_name].answer
                                "
                                class="mt-2 space-y-2"
                            >
                                <div
                                    v-for="(
                                        answerFalse, indexA
                                    ) in data.answerFalse"
                                    :key="indexA"
                                >
                                    <VCheckbox
                                        :label="answerFalse.name"
                                        :id="
                                            'driver_' +
                                            data.field_name +
                                            answerFalse.field_name
                                        "
                                        paramSelected="selected"
                                        :selected="
                                            form.driver?.[data.field_name]
                                                ?.answerFalse?.[
                                                answerFalse.field_name
                                            ]
                                                ? true
                                                : false
                                        "
                                        @update:modelValue="
                                            onSelectFalseAnswer(
                                                data.field_name,
                                                answerFalse.field_name,
                                                $event,
                                                'driver'
                                            )
                                        "
                                    />
                                </div>
                            </div>
                            <div
                                v-if="
                                    formError[
                                        'driver.' +
                                            data.field_name +
                                            '.answerFalse'
                                    ]
                                "
                                class="text-sm text-red-500"
                            >
                                {{
                                    formError[
                                        "driver." +
                                            data.field_name +
                                            ".answerFalse"
                                    ]
                                }}
                            </div>
                        </div>
                    </div>
                </div>
                <div>
                    <h3 class="font-semibold">
                        Asisten :
                        {{ additional.delivery.data.assistant_driver_name }}
                    </h3>

                    <div class="mt-5 space-y-5">
                        <div
                            v-for="(
                                data, index
                            ) in additional.sopQuestionAssistant"
                            :key="index"
                        >
                            <VRadio
                                behavior="horizontal"
                                :options="valueRadio"
                                :label="`${index + 1}.
                            ${data.name}`"
                                :name="'assistant_' + data.field_name"
                                :selected="
                                    form.assistant?.[data.field_name]?.answer
                                "
                                paramSelected="selected"
                                @update:modelValue="
                                    handleForm(
                                        data.field_name,
                                        $event,
                                        'assistant'
                                    )
                                "
                            />

                            <div
                                v-if="
                                    formError[
                                        'assistant.' +
                                            data.field_name +
                                            '.answer'
                                    ]
                                "
                                class="text-sm text-red-500"
                            >
                                {{
                                    formError[
                                        "assistant." +
                                            data.field_name +
                                            ".answer"
                                    ]
                                }}
                            </div>
                            <div
                                v-if="
                                    data.field_name in form?.assistant &&
                                    !form.assistant[data.field_name].answer
                                "
                                class="mt-2 space-y-2"
                            >
                                <div
                                    v-for="(
                                        answerFalse, indexA
                                    ) in data.answerFalse"
                                    :key="indexA"
                                >
                                    <VCheckbox
                                        :label="answerFalse.name"
                                        :id="
                                            'assistant_' +
                                            data.field_name +
                                            answerFalse.field_name
                                        "
                                        paramSelected="selected"
                                        :selected="
                                            form.assistant?.[data.field_name]
                                                ?.answerFalse?.[
                                                answerFalse.field_name
                                            ]
                                                ? true
                                                : false
                                        "
                                        @update:modelValue="
                                            onSelectFalseAnswer(
                                                data.field_name,
                                                answerFalse.field_name,
                                                $event,
                                                'assistant'
                                            )
                                        "
                                    />
                                </div>
                            </div>
                            <div
                                v-if="
                                    formError[
                                        'driver.' +
                                            data.field_name +
                                            '.answerFalse'
                                    ]
                                "
                                class="text-sm text-red-500"
                            >
                                {{
                                    formError[
                                        "driver." +
                                            data.field_name +
                                            ".answerFalse"
                                    ]
                                }}
                            </div>
                        </div>
                    </div>
                </div>
            </div>
            <div class="p-5 footer">
                <div class="flex flex-col justify-end space-y-5">
                    <div class="flex flex-wrap justify-end space-x-2">
                        <VButton
                            :is-loading="isLoading"
                            :label="isEdit ? 'Ubah' : 'Simpan'"
                            type="primary"
                            @click="submit"
                        />
                    </div>
                </div>
            </div>
        </div>
    </DetailLayout>
</template>
