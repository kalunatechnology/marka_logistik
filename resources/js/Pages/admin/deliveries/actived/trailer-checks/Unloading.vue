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
import { Head, Link } from "@inertiajs/vue3";
import AppLayout from "@/layouts/apps.vue";
import VBreadcrumb from "@/components/VBreadcrumb/index.vue";
import VAlert from "@/components/VAlert/index.vue";
import VSidebarDetailDelivery from "@/components/VSidebarDetailDelivery/index.vue";
import VRadio from "@/components/VRadio/index.vue";
import VInput from "@/components/VInput/index.vue";
import VUpload from "@/components/VUpload/index.vue";
import VButton from "@/components/VButton/index.vue";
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
        name: "Pengecekan Armada (Unloading)",
        active: true,
    },
];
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
    additional: object(),
});

const trailers = ref([]);
const answers = ref([]);
const isLoading = ref(false);
const formError = ref({});
const form = ref({});

const fetchData = async () => {
    try {
        const response = await axios.get(
            route("trailers.check.get-question-data")
        );
        trailers.value = response.data.data;
    } catch (error) {
        console.error("Error fetching data:", error);
    }
};

const shouldShowUpload = (trailerIndex, questionIndex) => {
    // JANGAN DIUBAH-UBAH

    const answer = answers.value[trailerIndex]?.[questionIndex]?.answer;
    // if answer unndefine return ''
    if (!answer) return "";
    return !(answer && answer.value);
};

const uploadImageNote = (file, index, key) => {
    answers.value[index] = {
        ...answers.value[index],
        [key]: file,
    };
};

const insertNote = (value, index) => {
    answers.value[index] = {
        ...answers.value[index],
        note: value,
    };
};

const selectAnswer = (value, index, question_index) => {
    answers.value[index] = {
        ...answers.value[index],
        [question_index]: {
            answer: value,
        },
    };
};

const uploadImage = (file, index, question_index, key) => {
    answers.value[index] = {
        ...answers.value[index],
        [question_index]: {
            ...answers.value[index]?.[question_index],
            [key]: file,
        },
    };
};

