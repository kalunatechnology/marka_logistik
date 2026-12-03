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
import VButton from "@/components/VButton/Index.vue";
import VEmpty from "@/components/src/icons/VEmpty.vue";
import VLoading from "@/components/VLoading/index.vue";
import CardDashboard from "../../CardDashboard.vue";
import VFilter from "../Filter.vue";
import dayjs from "dayjs";
import "dayjs/locale/id";
dayjs.locale("id");
const formatProfessionalDate = (date) => {
    return dayjs(date).format("DD MMMM YYYY");
};
const query = ref([]);
const filter = ref({});

const almost = ref(0);
const expired = ref(0);
const breadcrumb = [
    {
        name: "Dashboard",
        active: false,
        to: route("dashboard.index"),
    },
    {
        name: "Notifikasi",
        active: false,
        to: route("notification.cc"),
    },
    {
        name: "Notifikasi CC Asuransi",
        active: true,
        to: route("notification.cc"),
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
    "Nomor Plate",
    "Nomor Asuransi",
    "Type Asuransi",
    "Tanggal Asuransi",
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
        .get(route("notification.cc.getdata"), {
            params: {
                page: page,
                filter: filter.value.status,
            },
        })
        .then((res) => {
            query.value = res.data.data.data;
            pagination.value = res.data.meta.pagination;
            almost.value = res.data.data.count.almost_expired;
            expired.value = res.data.data.count.expired;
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

const applyFilter = (data) => {
    filter.value = data;
    isLoading.value = true;
    console.log(filter.value);
    getData();
};

const clearFilter = (data) => {
    filter.value = data;
    isLoading.value = true;
    getData();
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
                        Pemberitahuan CC Asuransi Expired
                    </h2>
                </div>

                <div class="px-6 space-y-6">
                    <!-- Table  -->
                    <section>
                        <header class="grid grid-cols-12 gap-5 py-5">
                            <div
                                class="col-span-12 sm:col-span-6 md:col-span-6"
                            >
                                <CardDashboard
                                    title="CC Asuransi Expired"
                                    :value="expired"
                                />
                            </div>
                            <div
                                class="col-span-12 sm:col-span-6 md:col-span-6"
                            >
                                <CardDashboard
                                    title="CC Asuransi Hampir Expired"
                                    :value="almost"
                                />
                            </div>
                            <div class="flex justify-end col-span-12">
                                <div class="flex items-center gap-2">
                                    <VFilter
                                        @apply="applyFilter"
                                        @clear="clearFilter"
                                    />
                                    <span class="font-semibold text-slate-800"
                                        >Filter Status</span
                                    >
                                </div>
                            </div>
                        </header>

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
                                <td
                                    class="h-16 px-4 capitalize whitespace-nowrap"
                                >
                                    {{ data.plate_number }}
                                </td>
                                <td
                                    class="h-16 px-4 capitalize whitespace-nowrap"
                                >
                                    {{ data.cc_assurance_number }}
                                </td>
                                <td
                                    class="h-16 px-4 capitalize whitespace-nowrap"
                                >
                                    {{ data.insurance_type }}
                                </td>
                                <td
                                    class="h-16 px-4 capitalize whitespace-nowrap"
                                >
                                    {{
                                        formatProfessionalDate(
                                            data.cc_assurance_expired
                                        )
                                    }}
                                </td>
                                <td
                                    class="h-16 px-4 capitalize whitespace-nowrap"
                                >
                                    {{ data.cc_status }}
                                </td>
                                <td class="h-16 px-4 whitespace-nowrap">
                                    <Link
                                        :href="
                                            route(
                                                `trailers.trailer.edit`,
                                                data.id
                                            )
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
