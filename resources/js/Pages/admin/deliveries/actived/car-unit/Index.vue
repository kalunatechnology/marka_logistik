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
import VDataTable from "@/components/VDataTable/index.vue";
import VPagination from "@/components/VPagination/index.vue";
import VDropdownEditMenu from "@/components/VDropdownEditMenu/index.vue";
import VBreadcrumb from "@/components/VBreadcrumb/index.vue";
import VSidebarDetailDelivery from "@/components/VSidebarDetailDelivery/index.vue";
import VButton from "@/components/VButton/index.vue";
import VEmpty from "@/components/src/icons/VEmpty.vue";
import VTrash from "@/components/src/icons/VTrash.vue";
import VEdit from "@/components/src/icons/VEdit.vue";
import VLoading from "@/components/VLoading/index.vue";
import VAlert from "@/components/VAlert/index.vue";
import VBadge from "@/components/VBadge/index.vue";
import VFilter from "./Filter.vue";
import VModalForm from "./ModalForm.vue";
import DetailLayout from "./../../DetailLayout.vue";

const query = ref([]);
const searchFilter = ref("");
const openModalForm = ref(false);
const updateAction = ref(false);

const props = defineProps({
    title: string(),
    additional: object(),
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
        name: "List Unit",
        active: true,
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
const itemSelected = ref({});
const openAlert = ref(false);
const heads = [
    "Posisi",
    "QRcode",
    "No. Rangka",
    "No. SJKB",
    "Jenis Unit",
    "Status Unload",
    "",
];
const isLoading = ref(true);

const closeModalForm = () => {
    itemSelected.value = ref({});
    openModalForm.value = false;
};

const getData = debounce(async (page) => {
    axios
        .get(
            route("deliveries.detail.car-unit.get-data", {
                id: props.additional.id,
            }),
            {
                params: {
                    page: page,
                    search: searchFilter.value,
                },
            }
        )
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

const handleAddData = () => {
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
    getData(1);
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

const deleteData = async () => {
    axios
        .delete(
            route("deliveries.detail.car-unit.delete", {
                id: itemSelected.value.id,
            })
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
        <div class="border-b">
            <h2 class="p-6 text-2xl font-bold text-slate-800">List Unit</h2>
        </div>

        <div class="px-6 space-y-6">
            <!-- Table  -->
            <section>
                <header class="items-center justify-between block py-6 sm:flex">
                    <h2 class="font-semibold text-slate-800">
                        All Unit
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
                            v-if="
                                props.additional.delivery.data.status !==
                                'completed'
                            "
                            label="Tambah Unit"
                            type="primary"
                            @click="handleAddData"
                            class="mt-auto"
                        />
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
                    <tr v-for="(data, index) in query" :key="index" v-else>
                        <td class="h-16 px-4 capitalize">
                            {{ data.unit_position ?? "-" }}
                        </td>
                        <td class="h-16 px-4 capitalize whitespace-nowrap">
                            <QRCode
                                :value="data.chassis_number"
                                :options="{ width: 60 }"
                            />
                        </td>
                        <td class="h-16 px-4 capitalize">
                            {{ data.chassis_number }}
                        </td>
                        <td class="h-16 px-4 capitalize">
                            {{
                                data.loading_detail?.travel_letter_number ?? "-"
                            }}
                        </td>
                        <td class="h-16 px-4 text-xs capitalize">
                            {{ data.car_name }} <br />
                            Tipe: {{ data.car_type_name ?? "-" }} <br />
                            Warna: {{ data.car_color_name ?? "-" }} <br />
                        </td>
                        <td class="h-16 px-4 capitalize whitespace-nowrap">
                            <VBadge
                                size="xs"
                                :color="
                                    data.is_unloaded === 1
                                        ? 'success'
                                        : 'warning'
                                "
                                :text="
                                    data.is_unloaded === 1
                                        ? 'Telah di kirim'
                                        : 'Belum'
                                "
                            />
                        </td>
                        <td class="h-16 px-4 text-right">
                            <VDropdownEditMenu
                                v-if="
                                    props.additional.delivery.data.status !==
                                    'completed'
                                "
                                class="relative inline-flex r-0"
                                :align="'right'"
                                :last="
                                    index === query.length - 1 ? true : false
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
                                            <VEdit />
                                        </span>
                                        <span>Edit</span>
                                    </div>
                                </li>
                                <li
                                    class="cursor-pointer hover:bg-slate-100"
                                    @click="alertDelete(data)"
                                    v-if="!data.is_default"
                                >
                                    <div
                                        class="flex items-center p-3 space-x-2"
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
                <div class="py-6">
                    <VPagination
                        :pagination="pagination"
                        @next="nextPaginate"
                        @previous="previousPaginate"
                    />
                </div>
            </section>
        </div>
    </DetailLayout>
    <VAlert
        :open-dialog="openAlert"
        @closeAlert="closeAlert"
        @submitAlert="deleteData"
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
