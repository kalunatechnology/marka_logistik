<script setup>
import { ref, onMounted, onUnmounted, watch, computed } from "vue";
import { Link, usePage } from "@inertiajs/vue3";
import VHamburgerHalf from "@/components/src/icons/VHamburgerHalf.vue";
import VHamburgerFull from "@/components/src/icons/VHamburgerFull.vue";
import VDashboard from "@/components/src/icons/VDashboard.vue";
import VPlane from "@/components/src/icons/VPlane.vue";
import VPayroll from "@/components/src/icons/VPayroll.vue";
import VEmployee from "@/components/src/icons/VEmployee.vue";
import VSetting from "@/components/src/icons/VSetting.vue";
import VProfile from "../src/icons/VProfile.vue";
import VNoticeBoard from "@/components/src/icons/VNoticeBoard.vue";
import VApproval from "@/components/src/icons/VApproval.vue";
import VDriver from "@/components/src/icons/VDriver.vue";
import VUserCheck from "@/components/src/icons/VUserCheck.vue";
import VAttendanceSolid from "@/components/src/icons/VAttendanceSolid.vue";
import { array, bool } from "vue-types";
import VSidebarGroup from "@/components/VSidebarGroup/index.vue";
import VTrailer from "@/components/src/icons/VTrailer.vue";
import VDelivery from "@/components/src/icons/VDelivery.vue";
import VCrash from "@/components/src/icons/VCrash.vue";
import VMapsPin from "@/components/src/icons/VMapsPin.vue";
import VMarkaWordmark from "@/components/src/VMarkaWordmark.vue";

const icons = {
    VDashboard,
    VProfile,
    VSetting,
    VAttendanceSolid,
    VEmployee,
    VPlane,
    VPayroll,
    VNoticeBoard,
    VApproval,
    VTrailer,
    VDelivery,
    VDriver,
    VCrash,
    VMapsPin,
    VUserCheck,
};
const props = defineProps({
    sidebarOpen: bool().def(false),
    module: array().isRequired,
});
const emit = defineEmits(["close-sidebar"]);
const trigger = ref(null);
const sidebar = ref(null);

const sidebarExpanded = ref(true);
const sidebarGroupExpanded = ref(false);
const clickHandler = ({ target }) => {
    if (!sidebar.value || !trigger.value) return;
    if (
        !props.sidebarOpen ||
        sidebar.value.contains(target) ||
        trigger.value.contains(target)
    )
        return;
    emit("close-sidebar");
};

// close if the esc key is pressed
const keyHandler = ({ keyCode }) => {
    if (!props.sidebarOpen || keyCode !== 27) return;
    emit("close-sidebar");
};
const getUrlPathName = (route) => {
    try {
        return new URL(route).pathname;
    } catch {
        return route || "";
    }
};

const currentUser = computed(() => usePage().props.admin_data || null);
const companyContext = computed(() => usePage().props.company_context || null);
const activeAppExperience = computed(() => usePage().props.activeAppExperience || null);
const userInitial = computed(() => {
    const n = currentUser.value?.name || "M";
    return n.trim().charAt(0).toUpperCase();
});

const groupedModules = computed(() => {
    // Multi-Application Blueprint Sidebar (non-legacy Car Carrier) — governed purely by CompanyAppBlueprint
    if (
        activeAppExperience.value &&
        activeAppExperience.value.uses_legacy_car_carrier_ui === false &&
        Array.isArray(activeAppExperience.value.navigation_schema) &&
        activeAppExperience.value.navigation_schema.length > 0
    ) {
        return activeAppExperience.value.navigation_schema.map((section) => ({
            key: section.key,
            label: section.label,
            items: (section.items || []).map((item) => ({
                text: item.text,
                url: item.url,
                icon: item.icon || "VDelivery",
                group: false,
            })),
        }));
    }

    const defs = [
        { key: "dashboard", label: "Control Tower", match: ["dashboard"] },
        { key: "deliveries", label: "Operasional Pengiriman", match: ["pengiriman", "delivery", "tracking"] },
        { key: "fleet_hr", label: "Armada & SDM", match: ["armada", "driver", "readiness"] },
        { key: "master_data", label: "Master Data", match: ["mobil", "data", "pool", "check point", "equipment", "trailer question"] },
        { key: "incident_audit", label: "Insiden & Audit", match: ["abnormal", "incident", "audit", "sos"] },
        { key: "settings", label: "Pengguna & Pengaturan", match: ["pengguna", "akses", "user", "setting", "profil"] },
    ];

    const buckets = defs.map((d) => ({ ...d, items: [] }));
    const fallback = buckets[3];

    (props.module || []).forEach((item) => {
        const name = String(item.text || "").toLowerCase();
        const found = defs.find((d) => d.match.some((kw) => name.includes(kw)));
        const target = found ? buckets.find((b) => b.key === found.key) : fallback;
        target.items.push(item);
    });

    return buckets.filter((b) => b.items.length > 0);
});
onMounted(() => {
    document.addEventListener("click", clickHandler);
    document.addEventListener("keydown", keyHandler);
    const storedSidebarExpanded = localStorage.getItem("sidebar-expanded");
    sidebarExpanded.value =
        storedSidebarExpanded === null
            ? true
            : storedSidebarExpanded === "true";
    if (sidebarExpanded.value) {
        document.querySelector("body").classList.add("sidebar-expanded");
    }
});
onUnmounted(() => {
    document.removeEventListener("click", clickHandler);
    document.removeEventListener("keydown", keyHandler);
});
watch(sidebarExpanded, () => {
    localStorage.setItem("sidebar-expanded", sidebarExpanded.value);
    if (sidebarExpanded.value) {
        document.querySelector("body").classList.add("sidebar-expanded");
    } else {
        document.querySelector("body").classList.remove("sidebar-expanded");
    }
});
</script>

