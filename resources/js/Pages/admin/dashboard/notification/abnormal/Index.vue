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
import { object, string } from "vue-types";
import { Head, Link } from "@inertiajs/vue3";
import debounce from "@/composables/debounce";
import AppLayout from "@/layouts/apps.vue";
import VDataTable from "@/components/VDataTable/index.vue";
import VPagination from "@/components/VPagination/index.vue";
import VDropdownEditMenu from "@/components/VDropdownEditMenu/index.vue";
import VBreadcrumb from "@/components/VBreadcrumb/index.vue";
import VSidebarSetting from "@/components/VSidebarSetting/index.vue";
import VButton from "@/components/VButton/index.vue";
import VEmpty from "@/components/src/icons/VEmpty.vue";
import VLoading from "@/components/VLoading/index.vue";
import CardDashboard from "../../CardDashboard.vue";
import VFilter from "../Filter.vue";
import dayjs from "dayjs";
import "dayjs/locale/id";
import { truncate } from "lodash";
dayjs.locale("id");
const formatProfessionalDate = (date) => {
    return dayjs(date).format("DD MMMM YYYY");
};

const formattedDate = (data) => {
    return `${dayjs(data).format("D MMMM YYYY, HH:mm")}`;
};
const query = ref([]);

const capitalizedText = (text) => {
    return text.charAt(0).toUpperCase() + text.slice(1);
};

const breadcrumb = [
    {
        name: "Dashboard",
        active: false,
        to: route("dashboard.index"),
    },
    {
        name: "Notifikasi",
        active: false,
        to: route("notification.abnormal"),
    },
    {
        name: "Notifikasi Informasi Abnormal",
        active: true,
        to: route("notification.abnormal"),
    },
];
const pagination = ref({
    count: "",
    current_page: 1,
    per_page: "",
    total: 0,
    total_pages: 1,
});

const heads = [
    "Tanggal Pelaporan",
    "Judul Pelaporan",
    "No Polisi",
    "Status",
    "",
];
const isLoading = ref(true);

const props = defineProps({
    title: string(),
    additional: object(),
});

const getData = debounce(async (page) => {
    axios
        .get(route("notification.abnormal.getdata"), {
            params: {
                page: page,
            },
        })
        .then((res) => {
            query.value = res.data.data;
            pagination.value = res.data.meta.pagination;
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
}, 500);

const nextPaginate = () => {
    pagination.value.current_page += 1;
    isLoading.value = true;
    getData(pagination.value.current_page);
};

const previousPaginate = () => {
    pagination.value.current_page -= 1;
    isLoading.value = true;
    getData(pagination.value.current_page);
};

const truncateText = (text, length) => {
    return text.length > length ? text.substring(0, length) + "..." : text;
};

onMounted(() => {
    getData(1);
});
</script>

<template>
    <Head :title="title"></Head>
    <VBreadcrumb :routes="breadcrumb" />
    <div class="flex items-center justify-between mb-4 sm:mb-6">
        <h1 class="text-2xl font-bold md:text-3xl text-slate-800">
            Pemberitahuan
        </h1>
    </div>
    <!-- Content -->
    <div class="mb-8 bg-white rounded-sm shadow-lg">
        <div class="flex flex-col md:flex-row md:-mr-px">
            <VSidebarSetting :module="additional.menu" />
            <div class="grow">
                <!-- Panel Header -->
                <div class="border-b">
                    <h2 class="p-6 text-2xl font-bold text-slate-800">
                        Pemberitahuan Informasi Abnormal Expired
                    </h2>
                </div>

                <div class="space-y-6 overflow-x-auto overflow">
                    <!-- Table  -->
                    <section>
                        <VDataTable
                            :heads="heads"
                            :isLoading="isLoading"
                            wrapperClass="!px-0"
                        >
                            <tr v-if="isLoading">
                                <td
                                    class="h-[100%] overflow-hidden my-2"
                                    :colspan="heads.length"
                                >
                                    <VLoading />
                                </td>
                            </tr>
                            <tr v-else-if="query.length === 0 && !isLoading">
                                <td
                                    class="my-2 overflow-hidden"
                                    :colspan="heads.length"
                                >
                                    <div
                                        class="flex flex-col items-center w-full my-32"
                                    >
                                        <VEmpty />
                                        <div
                                            class="text-xl font-medium mt-9 text-slate-500 md:text-xl"
                                        >
                                            Result not found.
                                        </div>
                                    </div>
                                </td>
                            </tr>
                            <tr
                                v-for="(data, index) in query"
                                :key="index"
                                v-else
                            >
                                <td class="h-16 pl-4 whitespace-nowrap">
                                    {{ formattedDate(data.created_at) }}
                                </td>
                                <td class="h-16 px-4 whitespace-nowrap">
                                    {{ truncateText(data.title, 20) }}
                                </td>
                                <td class="h-16 px-4 whitespace-nowrap">
                                    {{ data.trailer.plate_number }}
                                </td>
                                <td class="h-16 px-4 whitespace-nowrap">
                                    <span
                                        :class="{
                                            'bg-red-500 text-white px-2 py-1 rounded-full':
                                                data.status === 'open',
                                            'bg-yellow-500 text-white px-2 py-1 rounded-full':
                                                data.status === 'process',
                                            'bg-blue-500 text-white px-2 py-1 rounded-full':
                                                data.status === 'review',
                                            'bg-purple-500 text-white px-2 py-1 rounded-full':
                                                data.status === 'resolved',
                                            'bg-green-500 text-white px-2 py-1 rounded-full':
                                                data.status === 'close',
                                        }"
                                    >
                                        {{ capitalizedText(data.status) }}
                                    </span>
                                </td>
                                <td class="h-16 px-4 whitespace-nowrap">
                                    <Link
                                        :href="
                                            route(`incidents.detail`, data.id)
                                        "
                                        class="text-blue-500"
                                    >
                                        Detail</Link
                                    >
                                </td>
                            </tr>
                        </VDataTable>
                        <div class="py-6">
                            <VPagination
                                :pagination="pagination"
                                @next="nextPaginate"
                                @previous="previousPaginate"
                            />
                        </div>
                    </section>
                </div>
            </div>
        </div>
    </div>
</template>
