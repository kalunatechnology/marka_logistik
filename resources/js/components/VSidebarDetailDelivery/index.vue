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
import VUserCheck from "@/components/src/icons/VUserCheck.vue";
import VRoute from "@/components/src/icons/VRoute.vue";
import VCarUnit from "@/components/src/icons/VCarUnit.vue";
import VMonitor from "@/components/src/icons/VMonitor.vue";
import VPhone from "@/components/src/icons/VPhone.vue";
import VArrowDownBracket from "@/components/src/icons/VArrowDownBracket.vue";
import VArrowUpBracket from "@/components/src/icons/VArrowUpBracket.vue";
import VTruckCheck from "@/components/src/icons/VTruckCheck.vue";
import VPersonCheck from "@/components/src/icons/VPersonCheck.vue";
import { array } from "vue-types";
import { ref, watchEffect } from "vue";

// List Icon Used
const icons = {
    VProfile,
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
    VUserCheck,
    VRoute,
    VCarUnit,
    VMonitor,
    VPhone,
    VArrowDownBracket,
    VArrowUpBracket,
    VTruckCheck,
    VPersonCheck,
};

const props = defineProps({
    module: array().isRequired,
});

const getUrlPathName = (route) => {
    return new URL(route).pathname;
};

const hideMenu = ref(false);

watchEffect(() => {
    // detect if the screen is mobile
    if (window.innerWidth <= 1024) {
        hideMenu.value = true;
    }
});
</script>

<template>
    <div
        class="flex w-full px-3 py-6 overflow-x-scroll border-b flex-nowrap no-scrollbar md:block md:overflow-auto md:border-b-0 md:border-r border-slate-200 md:space-y-3"
        :class="{
            'lg:w-16': hideMenu,
            'lg:w-60': !hideMenu,
        }"
    >
        <div>
            <ul class="flex mr-3 flex-nowrap lg:block md:mr-0">
                <div v-for="(route, index) in module" :key="index">
                    <div v-if="route.header" class="mb-4">
                        <li
                            class="flex items-center justify-between rounded last:mb-0"
                        >
                            <span
                                class="text-sm font-semibold text-slate-500"
                                :class="{
                                    'lg:hidden': hideMenu,
                                    'lg:block': !hideMenu,
                                }"
                                >{{ route.text }}</span
                            >

                            <span
                                @click="hideMenu = !hideMenu"
                                class="hidden px-1 py-1 text-xs font-semibold text-white rounded-lg cursor-pointer bg-sky-600 lg:block"
                            >
                                {{ hideMenu ? "Show" : "Hide" }}
                            </span>
                        </li>
                    </div>
                    <Link :href="route.url" v-else>
                        <li class="mb-[18px] last:mb-0 rounded">
                            <div
                                class="flex items-center px-2.5 py-2 whitespace-nowrap rounded"
                                :class="
                                    $page.url.split('/')[5] ===
                                        getUrlPathName(route.url).split(
                                            '/'
                                        )[5] && 'bg-indigo-50'
                                "
                            >
                                <component
                                    :is="icons[route.icon]"
                                    :isActive="
                                        $page.url.split('/')[5] ===
                                        getUrlPathName(route.url).split('/')[5]
                                    "
                                    class="shrink-0 size-5"
                                />
                                <span
                                    class="ml-4 text-sm font-medium text-slate-600"
                                    :class="{
                                        'lg:hidden': hideMenu,
                                        'lg:block': !hideMenu,
                                        'text-slate-600':
                                            $page.url.split('/')[5] !==
                                            getUrlPathName(route.url).split(
                                                '/'
                                            )[5],
                                        'text-blue-500':
                                            $page.url.split('/')[5] ===
                                            getUrlPathName(route.url).split(
                                                '/'
                                            )[5],
                                    }"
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
