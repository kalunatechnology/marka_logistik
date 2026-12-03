<script>
export default {
    layout: AppLayout,
};
</script>
<script setup>
import axios from "axios";
import { notify } from "notiwind";
import { object, string } from "vue-types";
import { Head } from "@inertiajs/vue3";
import { ref, onMounted, reactive } from "vue";
import AppLayout from "@/layouts/apps.vue";
import debounce from "@/composables/debounce";
import VDropdownEditMenu from "@/components/VDropdownEditMenu/index.vue";
import VDataTable from "@/components/VDataTable/index.vue";
import VPagination from "@/components/VPagination/index.vue";
import VBreadcrumb from "@/components/VBreadcrumb/index.vue";
import VLoading from "@/components/VLoading/index.vue";
import VEmpty from "@/components/src/icons/VEmpty.vue";
import VButton from "@/components/VButton/index.vue";
import VAlert from "@/components/VAlert/index.vue";
import VEdit from "@/components/src/icons/VEdit.vue";
import VTrash from "@/components/src/icons/VTrash.vue";
import VSidebarSetting from "@/components/VSidebarSetting/index.vue";
import VFilter from "./Filter.vue";
import VModalForm from "./ModalForm.vue";

const query = ref([]);
const searchFilter = ref("");
const breadcrumb = [
    {
        name: "Dashboard",
        active: false,
        to: route("dashboard.index"),
    },
    {
        name: "Settings",
        active: false,
        to: route("settings.systems.role.index"),
    },
    {
        name: "User Management",
        active: true,
        // to: route('settings.user.index')
    },
];
const pagination = ref({
    count: "",
    current_page: 1,
    per_page: "",
    total: 0,
    total_pages: 1,
});
const alertData = reactive({
    headerLabel: "",
    contentLabel: "",
    closeLabel: "",
    submitLabel: "",
});
const updateAction = ref(false);
const itemSelected = ref({});
const openAlert = ref(false);
const openModalForm = ref(false);
const heads = ["Nama & Email", "Perusahaan (Tenant)", "Departemen & Divisi", "Role", ""];
const isLoading = ref(true);

const props = defineProps({
    title: string(),
    additional: object(),
});

