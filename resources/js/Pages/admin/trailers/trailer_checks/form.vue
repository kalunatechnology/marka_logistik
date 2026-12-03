<script>
export default {
    layout: AppLayout,
};
</script>
<script setup>
import dayjs from "dayjs";
import axios from "axios";
import { notify } from "notiwind";
import { object, string } from "vue-types";
import { Head, Link } from "@inertiajs/vue3";
import { ref, onMounted, reactive, computed } from "vue";
import AppLayout from "@/layouts/apps.vue";
import VBack from "@/components/src/icons/VBack.vue";
import VButton from "@/components/VButton/Index.vue";
import VInput from "@/components/VInput/Index.vue";
import VUpload from "@/components/VUpload/index.vue";
import VSelect from "@/components/VSelect/index.vue";
import VBreadcrumb from "@/components/VBreadcrumb/index.vue";
import debounce from "@/composables/debounce";
import { router } from "@inertiajs/vue3";
import VRadio from "@/components/VRadio/Index.vue";

const props = defineProps({
    title: string(),
    data: object(),
    additional: object().def({}),
});

const query = ref([]);
const trailers = ref([]);
const answers = ref([]);

const isLoading = ref(false);
const isUpdateForm = ref(false);
const formError = ref({});
const form = ref({});

const breadcrumb = [
    {
        name: "Dashboard",
        active: false,
        to: route("dashboard.index"),
    },
    {
        name: "Manajemen Armada",
        active: false,
    },
    {
        name: "Cek Armada",
        active: false,
        to: route("trailers.check.index"),
    },
    {
        name: props.data ? "Ubah Pengecekan Armada" : "Pengecekan Armada",
        active: true,
    },
];

const handleCancel = () => {
    router.visit(route("trailers.check.index"));
};

const submit = () => {
    const url = props.data
        ? route("trailers.check.update", props.data.data.id)
        : route("trailers.check.create.data");

    isLoading.value = true;

    const fd = new FormData();

    Object.keys(answers.value).forEach((key) => {
        // remove image_url
        if (answers.value[key]?.image_url) {
            delete answers.value[key].image_url;
        }

        if (answers.value[key]?.image) {
            fd.append(
                key + "[image]",
                answers.value[key].image,
                answers.value[key].image.name
            );
        }
        if (answers.value[key].note) {
            fd.append(key + "[note]", answers.value[key].note);
        }
        Object.keys(answers.value[key]).forEach((questionKey) => {
            if (questionKey === "image_url") return;

            // remove image_url
            if (answers.value[key][questionKey]?.image_url) {
                delete answers.value[key][questionKey].image_url;
            }

            if (questionKey !== "image" && questionKey !== "note") {
                if (answers.value[key][questionKey]?.image) {
                    fd.append(
                        key + "[" + questionKey + "][image]",
                        answers.value[key][questionKey].image,
                        answers.value[key][questionKey].image.name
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
    fd.append("trailer_id", form.value.trailer_id);
    fd.append("status", parseInt(form.value.status));

    axios
        .post(url, fd)
        .then((res) => {
            form.value = ref({});

            router.visit(route("trailers.check.index"));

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

const uploadImageNote = (file, index) => {
    answers.value[index] = {
        ...answers.value[index],
        image: file,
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

const uploadImage = (file, index, question_index) => {
    answers.value[index] = {
        ...answers.value[index],
        [question_index]: {
            ...answers.value[index]?.[question_index],
            image: file,
        },
    };
};

const shouldShowUpload = (trailerIndex, questionIndex) => {
    // JANGAN DIUBAH-UBAH

    const answer = answers.value[trailerIndex]?.[questionIndex]?.answer;
    // if answer unndefine return ''
    if (!answer) return "";
    return !(answer && answer.value);
};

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

const isUpdated = async () => {
    if (props.data) {
        form.value = Object.assign(form.value, props.data.data);
        isUpdateForm.value = true;
        trailers.value = props.data.data.title_questions;

        trailers.value.map((trailer) => {
            answers.value[trailer.field_name] = {
                note: trailer.note,
                image_url: trailer.image_url,
            };
            trailer.questions.map((question) => {
                answers.value[trailer.field_name][question.field_name] = {
                    answer: question.answer,
                    image_url: question.image_url,
                };
            });
        });
    } else {
        fetchData();
    }
};

onMounted(async () => {
    await isUpdated();
});
</script>

<template>
    <Head :title="props.title" />
    <VBreadcrumb :routes="breadcrumb" />
    <div class="flex items-center justify-between mb-4 sm:mb-6">
        <div class="flex items-center justify-start space-x-2">
            <Link :href="route('trailers.check.index')" class="cursor-pointer">
                <VBack width="33" height="33" @mouseover="true" />
            </Link>
            <h1 class="text-2xl font-bold md:text-3xl text-slate-800">
                {{
                    props.data ? "Ubah Pengecekan Armada" : "Pengecekan Armada"
                }}
            </h1>
        </div>
    </div>
    <div
        class="bg-white border rounded-sm shadow-lg border-slate-200 min-h-[40vh] sm:min-h-[50vh]"
    >
        <div class="px-5 py-4 content">
            <div class="mb-3">
                <h1 class="text-lg font-semibold">Pilih Armada</h1>
            </div>
            <VSelect
                placeholder="Pilih Armada"
                :required="true"
                v-model="form.trailer_id"
                :options="additional.trailer_list"
                label="Pilih Armada"
                :errorMessage="formError.trailer_id"
                @update:modelValue="formError.trailer_id = ''"
            />

            <small class="text-xs text-orange-300">
                *) Hanya armada yang sedang tidak dalam perjalanan
            </small>
        </div>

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
                                    ]?.image_url
                                "
                                :required="
                                    shouldShowUpload(
                                        trailer.field_name,
                                        question.field_name
                                    )
                                "
                                :errorMessage="
                                    formError[
                                        `${trailer.field_name}.${question.field_name}.image`
                                    ]
                                "
                                @update:modelValue="
                                    uploadImage(
                                        $event,
                                        trailer.field_name,
                                        question.field_name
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
                        :errorMessage="formError[`${trailer.field_name}.note`]"
                        @update:modelValue="
                            insertNote($event, trailer.field_name)
                        "
                    />
                    <VUpload
                        class="mb-3"
                        label="Foto Kerusakan"
                        :modelValue="answers[trailer.field_name]?.image"
                        :errorMessage="formError[`${trailer.field_name}.note`]"
                        :previewImage="answers[trailer.field_name]?.image_url"
                        @update:modelValue="
                            uploadImageNote($event, trailer.field_name)
                        "
                    />
                </div>
            </div>
        </div>

        <div class="p-5 footer">
            <div class="flex flex-col justify-end space-y-5">
                <div class="flex flex-wrap justify-end space-x-2">
                    <VSelect
                        class="w-52"
                        placeholder="Pilih Status"
                        :required="true"
                        v-model="form.status"
                        :options="{ '1': 'GOOD', '0': 'NOT GOOD' }"
                        label=" Pilih Status"
                        :errorMessage="formError.status"
                        @update:modelValue="formError.status = ''"
                    />
                </div>
                <div class="flex flex-wrap justify-end space-x-2">
                    <VButton
                        label="Batal"
                        type="default"
                        @click="handleCancel"
                    />
                    <VButton
                        :is-loading="isLoading"
                        :label="props.data ? 'Ubah' : 'Tambah'"
                        type="primary"
                        @click="submit"
                    />
                </div>
            </div>
        </div>
    </div>
</template>