<template>
    <div>
        <!-- Sidebar backdrop (mobile only) -->
        <div
            class="fixed inset-0 z-40 transition-opacity duration-200 bg-slate-900 bg-opacity-30 lg:hidden lg:z-auto"
            :class="
                sidebarOpen ? 'opacity-100' : 'opacity-0 pointer-events-none'
            "
            aria-hidden="true"
        />
        <!-- Sidebar -->
        <div
            id="sidebar"
            ref="sidebar"
            class="flex flex-col absolute z-40 left-0 top-0 lg:static lg:left-auto lg:top-auto lg:translate-x-0 transform h-screen overflow-y-scroll lg:overflow-y-auto no-scrollbar w-64 lg:w-[76px] lg:sidebar-expanded:!w-64 shrink-0 bg-gradient-to-b from-[#163D64] to-[#0868B5] p-4 transition-all duration-200 ease-in-out shadow-lg"
            :class="sidebarOpen ? 'translate-x-0' : '-translate-x-64'"
        >
            <!-- Sidebar header -->
            <div class="w-full mb-4 pb-3 border-b border-white/10">
                <!-- Close button -->
                <div
                    class="flex justify-end w-full sidebar-expanded:justify-between items-center"
                >
                    <Link
                        :class="sidebarExpanded ? 'block' : 'hidden'"
                        class="pl-1 transition-all duration-200"
                        href="/"
                    >
                        <div class="flex items-center gap-2 w-full">
                            <VMarkaWordmark class="h-7 w-auto text-white" />
                            <span class="px-1.5 py-0.5 text-[9px] font-semibold tracking-wider text-sky-100 uppercase bg-white/15 rounded">
                                Logistik
                            </span>
                        </div>
                    </Link>
                    <div
                        @click.prevent="sidebarExpanded = !sidebarExpanded"
                        :class="!sidebarExpanded ? 'mx-1' : ''"
                        class="hidden transition-all duration-200 cursor-pointer lg:block lg:justify-end"
                    >
                        <VHamburgerHalf v-if="sidebarExpanded" />
                        <VHamburgerFull v-else />
                    </div>
                    <div
                        class="cursor-pointer lg:hidden"
                        ref="trigger"
                        @click.stop="$emit('close-sidebar')"
                    >
                        <VHamburgerHalf />
                    </div>
                </div>

                <!-- User Identity & Role Badge (Matching ERP Screenshot) -->
                <div
                    v-if="currentUser && sidebarExpanded"
                    class="mt-4 pt-3 border-t border-white/10 flex items-center gap-3"
                >
                    <div class="w-9 h-9 rounded-full bg-white text-[#163D64] font-bold text-sm flex items-center justify-center shrink-0 shadow-xs">
                        {{ userInitial }}
                    </div>
                    <div class="min-w-0">
                        <div class="text-xs font-bold text-white truncate">
                            {{ currentUser.name }}
                        </div>
                        <div class="mt-0.5 inline-flex items-center gap-1 px-2 py-0.5 rounded-full bg-white/15 text-[10px] font-medium text-sky-100">
                            <span class="w-1.5 h-1.5 rounded-full bg-emerald-400"></span>
                            {{ companyContext?.role_badge || "Administrator" }}
                        </div>
                    </div>
                </div>
            </div>
            <!-- Links (6 Logical ERP Groups) -->
            <div class="space-y-4">
                <div
                    v-for="section in groupedModules"
                    :key="section.key"
                    class="space-y-1"
                >
                    <div
                        class="px-2 pt-2 pb-1 text-[10px] font-semibold uppercase tracking-wider text-sky-200/70 truncate duration-200 lg:hidden lg:sidebar-expanded:block"
                    >
                        {{ section.label }}
                    </div>
                    <div
                        class="hidden lg:block lg:sidebar-expanded:hidden border-t border-white/10 my-2"
                    />
                    <ul class="space-y-1">
                        <div v-for="(route, index) in section.items" :key="index">
                            <Link
                                :href="route.url"
                                v-if="!route.group"
                                @click="sidebarGroupExpanded = false"
                            >
                                <li
                                    class="rounded mb-[18px] last:mb-0"
                                    :class="
                                        $page.url.split('/')[2] ===
                                            getUrlPathName(route.url).split(
                                                '/'
                                            )[2] && 'bg-white/20 font-semibold text-white'
                                    "
                                >
                                    <a
                                        class="block p-2 truncate transition duration-150 rounded text-slate-200 hover:text-white"
                                    >
                                        <div
                                            class="flex items-center justify-between"
                                        >
                                            <div class="flex items-center grow">
                                                <component
                                                    :is="icons[route.icon]"
                                                    :isActive="
                                                        $page.url.split(
                                                            '/'
                                                        )[2] ===
                                                        getUrlPathName(
                                                            route.url
                                                        ).split('/')[2]
                                                    "
                                                >
                                                </component>
                                                <span
                                                    class="ml-2 text-sm font-medium duration-200 lg:opacity-0 lg:sidebar-expanded:opacity-100"
                                                    >{{ route.text }}</span
                                                >
                                            </div>
                                        </div>
                                    </a>
                                </li>
                            </Link>
                            <VSidebarGroup
                                v-else
                                ref="sideBar"
                                v-slot="parentLink"
                                :activeCondition="
                                    $page.url.split('/')[2] ===
                                    getUrlPathName(route.submenu[0].url).split(
                                        '/'
                                    )[2]
                                "
                                class="cursor-pointer"
                            >
                                <a
                                    class="block p-2 truncate transition duration-150 text-slate-200 hover:text-white"
                                    :class="
                                        $page.url.split('/')[2] ===
                                            getUrlPathName(
                                                route.submenu[0].url
                                            ).split('/')[2] &&
                                        'hover:text-slate-200'
                                    "
                                    @click.prevent="parentLink.handleClick()"
                                >
                                    <div
                                        class="flex items-center justify-between"
                                    >
                                        <div class="flex items-center">
                                            <component
                                                :is="icons[route.icon]"
                                                :isActive="
                                                    $page.url.split('/')[2] ===
                                                    getUrlPathName(
                                                        route.submenu[0].url
                                                    ).split('/')[2]
                                                "
                                            >
                                            </component>
                                            <span
                                                class="ml-3 text-sm font-medium duration-200 lg:opacity-0 lg:sidebar-expanded:opacity-100 2xl:opacity-100"
                                                >{{ route.text }}</span
                                            >
                                        </div>
                                        <!-- Icon -->
                                        <div class="flex ml-2 shrink-0">
                                            <svg
                                                class="w-3 h-3 ml-1 fill-current shrink-0 text-slate-400"
                                                :class="
                                                    parentLink.expanded &&
                                                    'transform rotate-180'
                                                "
                                                viewBox="0 0 12 12"
                                            >
                                                <path
                                                    d="M5.9 11.4L.5 6l1.4-1.4 4 4 4-4L11.3 6z"
                                                />
                                            </svg>
                                        </div>
                                    </div>
                                </a>
                                <div
                                    class="lg:hidden lg:sidebar-expanded:block 2xl:block"
                                >
                                    <ul
                                        class="pl-9"
                                        :class="
                                            !parentLink.expanded && 'hidden'
                                        "
                                    >
                                        <div
                                            v-for="(
                                                item, index
                                            ) in route.submenu"
                                            :key="index"
                                            class="last:pb-2"
                                        >
                                            <Link :href="item.url" :key="item.url">
                                                <li>
                                                    <span
                                                        class="block py-1 truncate transition duration-150 text-slate-300 hover:text-white"
                                                        :class="
                                                            $page.url.split(
                                                                '/'
                                                            )[3] ===
                                                                getUrlPathName(
                                                                    item.url
                                                                ).split(
                                                                    '/'
                                                                )[3] &&
                                                            $page.url.split(
                                                                '/'
                                                            )[2] ===
                                                                getUrlPathName(
                                                                    route
                                                                        .submenu[0]
                                                                        .url
                                                                ).split(
                                                                    '/'
                                                                )[2] &&
                                                            '!text-sky-300 font-semibold'
                                                        "
                                                    >
                                                        <span
                                                            class="ml-2 text-xs font-medium duration-200 lg:opacity-0 lg:sidebar-expanded:opacity-100 2xl:opacity-100"
                                                            >{{
                                                                item.text
                                                            }}</span
                                                        >
                                                    </span>
                                                </li>
                                            </Link>
                                        </div>
                                    </ul>
                                </div>
                            </VSidebarGroup>
                        </div>
                    </ul>
                </div>
            </div>

            <!-- Sidebar Footer -->
            <div v-if="sidebarExpanded" class="mt-auto pt-6 pb-2 text-center border-t border-white/10">
                <VMarkaWordmark class="h-5 w-auto mx-auto text-white/90" />
                <div class="text-[10px] text-sky-200/70 mt-1">
                    By Arsalynk® 2026
                </div>
            </div>
        </div>
    </div>
</template>
