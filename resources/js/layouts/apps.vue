<script setup>
import axios from "axios";
import { ref, computed, watch, onMounted, onUnmounted } from "vue";
import { notify } from "notiwind";
import { array } from "vue-types";
import { router, usePage } from "@inertiajs/vue3";
import VSidebar from "@/components/VSidebar/index.vue";
import VHeader from "@/components/VHeader/index.vue";
import VNotification from "@/components/VNotification/Index.vue";

const sidebarOpen = ref(true);
const isNavigating = ref(false);
let removeStartListener = null;
let removeFinishListener = null;

onMounted(() => {
    removeStartListener = router.on("start", () => {
        isNavigating.value = true;
    });
    removeFinishListener = router.on("finish", () => {
        isNavigating.value = false;
    });
});

onUnmounted(() => {
    removeStartListener?.();
    removeFinishListener?.();
});
const user = computed(() => usePage().props.admin_data);
const userRole = computed(() => usePage().props.admin_role);
const flashMessage = computed(() => usePage().props.flash);
const companyContext = computed(() => usePage().props.company_context || null);
const activeCompany = computed(() => companyContext.value?.active_company || null);
const activeAppExperience = computed(() => usePage().props.activeAppExperience || null);

const logoutSubmit = async () => {
    axios
        .post(route("logout"))
        .then((res) => {
            window.location.reload();
            router.push("/");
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

const props = defineProps({
    modules: array(),
});

watch(flashMessage, (value) => {
    if (value) {
        if (value?.error) {
            notify(
                {
                    type: "error",
                    group: "top",
                    text: value.error,
                },
                4000
            );
        }

        if (value?.warning) {
            notify(
                {
                    type: "warning",
                    group: "top",
                    text: value.warning,
                },
                4000
            );
        }
    }
});
</script>

<template>
    <!-- Thin Inertia Navigation Indicator -->
    <div
        v-if="isNavigating"
        class="fixed top-0 left-0 right-0 z-50 h-0.5 bg-[#0876CD] animate-pulse"
    />
    <VNotification />
    <div class="flex h-screen overflow-hidden font-sans bg-slate-50 text-slate-900">
        <VSidebar
            :sidebarOpen="sidebarOpen"
            @close-sidebar="sidebarOpen = false"
            :module="modules"
        />
        <div
            class="relative flex flex-col flex-1 min-w-0 overflow-y-auto overflow-x-hidden"
        >
            <VHeader
                :sidebarOpen="sidebarOpen"
                @toggle-sidebar="sidebarOpen = !sidebarOpen"
                @logout="logoutSubmit"
                :user="user"
                :userRole="userRole"
            />
            <main class="flex-1 min-w-0 bg-slate-50">
                <!-- Active Multi-Company Tenant Boundary Strip -->
                <div
                    v-if="activeCompany"
                    class="bg-white/90 border-b border-slate-200/80 px-4 sm:px-6 lg:px-8 py-2"
                >
                    <div class="max-w-[1600px] mx-auto flex flex-wrap items-center justify-between gap-2 text-xs">
                        <div class="flex flex-wrap items-center gap-2">
                            <span
                                class="inline-flex items-center gap-1.5 px-2.5 py-0.5 rounded-full font-semibold"
                                :class="
                                    String(activeCompany.id) === 'all'
                                        ? 'bg-amber-50 text-amber-800 border border-amber-200'
                                        : 'bg-emerald-50 text-emerald-800 border border-emerald-200'
                                "
                            >
                                <span
                                    class="w-1.5 h-1.5 rounded-full"
                                    :class="String(activeCompany.id) === 'all' ? 'bg-amber-500' : 'bg-emerald-500'"
                                ></span>
                                {{
                                    String(activeCompany.id) === "all"
                                        ? "Mode Global Super Admin"
                                        : "Isolasi Data Tenant Aktif"
                                }}
                            </span>
                            <span class="text-slate-600">
                                Workspace:
                                <strong class="text-[#163D64] font-bold">{{ activeCompany.name }}</strong>
                                <span v-if="activeCompany.code && activeCompany.code !== 'ALL'" class="text-slate-400">
                                    ({{ activeCompany.code }})
                                </span>
                            </span>
                            <span
                                v-if="activeAppExperience?.blueprint_name"
                                class="hidden sm:inline-flex items-center px-2.5 py-0.5 rounded-md bg-[#E7F2FF] text-[#163D64] font-bold text-[11px] border border-sky-200"
                            >
                                Aplikasi: {{ activeAppExperience.blueprint_name }}
                            </span>
                            <span
                                v-if="activeCompany.industry_profile && activeCompany.industry_profile !== 'MULTI_COMPANY'"
                                class="hidden md:inline-flex items-center px-2 py-0.5 rounded-md bg-slate-100 text-slate-700 font-semibold text-[11px] border border-slate-200"
                            >
                                Profil: {{ activeCompany.industry_profile }}
                            </span>
                            <span
                                v-if="user?.department"
                                class="hidden md:inline-flex items-center px-2 py-0.5 rounded-md bg-sky-50 text-[#163D64] font-medium text-[11px] border border-sky-200/70"
                            >
                                {{ user.department }}{{ user.division ? ` · ${user.division}` : "" }}
                            </span>
                        </div>

                        <div class="flex items-center gap-3">
                            <span class="hidden lg:inline text-[11px] text-slate-400">
                                {{
                                    String(activeCompany.id) === "all"
                                        ? "Menampilkan data gabungan seluruh entitas perusahaan"
                                        : `Seluruh data pengiriman, armada, driver & user dibatasi hanya untuk ${activeCompany.name}`
                                }}
                            </span>
                            <a
                                v-if="companyContext?.is_super_admin || companyContext?.is_company_admin"
                                href="/admin/companies"
                                class="inline-flex items-center gap-1 px-2.5 py-1 rounded-full bg-[#E7F2FF] hover:bg-sky-100 text-[#163D64] font-semibold text-[11px] transition-colors"
                            >
                                Kelola Perusahaan & Akses Tim →
                            </a>
                        </div>
                    </div>
                </div>

                <div
                    class="px-4 sm:px-6 lg:px-8 pt-5 pb-8 w-full max-w-[1600px] mx-auto min-h-[calc(100vh-100px)]"
                >
                    <slot />
                </div>
            </main>
        </div>
    </div>
</template>
