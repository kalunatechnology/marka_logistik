<script setup>
import UserMenu from "@/components/VDropdownProfile/index.vue";
import { Link, usePage, router } from "@inertiajs/vue3";
import { bool, object, array } from "vue-types";
import VBell from "../src/icons/solid/VBell.vue";
import VTruck from "../src/icons/solid/VTruck.vue";
import axios from "axios";
import { ref, computed, onMounted, onUnmounted } from "vue";
import { notify } from "notiwind";
import debounce from "@/composables/debounce";
import {
    BuildingOffice2Icon,
    LockClosedIcon,
    ChevronDownIcon,
    MagnifyingGlassIcon,
    CheckIcon,
    GlobeAltIcon,
    ShieldCheckIcon,
} from "@heroicons/vue/24/outline";

const props = defineProps({
    sidebarOpen: bool(),
    user: object().def({}),
    userRole: array().def([]),
});

const emit = defineEmits(["toggle-sidebar", "logout"]);

const total = ref(0);
const incident = ref(0);
const quickSearch = ref("");
const isCompanyDropdownOpen = ref(false);
const companyDropdownRef = ref(null);

const companyContext = computed(() => usePage().props.company_context || null);
const activeCompany = computed(() => companyContext.value?.active_company || null);

const getExpiredData = debounce(async () => {
    try {
        const response = await axios.get(route("dashboard.expiredtrailer"), {});
        total.value = response.data.data.total_all;
        incident.value = response.data.data.incident_report;
    } catch (error) {
        // silent on background poll
    }
}, 500);

const selectCompanyContext = async (companyId, companyName = "") => {
    isCompanyDropdownOpen.value = false;
    try {
        await axios.post(route("companies.switch"), { company_id: companyId });
        notify(
            {
                type: "success",
                group: "top",
                text:
                    companyId === "all"
                        ? "Context Global (Semua Perusahaan) aktif"
                        : `Company aktif: ${companyName}`,
            },
            2000
        );
        window.location.reload();
    } catch (e) {
        notify(
            {
                type: "error",
                group: "top",
                text: e?.response?.data?.meta?.message || "Gagal mengganti perusahaan",
            },
            2500
        );
    }
};

const handleQuickSearch = () => {
    if (!quickSearch.value.trim()) return;
    router.visit(route("deliveries.actived.index", { search: quickSearch.value.trim() }));
};

const handleOutsideClick = (event) => {
    if (
        companyDropdownRef.value &&
        !companyDropdownRef.value.contains(event.target)
    ) {
        isCompanyDropdownOpen.value = false;
    }
};

onMounted(() => {
    getExpiredData();
    document.addEventListener("mousedown", handleOutsideClick);
});

onUnmounted(() => {
    document.removeEventListener("mousedown", handleOutsideClick);
});
</script>

