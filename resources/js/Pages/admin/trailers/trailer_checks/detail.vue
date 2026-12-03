<script>
export default {
    layout: AppLayout,
};
</script>
<script setup>
import { object, string } from "vue-types";
import { Head, Link } from "@inertiajs/vue3";
import { ref, onMounted } from "vue";
import AppLayout from "@/layouts/apps.vue";
import VBack from "@/components/src/icons/VBack.vue";
import VBreadcrumb from "@/components/VBreadcrumb/index.vue";
import VBadge from "@/components/VBadge/index.vue";
import VButton from "@/components/VButton/index.vue";
import { router } from "@inertiajs/vue3";

const props = defineProps({
    title: string(),
    data: object(),
});

const trailers = ref([]);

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
        name: "Detail Pengecekan Armada",
        active: true,
    },
];

const initData = () => {
    if (props.data) {
        trailers.value = props.data.data.title_questions;
    }
};

const handleEdit = () => {
    router.visit(route("trailers.check.edit", { id: props.data.data.id }));
};

onMounted(() => {
    initData();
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
                Detail Pengecekan Armada
            </h1>
        </div>
        <div>
            <VButton label="Edit" type="primary" @click="handleEdit" />
        </div>
    </div>
    <div
        class="bg-white border rounded-sm shadow-lg border-slate-200 min-h-[40vh] sm:min-h-[50vh]"
    >
        <div class="px-5 py-4 content">
            <div class="mb-5">
                <h1 class="text-lg font-semibold">Informasi Pengecekan</h1>
                <table class="mt-3">
                    <tr>
                        <td class="w-1/4">Tanggal Pengecekan</td>
                        <td class="px-4">
                            : {{ props.data?.data?.created_at }}
                        </td>
                    </tr>
                    <tr>
                        <td class="w-1/4">Dicek Oleh</td>
                        <td class="px-4">
                            : {{ props.data?.data?.checked_by?.name }}
                        </td>
                    </tr>
                    <tr>
                        <td class="w-1/4">Armada</td>
                        <td class="px-4">
                            : {{ props.data?.data?.trailer?.name }}
                        </td>
                    </tr>
                    <tr>
                        <td class="w-1/4">No Polisi</td>
                        <td class="px-4">
                            : {{ props.data?.data?.trailer?.plate_number }}
                        </td>
                    </tr>
                    <tr>
                        <td class="w-1/4">Jumlah Temuan</td>
                        <td class="px-4">
                            :
                            <VBadge
                                :text="`${
                                    props.data?.data?.count_trouble || 0
                                } temuan`"
                                :color="
                                    props.data?.data?.count_trouble == 0
                                        ? 'success'
                                        : 'danger'
                                "
                                size="sm"
                            />
                            dari
                            {{ props.data?.data?.questions || 0 }} indikator
                        </td>
                    </tr>
                    <tr>
                        <td class="w-1/4">Status Cek</td>
                        <td class="px-4">
                            :
                            <VBadge
                                :text="
                                    props.data?.data?.status
                                        ? 'Lolos'
                                        : 'Tidak Lolos'
                                "
                                :color="
                                    props.data?.data?.status
                                        ? 'success'
                                        : 'danger'
                                "
                                size="sm"
                            />
                        </td>
                    </tr>
                </table>
            </div>

            <hr class="my-5" />

            <div class="mb-5">
                <h1 class="text-lg font-semibold mb-4">Detail Pengecekan</h1>
                <div class="grid gap-6 md:grid-cols-1 lg:grid-cols-2">
                    <div
                        v-for="(trailer, trailerIndex) in trailers"
                        :key="trailerIndex"
                    >
                        <div class="px-5 py-4 bg-slate-50 rounded-lg border">
                            <div class="mb-4">
                                <h2
                                    class="text-lg font-semibold text-slate-700"
                                >
                                    {{ trailer.title }}
                                </h2>
                            </div>

                            <div class="space-y-4">
                                <div
                                    v-for="(
                                        question, questionIndex
                                    ) in trailer.questions"
                                    :key="questionIndex"
                                >
                                    <div class="mb-2">
                                        <label
                                            class="font-semibold text-slate-600 text-sm"
                                        >
                                            {{ question.question }}
                                        </label>
                                        <ul class="ml-5 mt-1">
                                            <li
                                                class="list-disc"
                                                :class="
                                                    question.answer?.value
                                                        ? 'text-teal-500'
                                                        : 'text-rose-500'
                                                "
                                            >
                                                {{
                                                    question.answer?.text || "-"
                                                }}
                                            </li>
                                        </ul>
                                    </div>

                                    <!-- Display image if exists and answer is negative -->
                                    <div
                                        v-if="
                                            question.image_url &&
                                            !question.answer?.value
                                        "
                                        class="ml-5 mt-2"
                                    >
                                        <p
                                            class="text-xs text-slate-500 mb-2 font-medium"
                                        >
                                            Foto Kerusakan:
                                        </p>
                                        <a
                                            :href="question.image_url"
                                            :data-lightbox="
                                                'question-' +
                                                trailerIndex +
                                                '-' +
                                                questionIndex
                                            "
                                            :data-title="
                                                question.question +
                                                ' - ' +
                                                trailer.title
                                            "
                                        >
                                            <img
                                                :src="question.image_url"
                                                alt="Foto Kerusakan"
                                                class="size-28 object-cover cursor-pointer hover:opacity-80 transition-opacity border rounded"
                                            />
                                        </a>
                                    </div>
                                </div>
                            </div>

                            <!-- Note section -->
                            <div
                                v-if="trailer.note || trailer.image_url"
                                class="mt-4 pt-4 border-t border-slate-200"
                            >
                                <div v-if="trailer.note" class="mb-3">
                                    <label
                                        class="font-semibold text-slate-600 text-sm"
                                    >
                                        Catatan Kerusakan:
                                    </label>
                                    <p class="text-slate-700 mt-1">
                                        {{ trailer.note }}
                                    </p>
                                </div>

                                <div v-if="trailer.image_url" class="mt-2">
                                    <p
                                        class="text-xs text-slate-500 mb-2 font-medium"
                                    >
                                        Foto Tambahan:
                                    </p>
                                    <a
                                        :href="trailer.image_url"
                                        :data-lightbox="
                                            'trailer-' + trailerIndex
                                        "
                                        :data-title="
                                            'Foto Tambahan - ' + trailer.title
                                        "
                                    >
                                        <img
                                            :src="trailer.image_url"
                                            alt="Foto Tambahan"
                                            class="size-28 object-cover cursor-pointer hover:opacity-80 transition-opacity border rounded"
                                        />
                                    </a>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</template>