const submit = () => {
    const url = route("deliveries.detail.trailer-check.unloading.store", {
        delivery_id: props.additional.id,
        loading_detail_id: props.additional.loading_detail.id,
    });

    isLoading.value = true;

    const fd = new FormData();

    Object.keys(answers.value).forEach((key) => {
        // remove image_url
        if (answers.value[key]?.image_1_url) {
            delete answers.value[key].image_1_url;
        }
        if (answers.value[key]?.image_2_url) {
            delete answers.value[key].image_2_url;
        }

        if (answers.value[key]?.image_1) {
            fd.append(
                key + "[image_1]",
                answers.value[key].image_1,
                answers.value[key].image_1.name
            );
        }
        if (answers.value[key]?.image_2) {
            fd.append(
                key + "[image_2]",
                answers.value[key].image_2,
                answers.value[key].image_2.name
            );
        }
        if (answers.value[key].note) {
            fd.append(key + "[note]", answers.value[key].note);
        }

        Object.keys(answers.value[key]).forEach((questionKey) => {
            if (questionKey === "image_1_url") return;
            if (questionKey === "image_2_url") return;

            // remove image_url
            if (answers.value[key][questionKey]?.image_1_url) {
                delete answers.value[key][questionKey].image_1_url;
            }
            if (answers.value[key][questionKey]?.image_2_url) {
                delete answers.value[key][questionKey].image_2_url;
            }

            if (
                questionKey !== "image_1" &&
                questionKey !== "image_2" &&
                questionKey !== "note"
            ) {
                if (answers.value[key][questionKey]?.image_1) {
                    fd.append(
                        key + "[" + questionKey + "][image_1]",
                        answers.value[key][questionKey].image_1,
                        answers.value[key][questionKey].image_1.name
                    );
                }
                if (answers.value[key][questionKey]?.image_2) {
                    fd.append(
                        key + "[" + questionKey + "][image_2]",
                        answers.value[key][questionKey].image_2,
                        answers.value[key][questionKey].image_2.name
                    );
                }

                fd.append(
                    key + "[" + questionKey + "][answer]",
                    answers.value[key][questionKey]?.answer?.id
                );
                fd.append(
                    key + "[" + questionKey + "][answer_value]",
                    answers.value[key][questionKey]?.answer?.value
                );
            }
        });
    });

    // form.trailer_id
    fd.append("delivery_id", props.additional.id);

    axios
        .post(url, fd)
        .then((res) => {
            form.value = ref({});

            router.visit(
                route("deliveries.detail.wac-monitor.trailer-check", {
                    id: props.additional.id,
                    delivery_trailer_check_id: res.data.data.id, // pool id
                })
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
            console.log("Error", res);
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

onMounted(async () => {
    await fetchData();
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
                Pengecekan Armada (Unloading #{{
                    additional.loading_detail.travel_letter_number
                }})
            </h2>
        </div>

        <div class="px-6 space-y-6">
            <div class="grid gap-3 md:grid-cols-1 lg:grid-cols-2">
                <div
                    v-for="(trailer, trailerIndex) in trailers"
                    :key="trailerIndex"
                >
                    <div class="px-5 py-4 content">
                        <div class="mb-3">
                            <h1 class="text-lg font-semibold">
                                {{ trailer.title }}
                            </h1>
                        </div>

                        <div class="md:w-full lg:w-[100%] mt-5 mb-3">
                            <div
                                class="mt-5"
                                v-for="(
                                    question, questionIndex
                                ) in trailer.questions"
                                :key="questionIndex"
                            >
                                <VRadio
                                    labelWeight="font-semibold"
                                    :label="question.question"
                                    :name="'question_' + question.id"
                                    :required="true"
                                    :modelValue="
                                        answers[trailer.field_name]?.[
                                            question.field_name
                                        ]?.answer
                                    "
                                    :errorMessage="
                                        formError[
                                            `${trailer.field_name}.${question.field_name}.answer`
                                        ]
                                    "
                                    :options="
                                        question.choices.map((choice) => ({
                                            value: choice,
                                            label: choice.text,
                                        }))
                                    "
                                    @update:modelValue="
                                        selectAnswer(
                                            $event,
                                            trailer.field_name,
                                            question.field_name
                                        )
                                    "
                                />
                                <VUpload
                                    v-if="
                                        shouldShowUpload(
                                            trailer.field_name,
                                            question.field_name
                                        )
                                    "
                                    class="mb-3 pl-7"
                                    label="Foto Kerusakan"
                                    :previewImage="
                                        answers[trailer.field_name]?.[
                                            question.field_name
                                        ]?.image_1_url
                                    "
                                    :required="
                                        shouldShowUpload(
                                            trailer.field_name,
                                            question.field_name
                                        )
                                    "
                                    :errorMessage="
                                        formError[
                                            `${trailer.field_name}.${question.field_name}.image_1`
                                        ]
                                    "
                                    @update:modelValue="
                                        uploadImage(
                                            $event,
                                            trailer.field_name,
                                            question.field_name,
                                            'image_1'
                                        )
                                    "
                                />
                                <VUpload
                                    v-if="
                                        shouldShowUpload(
                                            trailer.field_name,
                                            question.field_name
                                        )
                                    "
                                    class="mb-3 pl-7"
                                    label="Foto Kerusakan 2"
                                    :previewImage="
                                        answers[trailer.field_name]?.[
                                            question.field_name
                                        ]?.image_2_url
                                    "
                                    :errorMessage="
                                        formError[
                                            `${trailer.field_name}.${question.field_name}.image_2`
                                        ]
                                    "
                                    @update:modelValue="
                                        uploadImage(
                                            $event,
                                            trailer.field_name,
                                            question.field_name,
                                            'image_2'
                                        )
                                    "
                                />
                            </div>
                        </div>

                        <VInput
                            class="mb-3"
                            placeholder="Catatan Kerusakan"
                            label="Catatan Kerusakan"
                            :required="false"
                            :modelValue="answers[trailer.field_name]?.note"
                            :errorMessage="
                                formError[`${trailer.field_name}.note`]
                            "
                            @update:modelValue="
                                insertNote($event, trailer.field_name)
                            "
                        />
                        <VUpload
                            class="mb-3"
                            label="Foto Kerusakan"
                            :modelValue="answers[trailer.field_name]?.image_1"
                            :errorMessage="
                                formError[`${trailer.field_name}.note`]
                            "
                            :previewImage="
                                answers[trailer.field_name]?.image_1_url
                            "
                            @update:modelValue="
                                uploadImageNote(
                                    $event,
                                    trailer.field_name,
                                    'image_1'
                                )
                            "
                        />
                        <VUpload
                            class="mb-3"
                            label="Foto Kerusakan 2"
                            :modelValue="answers[trailer.field_name]?.image_2"
                            :errorMessage="
                                formError[`${trailer.field_name}.note`]
                            "
                            :previewImage="
                                answers[trailer.field_name]?.image_2_url
                            "
                            @update:modelValue="
                                uploadImageNote(
                                    $event,
                                    trailer.field_name,
                                    'image_2'
                                )
                            "
                        />
                    </div>
                </div>
            </div>
            <div class="p-5 footer">
                <div class="flex flex-col justify-end space-y-5">
                    <div class="flex flex-wrap justify-end space-x-2">
                        <VButton
                            :is-loading="isLoading"
                            :label="props.data ? 'Ubah' : 'Simpan'"
                            type="primary"
                            @click="submit"
                        />
                    </div>
                </div>
            </div>
        </div>
    </DetailLayout>
</template>
