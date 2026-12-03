<script setup>
import { Link } from "@inertiajs/vue3";
import VProfile from "@/components/src/icons/VProfile.vue";
import VNpwp from "@/components/src/icons/VNpwp.vue";
import VDesignation from "@/components/src/icons/VDesignation.vue";
import VMapsPin from "@/components/src/icons/VMapsPin.vue";
import VEmploymentStatus from "@/components/src/icons/VEmploymentStatus.vue";
import VGroup from "@/components/src/icons/VGroup.vue";
import VBpjs from "@/components/src/icons/VBpjs.vue";
import VList from "@/components/src/icons/VList.vue";
import VSystemGeneral from "@/components/src/icons/VSystemGeneral.vue";
import VRole from "@/components/src/icons/VRole.vue";
import VAttendance from "@/components/src/icons/VAttendance.vue";
import VAttendanceLog from "@/components/src/icons/VAttendanceLog.vue";
import VDetailInformation from "@/components/src/icons/VDetailInformation.vue";
import { array } from "vue-types";
import VIdCard from "../src/icons/solid/VIdCard.vue";
import VTruck from "../src/icons/solid/VTruck.vue";
import VTags from "../src/icons/solid/VTags.vue";
import VIdCardAlt from "../src/icons/solid/VIdCardAlt.vue";
import VHandHoldingUSD from "../src/icons/solid/VHandHoldingUSD.vue";
import VOilCan from "../src/icons/solid/VOilCan.vue";

// List Icon Used
const icons = {
    VProfile,
    VOilCan,
    VNpwp,
    VMapsPin,
    VDesignation,
    VGroup,
    VEmploymentStatus,
    VBpjs,
    VList,
    VSystemGeneral,
    VRole,
    VAttendance,
    VDetailInformation,
    VAttendanceLog,
    VIdCard,
    VTruck,
    VTags,
    VIdCardAlt,
    VHandHoldingUSD,
};

const props = defineProps({
    module: array().isRequired,
});

const getUrlPathName = (route) => {
    return new URL(route).pathname;
};
</script>

<template>
    <div
        class="flex px-3 py-6 overflow-x-scroll border-b flex-nowrap no-scrollbar md:block md:overflow-auto md:border-b-0 md:border-r border-slate-200 min-w-60 md:space-y-3"
    >
        <div>
            <ul class="flex mr-3 flex-nowrap md:block md:mr-0">
                <div v-for="(route, index) in module" :key="index">
                    <div v-if="route.header" class="mb-4">
                        <li class="rounded last:mb-0">
                            <span
                                class="text-sm font-semibold text-slate-500"
                                >{{ route.text }}</span
                            >
                        </li>
                    </div>
                    <Link :href="route.url" v-else>
                        <li class="mb-[18px] last:mb-0 rounded">
                            <div
                                class="flex items-center px-2.5 py-2 whitespace-nowrap rounded"
                                :class="
                                    $page.url.split('/')[4] ===
                                        getUrlPathName(route.url).split(
                                            '/'
                                        )[4] && 'bg-indigo-50'
                                "
                            >
                                <component
                                    :is="icons[route.icon]"
                                    :isActive="
                                        $page.url.split('/')[4] ===
                                        getUrlPathName(route.url).split('/')[4]
                                    "
                                />
                                <span
                                    class="ml-4 text-sm font-medium text-slate-600"
                                    :class="
                                        $page.url.split('/')[4] ===
                                        getUrlPathName(route.url).split('/')[4]
                                            ? 'text-blue-500'
                                            : 'hover:text-slate-700'
                                    "
                                    >{{ route.text }}</span
                                >
                            </div>
                        </li>
                    </Link>
                </div>
            </ul>
        </div>
    </div>
</template>