<template>
    <header class="sticky top-0 bg-white border-b border-slate-200/80 z-30 shadow-2xs">
        <div class="px-4 sm:px-6 lg:px-8">
            <div class="flex items-center justify-between h-16 gap-3">
                <!-- Left: Hamburger + Custom ERP Company Popover Switcher + Language + Search -->
                <div class="flex items-center gap-2.5 sm:gap-3 min-w-0 flex-1">
                    <button
                        class="text-slate-500 hover:text-slate-600 lg:hidden shrink-0 p-1.5 rounded-lg hover:bg-slate-100"
                        @click.stop="emit('toggle-sidebar')"
                        aria-controls="sidebar"
                        :aria-expanded="sidebarOpen"
                    >
                        <span class="sr-only">Open sidebar</span>
                        <svg class="w-5 h-5 fill-current" viewBox="0 0 24 24">
                            <rect x="4" y="5" width="16" height="2" />
                            <rect x="4" y="11" width="16" height="2" />
                            <rect x="4" y="17" width="16" height="2" />
                        </svg>
                    </button>

                    <!-- Multi-Company Selector Box (Matches ERP Topbar.tsx custom dropdown without double native select arrow) -->
                    <div
                        v-if="activeCompany"
                        ref="companyDropdownRef"
                        class="relative"
                    >
                        <!-- Super Admin Interactive Popover Trigger -->
                        <button
                            v-if="companyContext.is_super_admin"
                            type="button"
                            @click="isCompanyDropdownOpen = !isCompanyDropdownOpen"
                            class="flex items-center gap-2 h-9 px-3.5 rounded-full bg-white border border-slate-200 hover:border-sky-300 hover:bg-slate-50/70 text-xs shadow-2xs transition-all cursor-pointer"
                            :title="`Company context: ${activeCompany.name}`"
                        >
                            <BuildingOffice2Icon class="w-4 h-4 text-[#163D64] shrink-0" />
                            <span class="text-slate-500 font-medium hidden sm:inline">Company:</span>
                            <strong class="text-[#163D64] font-bold truncate max-w-[140px] sm:max-w-[200px]">
                                {{ activeCompany.name }}
                            </strong>
                            <span class="hidden lg:inline-flex items-center px-2 py-0.5 rounded-full text-[10px] font-bold bg-[#E7F2FF] text-[#163D64]">
                                Admin Pick
                            </span>
                            <ChevronDownIcon
                                class="w-3.5 h-3.5 text-slate-500 shrink-0 transition-transform duration-150"
                                :class="isCompanyDropdownOpen ? 'rotate-180 text-[#163D64]' : ''"
                            />
                        </button>

                        <!-- Company Admin / Team Member Locked Company Pill -->
                        <div
                            v-else
                            class="flex items-center gap-2 h-9 px-3.5 rounded-full bg-[#E7F2FF]/70 border border-[#BAE6FD]/70 text-xs"
                            :title="`Akun Anda terikat resmi dan terisolasi ke ${activeCompany.name}`"
                        >
                            <BuildingOffice2Icon class="w-4 h-4 text-[#163D64] shrink-0" />
                            <span class="text-slate-500 font-medium hidden sm:inline">Company:</span>
                            <strong class="text-[#163D64] font-bold truncate max-w-[150px] sm:max-w-[220px]">
                                {{ activeCompany.name }}
                            </strong>
                            <span
                                v-if="activeCompany.code"
                                class="hidden md:inline-flex items-center px-1.5 py-0.5 rounded text-[10px] font-bold bg-white/90 text-[#163D64] border border-sky-200"
                            >
                                {{ activeCompany.code }}
                            </span>
                            <LockClosedIcon class="w-3.5 h-3.5 text-[#163D64] shrink-0" />
                        </div>

                        <!-- Super Admin Floating Company Context Dropdown Card -->
                        <div
                            v-if="companyContext.is_super_admin && isCompanyDropdownOpen"
                            class="absolute left-0 mt-2 w-80 bg-white rounded-2xl border border-slate-200 shadow-xl p-2.5 z-50"
                        >
                            <div class="px-2.5 py-1.5 border-b border-slate-100">
                                <div class="text-[10px] font-bold text-slate-400 uppercase tracking-wider">
                                    Pilih Context Company
                                </div>
                                <div class="text-[11px] text-slate-500 mt-0.5">
                                    Isolasi data seluruh halaman menyesuaikan PT aktif
                                </div>
                            </div>

                            <div class="flex flex-col gap-1 mt-1.5 max-h-64 overflow-y-auto">
                                <!-- Option 0: Global All Companies -->
                                <button
                                    type="button"
                                    @click="selectCompanyContext('all', 'Global · Semua Perusahaan')"
                                    class="w-full text-left p-2.5 rounded-xl text-xs flex items-center justify-between transition-colors"
                                    :class="
                                        String(activeCompany.id) === 'all'
                                            ? 'bg-[#E7F2FF] font-bold text-[#163D64]'
                                            : 'hover:bg-slate-50 text-slate-700'
                                    "
                                >
                                    <div class="flex items-center gap-2.5 min-w-0">
                                        <div class="w-7 h-7 rounded-lg bg-slate-100 text-[#163D64] flex items-center justify-center shrink-0">
                                            <GlobeAltIcon class="w-4 h-4" />
                                        </div>
                                        <div class="min-w-0">
                                            <div class="truncate">Global · Semua Perusahaan</div>
                                            <div class="text-[10px] font-normal text-slate-500">
                                                Agregasi lintas seluruh entitas
                                            </div>
                                        </div>
                                    </div>
                                    <CheckIcon
                                        v-if="String(activeCompany.id) === 'all'"
                                        class="w-4 h-4 text-[#163D64] shrink-0"
                                    />
                                </button>

                                <!-- Individual Tenant Companies -->
                                <button
                                    v-for="c in companyContext.companies"
                                    :key="c.id"
                                    type="button"
                                    @click="selectCompanyContext(c.id, c.name)"
                                    class="w-full text-left p-2.5 rounded-xl text-xs flex items-center justify-between transition-colors"
                                    :class="
                                        Number(activeCompany.id) === Number(c.id)
                                            ? 'bg-[#E7F2FF] font-bold text-[#163D64]'
                                            : 'hover:bg-slate-50 text-slate-700'
                                    "
                                >
                                    <div class="flex items-center gap-2.5 min-w-0">
                                        <div
                                            class="w-7 h-7 rounded-lg font-bold text-[10px] flex items-center justify-center shrink-0"
                                            :class="
                                                Number(activeCompany.id) === Number(c.id)
                                                    ? 'bg-[#163D64] text-white'
                                                    : 'bg-slate-100 text-[#163D64]'
                                            "
                                        >
                                            {{ c.code }}
                                        </div>
                                        <div class="min-w-0">
                                            <div class="truncate">{{ c.name }}</div>
                                            <div class="text-[10px] font-normal text-slate-500">
                                                Klasifikasi: {{ c.app_blueprint_code || "APP_3PL_UNIVERSAL" }} · {{ c.industry_profile }}
                                            </div>
                                        </div>
                                    </div>
                                    <CheckIcon
                                        v-if="Number(activeCompany.id) === Number(c.id)"
                                        class="w-4 h-4 text-[#163D64] shrink-0"
                                    />
                                </button>
                            </div>

                            <div class="mt-2 pt-2 border-t border-slate-100">
                                <Link
                                    href="/admin/companies"
                                    @click="isCompanyDropdownOpen = false"
                                    class="flex items-center justify-between px-2.5 py-1.5 rounded-lg text-[11px] font-semibold text-[#0876CD] hover:bg-sky-50 transition-colors"
                                >
                                    <span class="inline-flex items-center gap-1.5">
                                        <ShieldCheckIcon class="w-3.5 h-3.5" />
                                        Kelola Entitas & Team Access Control
                                    </span>
                                    <span>→</span>
                                </Link>
                            </div>
                        </div>
                    </div>

                    <!-- Language Pill (ID | EN visual parity with ERP) -->
                    <div class="hidden xl:inline-flex items-center gap-1 h-9 px-2 rounded-full bg-white border border-slate-200 text-[11px] font-semibold shadow-2xs">
                        <GlobeAltIcon class="w-3.5 h-3.5 text-[#163D64] ml-0.5" />
                        <span class="px-2 py-0.5 rounded-full bg-[#163D64] text-white text-[10px] font-bold">ID</span>
                        <span class="px-1.5 text-slate-400 text-[10px] font-bold">EN</span>
                    </div>

                    <!-- Global Quick Search Bar -->
                    <div class="hidden md:flex items-center relative max-w-xs w-full">
                        <MagnifyingGlassIcon class="w-4 h-4 text-slate-400 absolute left-3 pointer-events-none" />
                        <input
                            v-model="quickSearch"
                            @keyup.enter="handleQuickSearch"
                            type="text"
                            placeholder="Cari data, pengiriman, menu..."
                            class="w-full h-9 pl-9 pr-14 py-1.5 text-xs bg-slate-50 border border-slate-200 rounded-full focus:bg-white focus:outline-none focus:border-[#0876CD] shadow-2xs"
                        />
                        <span class="absolute right-2.5 px-1.5 py-0.5 text-[10px] font-medium text-slate-400 bg-white border border-slate-200 rounded">
                            Ctrl+K
                        </span>
                    </div>
                </div>

                <!-- Right: Alerts & User Profile -->
                <div class="flex items-center gap-3 shrink-0">
                    <Link :href="route('notification.abnormal')" class="relative p-1.5 rounded-full hover:bg-slate-100" title="Laporan Abnormal & Insiden">
                        <VTruck />
                        <span
                            v-if="incident > 0"
                            class="absolute flex items-center justify-center px-1 text-[10px] font-semibold text-white bg-red-500 rounded-full min-h-4 min-w-4 -right-1 -top-1"
                        >
                            {{ incident }}
                        </span>
                    </Link>
                    <Link :href="route('notification.abnormal')" class="relative p-1.5 rounded-full hover:bg-slate-100" title="Peringatan Dokumen Armada & SIM">
                        <VBell />
                        <span
                            v-if="total > 0"
                            class="absolute flex items-center justify-center px-1 text-[10px] font-semibold text-white bg-red-500 rounded-full min-h-4 min-w-4 -right-1 -top-1"
                        >
                            {{ total }}
                        </span>
                    </Link>

                    <div class="h-6 border-l border-slate-200"></div>

                    <UserMenu
                        align="left"
                        @logout-click="emit('logout')"
                        :user="user"
                        :userRole="userRole"
                    />
                </div>
            </div>
        </div>
    </header>
</template>