const getData = debounce(async (page) => {
    axios
        .get(route("settings.systems.user.getdata"), {
            params: {
                page: page,
                search: searchFilter.value,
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

const searchHandle = (search) => {
    searchFilter.value = search;
    isLoading.value = true;
    getData(1);
};

const handleAddModalForm = () => {
    updateAction.value = false;
    openModalForm.value = true;
};

const handleEditModal = (data) => {
    updateAction.value = true;
    itemSelected.value = data;
    openModalForm.value = true;
};

const successSubmit = () => {
    isLoading.value = true;
    getData(pagination.value.current_page);
};

const closeModalForm = () => {
    itemSelected.value = ref({});
    openModalForm.value = false;
};

const alertDelete = (data) => {
    itemSelected.value = data;
    openAlert.value = true;
    alertData.headerLabel = "Are you sure to delete this?";
    alertData.contentLabel = "You won't be able to revert this!";
    alertData.closeLabel = "Cancel";
    alertData.submitLabel = "Delete";
};

const closeAlert = () => {
    itemSelected.value = ref({});
    openAlert.value = false;
};

const deleteHandle = async () => {
    axios
        .delete(
            route("settings.systems.user.delete", { id: itemSelected.value.id })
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
            openAlert.value = false;
            isLoading.value = true;
            getData(pagination.value.current_page);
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
        });
};
const formatRole = (roles) => {
    return roles
        .map((role) => role.replace(/\b\w/g, (char) => char.toUpperCase())) // Kapitalisasi huruf pertama setiap kata
        .join(", ");
};
onMounted(() => {
    getData(1);
});
</script>

<template>
    <Head :title="props.title" />
    <VBreadcrumb :routes="breadcrumb" />
    <div class="flex items-center justify-between mb-4 sm:mb-6">
        <h1 class="text-2xl font-bold md:text-3xl text-slate-800">
            System Settings
        </h1>
    </div>
    <div class="mb-8 bg-white rounded-sm shadow-lg">
        <div class="flex flex-col md:flex-row md:-mr-px">
            <VSidebarSetting :module="additional.menu" />
            <div class="grow">
                <!-- Panel Header -->
                <div class="border-b">
                    <h2 class="p-6 text-2xl font-bold text-slate-800">
                        Role Management
                    </h2>
                </div>

                <div class="px-6 space-y-6">
                    <!-- Table  -->
                    <section>
                        <header
                            class="items-center justify-between block px-4 py-6 sm:flex"
                        >
                            <h2 class="font-semibold text-slate-800">
                                All Users
                                <span class="text-slate-400 !font-medium ml">{{
                                    pagination.total
                                }}</span>
                            </h2>
                            <div
                                class="flex justify-end mt-3 space-x-2 sm:mt-0 sm:justify-between"
                            >
                                <!-- Filter -->
                                <VFilter @search="searchHandle" />
                                <VButton
                                    label="Add User"
                                    type="primary"
                                    @click="handleAddModalForm"
                                    class="mt-auto"
                                />
                            </div>
                        </header>

                        <VDataTable :heads="heads" :isLoading="isLoading">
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
                                <td class="h-16 px-4 whitespace-nowrap">
                                    <div class="font-bold text-slate-900 text-xs">{{ data.name }}</div>
                                    <div class="text-[11px] text-slate-500">{{ data.email }}</div>
                                </td>
                                <td class="h-16 px-4 whitespace-nowrap">
                                    <span class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-full text-xs font-bold bg-[#E7F2FF] text-[#163D64] border border-sky-200">
                                        <span>{{ data.company_name }}</span>
                                        <span class="px-1.5 py-0.2 rounded bg-[#163D64] text-white text-[10px]">{{ data.company_code }}</span>
                                    </span>
                                </td>
                                <td class="h-16 px-4 whitespace-nowrap">
                                    <div class="text-xs font-semibold text-slate-800">{{ data.department }}</div>
                                    <div class="text-[11px] text-slate-500">{{ data.division }}</div>
                                </td>
                                <td
                                    class="h-16 px-4 capitalize whitespace-nowrap"
                                >
                                    {{ formatRole(data.role) }}
                                </td>
                                <td
                                    class="h-16 px-4 text-right whitespace-nowrap"
                                >
                                    <VDropdownEditMenu
                                        class="relative inline-flex r-0"
                                        :align="'right'"
                                        :last="
                                            index === query.length - 1
                                                ? true
                                                : false
                                        "
                                    >
                                        <li
                                            class="cursor-pointer hover:bg-slate-100"
                                            @click="handleEditModal(data)"
                                        >
                                            <div
                                                class="flex items-center p-3 space-x-2"
                                            >
                                                <span>
                                                    <VEdit color="primary" />
                                                </span>
                                                <span>Edit</span>
                                            </div>
                                        </li>
                                        <li
                                            class="cursor-pointer hover:bg-slate-100"
                                        >
                                            <div
                                                class="flex items-center justify-between p-3 space-x-2"
                                                @click="alertDelete(data)"
                                            >
                                                <span>
                                                    <VTrash color="danger" />
                                                </span>
                                                <span>Delete</span>
                                            </div>
                                        </li>
                                    </VDropdownEditMenu>
                                </td>
                            </tr>
                        </VDataTable>
                        <div class="px-4 py-6">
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
    <VAlert
        :open-dialog="openAlert"
        @closeAlert="closeAlert"
        @submitAlert="deleteHandle"
        type="danger"
        :headerLabel="alertData.headerLabel"
        :content-label="alertData.contentLabel"
        :close-label="alertData.closeLabel"
        :submit-label="alertData.submitLabel"
    />
    <VModalForm
        :data="itemSelected"
        :update-action="updateAction"
        :open-dialog="openModalForm"
        @close="closeModalForm"
        @successSubmit="successSubmit"
        :additional="additional"
    />
</template>
