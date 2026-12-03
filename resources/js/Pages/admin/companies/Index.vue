<script>
export default {
    layout: AppLayout,
};
</script>
<script setup>
import { ref, computed, watch } from "vue";
import axios from "axios";
import { Head, router } from "@inertiajs/vue3";
import { notify } from "notiwind";
import { object, string } from "vue-types";
import AppLayout from "@/layouts/apps.vue";
import VDialog from "@/components/VDialog/index.vue";
import {
    ShieldCheckIcon,
    UserPlusIcon,
    ArrowPathIcon,
    UserGroupIcon,
    BuildingOffice2Icon,
    MagnifyingGlassIcon,
    CheckCircleIcon,
    PlusIcon,
    AdjustmentsHorizontalIcon,
    Squares2X2Icon,
    PencilSquareIcon,
    LockClosedIcon,
    TruckIcon,
} from "@heroicons/vue/24/outline";

const props = defineProps({
    title: string(),
    additional: object(),
});

const activeTab = ref(props.additional?.is_super_admin ? "companies" : "team_access"); // 'companies' | 'blueprints' | 'team_access' | 'org_units' | 'entitlements'
const searchMember = ref("");
const filterCompanyId = ref("ALL");
const filterAdminOnly = ref(false);
const filterDept = ref("ALL");
const searchCompany = ref("");
const filterCompanyBlueprint = ref("ALL");
const blueprintTargetCompanyId = ref(props.additional?.active_company?.id || props.additional?.companies?.[0]?.id || null);
const isSaving = ref(false);
const showCreateCompanyModal = ref(false);
const showEditCompanyModal = ref(false);
const showInviteModal = ref(false);
const showOrgUnitModal = ref(false);
const orgUnitType = ref("department");
const orgUnitName = ref("");

const activeCompany = computed(() => props.additional?.active_company || null);
const activeCompanyStats = computed(() => props.additional?.active_company_stats || null);
const teamMembers = computed(() => props.additional?.team_members || []);
const beyondCompanyUsers = computed(() => props.additional?.beyond_company_users || []);
const roleLabels = computed(() => props.additional?.role_labels || {});
const moduleCatalog = computed(() => props.additional?.module_catalog || []);
const companies = computed(() => props.additional?.companies || []);

const entitlementCompanyId = ref(activeCompany.value?.id || companies.value[0]?.id || null);
const entitlementCompany = computed(
    () =>
        companies.value.find((c) => Number(c.id) === Number(entitlementCompanyId.value)) ||
        companies.value[0] ||
        activeCompany.value
);

const selectedMemberId = ref(teamMembers.value[0]?.id || null);

const selectedMember = computed(
    () =>
        teamMembers.value.find((m) => m.id === selectedMemberId.value) ||
        teamMembers.value[0] ||
        null
);

const editForm = ref({
    company_id: null,
    department: "",
    division: "",
    role: "",
    roles: [],
    is_company_admin: false,
    allowed_modules: [],
});

const syncEditForm = (member) => {
    if (!member) return;
    editForm.value = {
        company_id: member.company_id || activeCompany.value?.id || null,
        department: member.department || "",
        division: member.division || "",
        role: member.primary_role || "user",
        roles:
            Array.isArray(member.roles) && member.roles.length > 0
                ? [...member.roles]
                : [member.primary_role || "user"],
        is_company_admin: Boolean(member.is_company_admin),
        allowed_modules: [...(member.allowed_modules || [])],
    };
};

const onPrimaryRoleChange = () => {
    const chosen = editForm.value.role;
    if (!chosen) return;
    if (editForm.value.roles.length <= 1) {
        editForm.value.roles = [chosen];
    } else {
        const rest = editForm.value.roles.filter((r) => r !== chosen);
        editForm.value.roles = [chosen, ...rest];
    }
    editForm.value.is_company_admin = editForm.value.roles.includes("company admin");
};

const onCompanyAdminToggle = () => {
    if (editForm.value.is_company_admin) {
        if (!editForm.value.roles.includes("company admin")) {
            editForm.value.roles.unshift("company admin");
        }
        editForm.value.role = "company admin";
    } else {
        editForm.value.roles = editForm.value.roles.filter((r) => r !== "company admin");
        if (editForm.value.roles.length === 0) {
            editForm.value.roles = ["admin planner"];
        }
        editForm.value.role = editForm.value.roles[0];
    }
};

const toggleMemberRole = (roleName) => {
    const idx = editForm.value.roles.indexOf(roleName);
    if (idx >= 0) {
        if (editForm.value.roles.length > 1) {
            editForm.value.roles.splice(idx, 1);
        }
    } else {
        editForm.value.roles.push(roleName);
    }
    editForm.value.role = editForm.value.roles[0] || "user";
    editForm.value.is_company_admin = editForm.value.roles.includes("company admin");
};

const removeOrgUnit = async (type, name) => {
    try {
        const res = await axios.post(route("companies.org-unit.remove"), { type, name });
        notify({ type: "success", group: "top", text: res.data.meta.message }, 2000);
        router.reload({ only: ["additional"] });
    } catch (e) {
        notify({ type: "error", group: "top", text: "Gagal menghapus unit organisasi" }, 2500);
    }
};

watch(
    selectedMember,
    (val) => {
        syncEditForm(val);
    },
    { immediate: true }
);

const rolesForCompany = (companyId) => {
    const map = props.additional?.roles_by_company || {};
    if (companyId && map[companyId]) {
        return map[companyId];
    }
    return props.additional?.available_roles || [];
};

const companyById = (companyId) =>
    companies.value.find((c) => Number(c.id) === Number(companyId)) || activeCompany.value || null;

const filteredMembers = computed(() => {
    const q = searchMember.value.trim().toLowerCase();
    return teamMembers.value.filter((m) => {
        const matchSearch =
            !q ||
            m.name?.toLowerCase().includes(q) ||
            m.email?.toLowerCase().includes(q) ||
            m.company_name?.toLowerCase().includes(q) ||
            m.company_code?.toLowerCase().includes(q);
        const matchCompany =
            filterCompanyId.value === "ALL" ||
            Number(m.company_id) === Number(filterCompanyId.value);
        const matchAdmin = !filterAdminOnly.value || Boolean(m.is_company_admin);
        return matchSearch && matchCompany && matchAdmin;
    });
});

const filteredCompanies = computed(() => {
    const q = searchCompany.value.trim().toLowerCase();
    return companies.value.filter((c) => {
        const matchSearch =
            !q ||
            c.name?.toLowerCase().includes(q) ||
            c.code?.toLowerCase().includes(q) ||
            c.industry_profile?.toLowerCase().includes(q);
        const matchBp =
            filterCompanyBlueprint.value === "ALL" ||
            (c.app_blueprint_code || "APP_3PL_UNIVERSAL") === filterCompanyBlueprint.value;
        return matchSearch && matchBp;
    });
});

const blueprintTargetCompany = computed(
    () =>
        companies.value.find((c) => Number(c.id) === Number(blueprintTargetCompanyId.value)) ||
        activeCompany.value ||
        companies.value[0] ||
        null
);

const totalOrgUnits = computed(() => {
    const depts = activeCompany.value?.departments?.length || 0;
    const divs = activeCompany.value?.divisions?.length || 0;
    return depts + divs;
});

const orgUnitsWithCount = computed(() => {
    const depts = (activeCompany.value?.departments || []).map((name, idx) => ({
        code: `DEPT-${String(idx + 1).padStart(2, "0")}`,
        name,
        type: "department",
        typeLabel: "DEPARTMENT / COST CENTER",
        memberCount: teamMembers.value.filter((m) => m.department === name).length,
    }));
    const divs = (activeCompany.value?.divisions || []).map((name, idx) => ({
        code: `DIV-${String(idx + 1).padStart(2, "0")}`,
        name,
        type: "division",
        typeLabel: "DIVISION OPERASIONAL",
        memberCount: teamMembers.value.filter((m) => m.division === name).length,
    }));
    return [...depts, ...divs];
});

const approvedModulesCatalog = computed(() => {
    const approved = activeCompany.value?.enabled_modules || [];
    return moduleCatalog.value.map((mod) => ({
        ...mod,
        approved: approved.includes(mod.key),
    }));
});

const toggleMemberModule = (key, isApproved) => {
    if (!isApproved) return;
    const idx = editForm.value.allowed_modules.indexOf(key);
    if (idx >= 0) {
        editForm.value.allowed_modules.splice(idx, 1);
    } else {
        editForm.value.allowed_modules.push(key);
    }
};

const selectAllApprovedForMember = () => {
    editForm.value.allowed_modules = [...(activeCompany.value?.enabled_modules || [])];
};

const saveMemberAccess = async () => {
    if (!selectedMember.value || isSaving.value) return;
    isSaving.value = true;
    try {
        const res = await axios.post(
            route("companies.team.access", { userId: selectedMember.value.id }),
            editForm.value
        );
        notify({ type: "success", group: "top", text: res.data.meta.message }, 2500);
        router.reload({ only: ["additional"] });
    } catch (e) {
        notify(
            {
                type: "error",
                group: "top",
                text: e?.response?.data?.message || "Gagal menyimpan akses anggota",
            },
            2500
        );
    } finally {
        isSaving.value = false;
    }
};

// Invite User Form
const inviteForm = ref({
    company_id: null,
    name: "",
    email: "",
    password: "password",
    role: "admin planner",
    department: "",
    division: "",
    is_company_admin: false,
});

const openInviteModal = () => {
    const defaultCompanyId =
        filterCompanyId.value !== "ALL"
            ? Number(filterCompanyId.value)
            : activeCompany.value?.id || companies.value[0]?.id || null;
    inviteForm.value = {
        company_id: defaultCompanyId,
        name: "",
        email: "",
        password: "password",
        role: "admin planner",
        department: activeCompany.value?.departments?.[0] || "Operasional & Dispatch",
        division: activeCompany.value?.divisions?.[0] || "Divisi Utama",
        is_company_admin: false,
    };
    showInviteModal.value = true;
};

const submitInvite = async () => {
    isSaving.value = true;
    try {
        const res = await axios.post(route("companies.team.invite"), inviteForm.value);
        notify({ type: "success", group: "top", text: res.data.meta.message }, 2500);
        showInviteModal.value = false;
        router.reload({ only: ["additional"] });
    } catch (e) {
        notify(
            {
                type: "error",
                group: "top",
                text: e?.response?.data?.message || "Gagal mengundang user baru",
            },
            2500
        );
    } finally {
        isSaving.value = false;
    }
};

// Beyond Company User Modal (Super Admin)
const showBeyondUserModal = ref(false);
const editingBeyondUser = ref(null);
const beyondUserForm = ref({
    name: "",
    email: "",
    phone_number: "",
    password: "password",
    role: "super admin",
});

const openCreateBeyondUser = () => {
    editingBeyondUser.value = null;
    beyondUserForm.value = {
        name: "",
        email: "",
        phone_number: "",
        password: "password",
        role: "super admin",
    };
    showBeyondUserModal.value = true;
};

const openEditBeyondUser = (u) => {
    editingBeyondUser.value = u;
    beyondUserForm.value = {
        name: u.name || "",
        email: u.email || "",
        phone_number: u.phone_number || "",
        password: "",
        role: u.primary_role || "super admin",
    };
    showBeyondUserModal.value = true;
};

const submitBeyondUser = async () => {
    if (isSaving.value) return;
    isSaving.value = true;
    try {
        const url = editingBeyondUser.value
            ? route("companies.beyond-users.update", { userId: editingBeyondUser.value.id })
            : route("companies.beyond-users.store");
        const res = await axios.post(url, beyondUserForm.value);
        notify({ type: "success", group: "top", text: res.data.meta.message }, 2500);
        showBeyondUserModal.value = false;
        router.reload({ only: ["additional"] });
    } catch (e) {
        notify(
            {
                type: "error",
                group: "top",
                text: e?.response?.data?.message || "Gagal menyimpan User Beyond Company",
            },
            2500
        );
    } finally {
        isSaving.value = false;
    }
};

const deleteBeyondUser = async (u) => {
    if (!confirm(`Hapus Super Admin "${u.name}"?`)) return;
    try {
        const res = await axios.post(route("companies.beyond-users.delete", { userId: u.id }));
        notify({ type: "success", group: "top", text: res.data.meta.message }, 2500);
        router.reload({ only: ["additional"] });
    } catch (e) {
        notify(
            {
                type: "error",
                group: "top",
                text: e?.response?.data?.message || "Gagal menghapus User Beyond Company",
            },
            2500
        );
    }
};

// Org Unit Modal
const openOrgUnitModal = (type) => {
    orgUnitType.value = type;
    orgUnitName.value = "";
    showOrgUnitModal.value = true;
};

const submitOrgUnit = async () => {
    if (!orgUnitName.value.trim()) return;
    isSaving.value = true;
    try {
        const res = await axios.post(route("companies.org-unit"), {
            type: orgUnitType.value,
            name: orgUnitName.value.trim(),
        });
        notify({ type: "success", group: "top", text: res.data.meta.message }, 2500);
        showOrgUnitModal.value = false;
        router.reload({ only: ["additional"] });
    } catch (e) {
        notify({ type: "error", group: "top", text: "Gagal menambah unit organisasi" }, 2500);
    } finally {
        isSaving.value = false;
    }
};

// Super Admin: Create & Edit Company
const newCompanyForm = ref({
    name: "",
    code: "",
    industry_profile: "FTL_TRUCKING",
    app_blueprint_code: "APP_3PL_UNIVERSAL",
    email: "",
    phone: "",
    address: "",
    admin_name: "",
    admin_email: "",
    admin_password: "password",
    enabled_modules: ["dashboard", "deliveries", "fleet_hr", "master_data", "incident_audit", "settings"],
});

const editCompanyForm = ref({
    id: null,
    name: "",
    code: "",
    industry_profile: "FTL_TRUCKING",
    app_blueprint_code: "APP_3PL_UNIVERSAL",
    email: "",
    phone: "",
    address: "",
    is_active: true,
    enabled_modules: [],
});

const openEditCompanyModal = (comp) => {
    editCompanyForm.value = {
        id: comp.id,
        name: comp.name || "",
        code: comp.code || "",
        industry_profile: comp.industry_profile || "FTL_TRUCKING",
        app_blueprint_code: comp.app_blueprint_code || "APP_3PL_UNIVERSAL",
        email: comp.email || "",
        phone: comp.phone || "",
        address: comp.address || "",
        is_active: Boolean(comp.is_active),
        enabled_modules: [...(comp.enabled_modules || [])],
    };
    showEditCompanyModal.value = true;
};

const submitCreateCompany = async () => {
    isSaving.value = true;
    try {
        const res = await axios.post(route("companies.store"), newCompanyForm.value);
        notify({ type: "success", group: "top", text: res.data.meta.message }, 2500);
        showCreateCompanyModal.value = false;
        window.location.reload();
    } catch (e) {
        notify(
            {
                type: "error",
                group: "top",
                text: e?.response?.data?.message || "Gagal membuat perusahaan baru",
            },
            2500
        );
    } finally {
        isSaving.value = false;
    }
};

const submitEditCompany = async () => {
    if (!editCompanyForm.value.id) return;
    isSaving.value = true;
    try {
        const res = await axios.post(
            route("companies.update", { id: editCompanyForm.value.id }),
            editCompanyForm.value
        );
        notify({ type: "success", group: "top", text: res.data.meta.message }, 2500);
        showEditCompanyModal.value = false;
        router.reload({ only: ["additional"] });
    } catch (e) {
        notify(
            {
                type: "error",
                group: "top",
                text: e?.response?.data?.message || "Gagal memperbarui perusahaan",
            },
            2500
        );
    } finally {
        isSaving.value = false;
    }
};

const switchActiveCompany = async (companyId, targetTab = "team_access") => {
    await axios.post(route("companies.switch"), { company_id: companyId });
    activeTab.value = targetTab;
    window.location.reload();
};

const openEntitlementForCompany = (comp) => {
    entitlementCompanyId.value = comp.id;
    activeTab.value = "entitlements";
};

const toggleCompanyApprovedModule = async (company, modKey) => {
    const current = [...(company.enabled_modules || [])];
    const idx = current.indexOf(modKey);
    if (idx >= 0) {
        current.splice(idx, 1);
    } else {
        current.push(modKey);
    }
    try {
        const res = await axios.post(route("companies.update", { id: company.id }), {
            name: company.name,
            code: company.code,
            industry_profile: company.industry_profile,
            enabled_modules: current,
        });
        notify({ type: "success", group: "top", text: res.data.meta.message }, 2000);
        router.reload({ only: ["additional"] });
    } catch (e) {
        notify({ type: "error", group: "top", text: "Gagal memperbarui modul perusahaan" }, 2500);
    }
};

const applyBatchModulePreset = async (company, preset) => {
    if (!company) return;
    let modules = [];
    if (preset === "ALL") {
        modules = moduleCatalog.value.map((m) => m.key);
    } else if (preset === "STANDARD") {
        modules = ["dashboard", "deliveries", "fleet_hr", "master_data"];
    } else if (preset === "MINIMAL") {
        modules = ["dashboard", "deliveries"];
    }
    try {
        const res = await axios.post(route("companies.update", { id: company.id }), {
            name: company.name,
            code: company.code,
            industry_profile: company.industry_profile,
            app_blueprint_code: company.app_blueprint_code,
            enabled_modules: modules,
        });
        notify(
            {
                type: "success",
                group: "top",
                text: `Paket lisensi modul (${preset}) berhasil diterapkan ke ${company.name}`,
            },
            2200
        );
        router.reload({ only: ["additional"] });
    } catch (e) {
        notify({ type: "error", group: "top", text: "Gagal menerapkan preset modul" }, 2500);
    }
};

const assignBlueprintToCompany = async (company, blueprintCode) => {
    if (!company || !blueprintCode) return;
    isSaving.value = true;
    try {
        await axios.post(route("companies.update", { id: company.id }), {
            name: company.name,
            code: company.code,
            industry_profile: company.industry_profile,
            app_blueprint_code: blueprintCode,
            enabled_modules: company.enabled_modules,
        });
        notify(
            {
                type: "success",
                group: "top",
                text: `Klasifikasi aplikasi ${company.name} diubah ke ${blueprintCode}`,
            },
            2200
        );
        window.location.reload();
    } catch (e) {
        notify({ type: "error", group: "top", text: "Gagal mengubah klasifikasi perusahaan" }, 2500);
    } finally {
        isSaving.value = false;
    }
};

const openCreateWithBlueprint = (blueprintCode) => {
    newCompanyForm.value.app_blueprint_code = blueprintCode;
    showCreateCompanyModal.value = true;
};
</script>

<template>
    <Head :title="props.title" />

    <div class="space-y-6">
        <!-- Top Metric Stat Cards (Matching ERP CompanyManagement.tsx & TenantManagement.tsx) -->
        <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4">
            <div class="bg-white border border-slate-200/90 rounded-2xl p-5 shadow-2xs">
                <div class="flex items-center justify-between">
                    <span class="text-[11px] font-bold uppercase tracking-wider text-slate-400">
                        Entitas Perusahaan Aktif
                    </span>
                    <div class="w-9 h-9 rounded-xl bg-[#EEF2FF] text-[#163D64] flex items-center justify-center">
                        <BuildingOffice2Icon class="w-5 h-5" />
                    </div>
                </div>
                <div class="mt-2.5 flex items-center gap-2">
                    <p class="text-base font-extrabold text-slate-900 truncate">
                        {{ activeCompany?.name || "Global Workspace" }}
                    </p>
                    <span
                        v-if="activeCompany?.code"
                        class="px-2 py-0.5 text-[10px] font-bold rounded bg-[#163D64] text-white shrink-0"
                    >
                        {{ activeCompany.code }}
                    </span>
                </div>
                <div class="mt-1.5 flex items-center gap-1.5 text-xs text-emerald-700 font-semibold">
                    <LockClosedIcon class="w-3.5 h-3.5" />
                    <span>Isolasi Tenant Aktif ({{ activeCompany?.industry_profile || "MULTI" }})</span>
                </div>
            </div>

            <div class="bg-white border border-slate-200/90 rounded-2xl p-5 shadow-2xs">
                <div class="flex items-center justify-between">
                    <span class="text-[11px] font-bold uppercase tracking-wider text-slate-400">
                        Identitas Tim (PT Aktif)
                    </span>
                    <div class="w-9 h-9 rounded-xl bg-sky-50 text-[#0876CD] flex items-center justify-center">
                        <UserGroupIcon class="w-5 h-5" />
                    </div>
                </div>
                <p class="mt-2.5 text-2xl font-extrabold text-slate-900">
                    {{ teamMembers.length }}
                </p>
                <span class="mt-1 block text-xs text-slate-500">
                    User terdaftar khusus di {{ activeCompany?.code || "entitas ini" }}
                </span>
            </div>

            <div class="bg-white border border-slate-200/90 rounded-2xl p-5 shadow-2xs">
                <div class="flex items-center justify-between">
                    <span class="text-[11px] font-bold uppercase tracking-wider text-slate-400">
                        Unit Organisasi & Cost Center
                    </span>
                    <div class="w-9 h-9 rounded-xl bg-emerald-50 text-emerald-700 flex items-center justify-center">
                        <Squares2X2Icon class="w-5 h-5" />
                    </div>
                </div>
                <p class="mt-2.5 text-2xl font-extrabold text-slate-900">
                    {{ totalOrgUnits }}
                </p>
                <span class="mt-1 block text-xs text-slate-500">
                    {{ (activeCompany?.departments || []).length }} Departemen ·
                    {{ (activeCompany?.divisions || []).length }} Divisi
                </span>
            </div>

            <div class="bg-white border border-slate-200/90 rounded-2xl p-5 shadow-2xs">
                <div class="flex items-center justify-between">
                    <span class="text-[11px] font-bold uppercase tracking-wider text-slate-400">
                        Volume Data Terisolasi
                    </span>
                    <div class="w-9 h-9 rounded-xl bg-amber-50 text-amber-700 flex items-center justify-center">
                        <TruckIcon class="w-5 h-5" />
                    </div>
                </div>
                <p class="mt-2.5 text-lg font-extrabold text-slate-900">
                    {{ activeCompanyStats?.deliveries_count ?? 0 }} Trip ·
                    {{ activeCompanyStats?.trailers_count ?? 0 }} Armada
                </p>
                <span class="mt-1 block text-xs text-slate-500">
                    {{ activeCompanyStats?.drivers_count ?? 0 }} Driver terikat ke {{ activeCompany?.code }}
                </span>
            </div>
        </div>

        <!-- ERP Governance Navigation Tabs (Super Admin Only — Company Admin langsung fokus ke Team Access Control) -->
        <div v-if="additional?.is_super_admin" class="bg-white border border-slate-200/90 rounded-2xl p-2 shadow-2xs flex flex-wrap items-center justify-between gap-2">
            <div class="flex flex-wrap items-center gap-1.5">
                <button
                    type="button"
                    @click="activeTab = 'team_access'"
                    class="inline-flex items-center gap-2 px-4 py-2 rounded-xl text-xs font-bold transition-all"
                    :class="
                        activeTab === 'team_access'
                            ? 'bg-[#163D64] text-white shadow-2xs'
                            : 'text-slate-600 hover:bg-slate-100'
                    "
                >
                    <ShieldCheckIcon class="w-4 h-4" />
                    Team Access Control ({{ teamMembers.length }})
                </button>

                <button
                    v-if="additional?.is_super_admin"
                    type="button"
                    @click="activeTab = 'companies'"
                    class="inline-flex items-center gap-2 px-4 py-2 rounded-xl text-xs font-bold transition-all"
                    :class="
                        activeTab === 'companies'
                            ? 'bg-[#163D64] text-white shadow-2xs'
                            : 'text-slate-600 hover:bg-slate-100'
                    "
                >
                    <BuildingOffice2Icon class="w-4 h-4" />
                    Entitas Perusahaan ({{ companies.length }})
                </button>

                <button
                    v-if="additional?.is_super_admin"
                    type="button"
                    @click="activeTab = 'beyond_users'"
                    class="inline-flex items-center gap-2 px-4 py-2 rounded-xl text-xs font-bold transition-all"
                    :class="
                        activeTab === 'beyond_users'
                            ? 'bg-indigo-700 text-white shadow-2xs'
                            : 'text-slate-600 hover:bg-slate-100'
                    "
                >
                    <LockClosedIcon class="w-4 h-4" />
                    User Beyond Company ({{ beyondCompanyUsers.length }})
                </button>

                <button
                    v-if="additional?.is_super_admin"
                    type="button"
                    @click="activeTab = 'blueprints'"
                    class="inline-flex items-center gap-2 px-4 py-2 rounded-xl text-xs font-bold transition-all"
                    :class="
                        activeTab === 'blueprints'
                            ? 'bg-[#163D64] text-white shadow-2xs'
                            : 'text-slate-600 hover:bg-slate-100'
                    "
                >
                    <Squares2X2Icon class="w-4 h-4" />
                    Klasifikasi Aplikasi ({{ (additional?.app_blueprints || []).length }})
                </button>
            </div>

            <!-- Quick Company Target Switcher for Super Admin right inside Workspace -->
            <div v-if="additional?.is_super_admin" class="flex items-center gap-2 pr-2">
                <span class="text-[11px] font-semibold text-slate-400">Target PT:</span>
                <select
                    :value="activeCompany?.id"
                    @change="switchActiveCompany($event.target.value, activeTab)"
                    class="px-3 py-1.5 text-xs font-bold text-[#163D64] bg-[#E7F2FF]/70 border border-sky-200 rounded-xl focus:outline-none"
                >
                    <option v-for="c in companies" :key="c.id" :value="c.id">
                        {{ c.name }} ({{ c.code }})
                    </option>
                </select>
            </div>
        </div>

        <!-- ========================================================================= -->
        <!-- TAB 1: TEAM ACCESS CONTROL & WORKSPACE TERPADU (Matches ERP Screenshot)   -->
        <!-- ========================================================================= -->
        <div v-if="activeTab === 'team_access'" class="space-y-6">
            <!-- Hero Card: Team Access Control -->
            <div class="bg-white border border-slate-200/90 rounded-2xl p-6 sm:p-8 shadow-xs space-y-5">
                <div class="flex flex-wrap items-start justify-between gap-4">
                    <div class="space-y-3">
                        <div class="w-11 h-11 rounded-full bg-[#163D64] text-white flex items-center justify-center shadow-sm">
                            <ShieldCheckIcon class="w-6 h-6" />
                        </div>

                        <div>
                            <div class="flex flex-wrap items-center gap-2.5">
                                <h1 class="text-2xl sm:text-3xl font-extrabold text-slate-900 tracking-tight">
                                    Team access control
                                </h1>
                                <span
                                    v-if="activeCompany"
                                    class="inline-flex items-center gap-1.5 px-3 py-1 rounded-full text-xs font-bold bg-[#E7F2FF] text-[#163D64] border border-sky-200"
                                >
                                    <BuildingOffice2Icon class="w-3.5 h-3.5" />
                                    {{ activeCompany.name }} ({{ activeCompany.code }})
                                </span>
                            </div>
                            <p class="mt-1.5 text-sm text-slate-500 max-w-2xl leading-relaxed">
                                Pilih anggota tim, lalu tentukan akses operasional tanpa mengubah role utamanya. Hanya modul yang disetujui Super Admin yang tersedia.
                            </p>
                        </div>
                    </div>

                    <!-- Action Pill Buttons -->
                    <div class="flex flex-wrap items-center gap-2.5">
                        <button
                            v-if="additional?.is_super_admin"
                            type="button"
                            @click="activeTab = 'companies'"
                            class="inline-flex items-center gap-2 px-4 py-2 text-xs font-semibold rounded-full border border-slate-200 bg-white text-slate-700 hover:bg-slate-50 transition"
                        >
                            <BuildingOffice2Icon class="w-4 h-4 text-[#163D64]" />
                            Kelola Entitas PT ({{ companies.length }})
                        </button>

                        <button
                            type="button"
                            @click="openInviteModal"
                            class="inline-flex items-center gap-2 px-4 py-2 text-xs font-semibold rounded-full bg-[#163D64] text-white hover:bg-[#0876CD] shadow-xs transition"
                        >
                            <UserPlusIcon class="w-4 h-4" />
                            Invite user
                        </button>

                        <button
                            type="button"
                            @click="router.reload()"
                            class="inline-flex items-center gap-2 px-4 py-2 text-xs font-semibold rounded-full border border-slate-200 bg-white text-slate-700 hover:bg-slate-50 transition"
                        >
                            <ArrowPathIcon class="w-4 h-4" />
                            Refresh
                        </button>
                    </div>
                </div>

                <div class="border-t border-slate-100 pt-4">
                    <p class="text-xs text-slate-500">
                        Kelola user <strong>In Company</strong> dan hak akses role operasional untuk
                        <strong class="text-slate-700">
                            {{ additional?.is_global_view ? "Semua Perusahaan (Global)" : (activeCompany?.name || "Perusahaan Aktif") }}
                        </strong>.
                        Seluruh anggota tim di bawah ini terisolasi per perusahaan dan tidak dapat mengakses data perusahaan lain.
                    </p>
                </div>
            </div>

            <!-- Main Split Workspace: ANGGOTA TIM (Left) & Member Access Editor (Right) -->
            <div class="grid grid-cols-1 lg:grid-cols-12 gap-6">
                <!-- Left: Team Member List -->
                <div class="lg:col-span-4 bg-white border border-slate-200 rounded-2xl p-5 shadow-xs flex flex-col">
                    <div class="flex items-center justify-between mb-3">
                        <div>
                            <div class="text-[11px] font-bold uppercase tracking-wider text-slate-400">
                                ANGGOTA TIM ({{ additional?.is_global_view ? "SEMUA PT" : activeCompany?.code }})
                            </div>
                            <div class="text-sm font-bold text-slate-900">
                                {{ filteredMembers.length }} dari {{ teamMembers.length }} identitas aktif
                            </div>
                        </div>
                        <UserGroupIcon class="w-5 h-5 text-[#0876CD]" />
                    </div>

                    <div class="space-y-2 mb-4">
                        <div class="relative">
                            <MagnifyingGlassIcon class="w-4 h-4 text-slate-400 absolute left-3.5 top-1/2 -translate-y-1/2" />
                            <input
                                v-model="searchMember"
                                type="text"
                                placeholder="Cari nama, email, atau PT..."
                                class="w-full pl-9 pr-3 py-2 text-xs bg-slate-50 border border-slate-200 rounded-full focus:bg-white focus:outline-none focus:border-[#0876CD]"
                            />
                        </div>
                        <div v-if="additional?.is_super_admin && companies.length > 0" class="flex items-center gap-2">
                            <select
                                v-model="filterCompanyId"
                                class="flex-1 px-3 py-1.5 text-xs bg-slate-50 border border-slate-200 rounded-full text-slate-700 font-semibold focus:bg-white focus:outline-none focus:border-[#0876CD]"
                            >
                                <option value="ALL">Semua Perusahaan ({{ teamMembers.length }})</option>
                                <option v-for="c in companies" :key="c.id" :value="c.id">
                                    {{ c.name }} ({{ c.code }})
                                </option>
                            </select>
                            <button
                                type="button"
                                @click="filterAdminOnly = !filterAdminOnly"
                                class="px-2.5 py-1.5 text-[11px] font-bold rounded-full border transition shrink-0"
                                :class="
                                    filterAdminOnly
                                        ? 'bg-amber-100 text-amber-800 border-amber-300'
                                        : 'bg-white text-slate-600 border-slate-200 hover:bg-slate-50'
                                "
                            >
                                Admin PT
                            </button>
                        </div>
                    </div>

                    <div class="space-y-2 max-h-[540px] overflow-y-auto pr-1">
                        <button
                            v-for="member in filteredMembers"
                            :key="member.id"
                            type="button"
                            @click="selectedMemberId = member.id"
                            class="w-full text-left p-3 rounded-xl border transition flex items-start gap-3"
                            :class="
                                selectedMember?.id === member.id
                                    ? 'bg-[#E7F2FF]/70 border-[#0876CD] shadow-2xs'
                                    : 'bg-white border-slate-200/80 hover:bg-slate-50'
                            "
                        >
                            <div
                                class="w-9 h-9 rounded-full font-bold text-xs flex items-center justify-center shrink-0"
                                :class="
                                    selectedMember?.id === member.id
                                        ? 'bg-[#163D64] text-white'
                                        : 'bg-slate-100 text-slate-700'
                                "
                            >
                                {{ member.name?.charAt(0)?.toUpperCase() || "U" }}
                            </div>
                            <div class="min-w-0 flex-1">
                                <div class="flex items-center justify-between gap-1">
                                    <span class="text-xs font-bold text-slate-900 truncate">
                                        {{ member.name }}
                                    </span>
                                    <span
                                        v-if="member.is_company_admin"
                                        class="px-1.5 py-0.5 text-[10px] font-semibold rounded bg-amber-100 text-amber-800 shrink-0"
                                    >
                                        Admin PT
                                    </span>
                                </div>
                                <div class="text-[11px] text-slate-500 truncate">
                                    {{ member.email }}
                                </div>
                                <div class="mt-1.5 flex flex-wrap items-center gap-1 text-[10px] text-slate-500">
                                    <span class="px-1.5 py-0.5 rounded bg-slate-100 font-semibold text-[#163D64] uppercase">
                                        {{ member.primary_role }}
                                    </span>
                                    <span class="px-1.5 py-0.5 rounded bg-sky-50 text-[#0876CD] border border-sky-200 font-semibold truncate max-w-[170px]">
                                        {{ member.company_name || activeCompany?.name }} ({{ member.company_code || activeCompany?.code }})
                                    </span>
                                </div>
                            </div>
                        </button>
                    </div>
                </div>

                <!-- Right: Selected Team Member Access Editor -->
                <div class="lg:col-span-8 bg-white border border-slate-200 rounded-2xl p-6 shadow-xs space-y-6">
                    <div v-if="selectedMember" class="space-y-6">
                        <!-- Member Header & Save Buttons -->
                        <div class="flex flex-wrap items-start justify-between gap-4 pb-5 border-b border-slate-100">
                            <div>
                                <div class="flex flex-wrap items-center gap-2.5">
                                    <h2 class="text-lg font-extrabold text-slate-900">
                                        {{ selectedMember.name }}
                                    </h2>
                                    <span class="px-2.5 py-0.5 text-xs font-semibold rounded-full bg-emerald-50 text-emerald-700 border border-emerald-200">
                                        Aktif
                                    </span>
                                    <span
                                        v-if="editForm.is_company_admin"
                                        class="px-2.5 py-0.5 text-xs font-semibold rounded-full bg-sky-50 text-[#0876CD] border border-sky-200"
                                    >
                                        Company Administrator
                                    </span>
                                    <span class="px-2.5 py-0.5 text-[11px] font-bold rounded-full bg-[#E7F2FF] text-[#163D64] border border-sky-200">
                                        Perusahaan: {{ selectedMember.company_name || activeCompany?.name }} ({{ selectedMember.company_code || activeCompany?.code }})
                                    </span>
                                </div>
                                <p class="text-xs text-slate-500 mt-1">
                                    {{ selectedMember.email }} • Role:
                                    <strong class="uppercase text-slate-700">
                                        {{ editForm.roles?.join(", ") || selectedMember.primary_role }}
                                    </strong>
                                </p>
                            </div>

                            <div class="flex items-center gap-2.5">
                                <button
                                    type="button"
                                    @click="syncEditForm(selectedMember)"
                                    class="inline-flex items-center gap-1.5 px-4 py-2 text-xs font-semibold rounded-full border border-slate-200 bg-white text-slate-700 hover:bg-slate-50 transition"
                                >
                                    <ArrowPathIcon class="w-3.5 h-3.5" />
                                    Reset
                                </button>
                                <button
                                    type="button"
                                    :disabled="isSaving"
                                    @click="saveMemberAccess"
                                    class="inline-flex items-center gap-1.5 px-5 py-2 text-xs font-semibold rounded-full bg-[#163D64] text-white hover:bg-[#0876CD] disabled:opacity-50 transition shadow-xs"
                                >
                                    <CheckCircleIcon class="w-4 h-4" />
                                    {{ isSaving ? "Menyimpan..." : "Simpan Perubahan" }}
                                </button>
                            </div>
                        </div>

                        <!-- Role & Otoritas In Company -->
                        <div class="space-y-3">
                            <div class="text-xs font-bold uppercase tracking-wider text-slate-400">
                                Role & Otoritas User (In Company)
                            </div>
                            <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                                <div v-if="additional?.is_super_admin">
                                    <label class="block text-xs font-semibold text-slate-600 mb-1">
                                        Perusahaan (Company)
                                    </label>
                                    <select
                                        v-model="editForm.company_id"
                                        class="w-full px-3 py-2 text-xs bg-slate-50 border border-slate-200 rounded-xl focus:bg-white focus:outline-none focus:border-[#0876CD]"
                                    >
                                        <option
                                            v-for="c in companies"
                                            :key="c.id"
                                            :value="c.id"
                                        >
                                            {{ c.name }} ({{ c.code }})
                                        </option>
                                    </select>
                                </div>
                                <div>
                                    <label class="block text-xs font-semibold text-slate-600 mb-1">
                                        Role Utama
                                    </label>
                                    <select
                                        v-model="editForm.role"
                                        @change="onPrimaryRoleChange"
                                        class="w-full px-3 py-2 text-xs bg-slate-50 border border-slate-200 rounded-xl focus:bg-white focus:outline-none focus:border-[#0876CD]"
                                    >
                                        <option
                                            v-for="r in rolesForCompany(editForm.company_id)"
                                            :key="r"
                                            :value="r"
                                        >
                                            {{ roleLabels[r] ? `${r} — ${roleLabels[r]}` : r }}
                                        </option>
                                    </select>
                                </div>
                            </div>

                            <label class="inline-flex items-center gap-2 pt-1 cursor-pointer">
                                <input
                                    type="checkbox"
                                    v-model="editForm.is_company_admin"
                                    @change="onCompanyAdminToggle"
                                    class="rounded border-slate-300 text-[#163D64] focus:ring-[#0876CD]"
                                />
                                <span class="text-xs font-semibold text-slate-700">
                                    Tetapkan sebagai Company Administrator untuk {{ companyById(editForm.company_id)?.name || activeCompany?.name }}
                                </span>
                            </label>

                            <!-- Multi-Role Operational Assignment -->
                            <div class="pt-2">
                                <div class="text-[11px] font-semibold text-slate-500 mb-1.5">
                                    Multi-Role Operasional (Sesuai klasifikasi {{ companyById(editForm.company_id)?.app_blueprint_code || "APP_3PL_UNIVERSAL" }}):
                                </div>
                                <div class="flex flex-wrap gap-1.5">
                                    <button
                                        v-for="r in rolesForCompany(editForm.company_id)"
                                        :key="r"
                                        type="button"
                                        @click="toggleMemberRole(r)"
                                        class="px-3 py-1 text-[11px] font-semibold uppercase rounded-full border transition"
                                        :class="
                                            editForm.roles.includes(r)
                                                ? 'bg-[#163D64] text-white border-[#163D64]'
                                                : 'bg-white text-slate-600 border-slate-200 hover:bg-slate-50'
                                        "
                                    >
                                        {{ r }}
                                    </button>
                                </div>
                            </div>
                        </div>

                        <!-- Ruang Lingkup Aplikasi Perusahaan (Berdasarkan Klasifikasi Blueprint — Tanpa Sistem Modul) -->
                        <div class="space-y-3 pt-2 border-t border-slate-100">
                            <div class="flex flex-wrap items-center justify-between gap-2">
                                <span class="text-xs font-bold uppercase tracking-wider text-slate-400">
                                    Ruang Lingkup Aplikasi Perusahaan ({{ companyById(editForm.company_id)?.app_blueprint_code || "APP_3PL_UNIVERSAL" }})
                                </span>
                                <span class="text-[11px] font-semibold text-[#0876CD]">
                                    Ditentukan otomatis oleh Klasifikasi Perusahaan & Role User
                                </span>
                            </div>

                            <div class="p-4 rounded-xl bg-slate-50 border border-slate-200/80 space-y-2.5 text-xs">
                                <div class="flex flex-wrap items-center justify-between gap-2">
                                    <span class="font-bold text-slate-800">
                                        {{ (additional?.app_blueprints || []).find((b) => b.code === (companyById(editForm.company_id)?.app_blueprint_code || "APP_3PL_UNIVERSAL"))?.name || "Aplikasi Perusahaan" }}
                                    </span>
                                    <span class="px-2.5 py-0.5 rounded-full text-[10px] font-bold bg-[#E7F2FF] text-[#163D64] border border-sky-200">
                                        Dashboard: {{ (additional?.app_blueprints || []).find((b) => b.code === (companyById(editForm.company_id)?.app_blueprint_code || "APP_3PL_UNIVERSAL"))?.default_dashboard_component }}
                                    </span>
                                </div>
                                <p class="text-[11px] text-slate-500">
                                    Anggota tim ini otomatis mengakses menu, dashboard, dan profil aktivitas sesuai klasifikasi perusahaannya tanpa konfigurasi checkbox modul manual.
                                </p>
                                <div class="flex flex-wrap gap-1.5 pt-1">
                                    <span
                                        v-for="profCode in (additional?.app_blueprints || []).find((b) => b.code === (companyById(editForm.company_id)?.app_blueprint_code || 'APP_3PL_UNIVERSAL'))?.enabled_movement_profile_codes || []"
                                        :key="profCode"
                                        class="px-2.5 py-0.5 rounded-full bg-white border border-slate-200 text-[10px] font-semibold text-slate-700"
                                    >
                                        {{ profCode }}
                                    </span>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <!-- ========================================================================= -->
        <!-- TAB 3 (SUPER ADMIN): MANAJEMEN ENTITAS PERUSAHAAN (Matches CompanyManagement.tsx) -->
        <!-- ========================================================================= -->
        <div v-if="additional?.is_super_admin && activeTab === 'companies'" class="space-y-5">
            <div class="bg-white border border-slate-200 rounded-2xl p-5 shadow-xs space-y-4">
                <div class="flex flex-wrap items-center justify-between gap-4">
                    <div>
                        <h2 class="text-base font-extrabold text-slate-900">
                            Kelola Entitas Perusahaan & Kategori Aplikasi
                        </h2>
                        <p class="text-xs text-slate-500 mt-0.5">
                            Atur kategori setiap perusahaan (Gudang, Cold Chain, Car Carrier, Aset Non-Armada, Manufaktur, B3, atau 3PL) agar sistem menyesuaikan tampilan & alur kerjanya.
                        </p>
                    </div>
                    <button
                        type="button"
                        @click="showCreateCompanyModal = true"
                        class="inline-flex items-center gap-2 px-5 py-2.5 text-xs font-bold rounded-full bg-[#163D64] text-white hover:bg-[#0876CD] shadow-xs transition"
                    >
                        <PlusIcon class="w-4 h-4" />
                        Tambah Perusahaan & Atur Kategori
                    </button>
                </div>

                <div class="flex flex-wrap items-center gap-3">
                    <div class="relative flex-1 min-w-[240px] max-w-md">
                        <MagnifyingGlassIcon class="w-4 h-4 text-slate-400 absolute left-3.5 top-1/2 -translate-y-1/2" />
                        <input
                            v-model="searchCompany"
                            type="text"
                            placeholder="Cari nama legal perusahaan, kode, atau profil operasi..."
                            class="w-full pl-9 pr-4 py-2 text-xs bg-slate-50 border border-slate-200 rounded-full focus:bg-white focus:outline-none focus:border-[#0876CD]"
                        />
                    </div>
                    <select
                        v-model="filterCompanyBlueprint"
                        class="px-3.5 py-2 text-xs bg-slate-50 border border-slate-200 rounded-full font-semibold text-[#163D64] focus:bg-white focus:outline-none"
                    >
                        <option value="ALL">Semua Kategori Perusahaan ({{ companies.length }})</option>
                        <option v-for="bp in additional?.app_blueprints || []" :key="bp.code" :value="bp.code">
                            {{ bp.name }}
                        </option>
                    </select>
                </div>
            </div>

            <div class="bg-white border border-slate-200 rounded-2xl overflow-hidden shadow-xs">
                <div class="overflow-x-auto">
                    <table class="w-full text-left text-xs">
                        <thead class="bg-slate-50 border-b border-slate-200 text-[10px] font-bold uppercase tracking-wider text-slate-500">
                            <tr>
                                <th class="px-3.5 py-3">Kode</th>
                                <th class="px-3.5 py-3">Nama Legal Perusahaan</th>
                                <th class="px-3.5 py-3">Klasifikasi Aplikasi</th>
                                <th class="px-3.5 py-3">Isolasi Data Tenant</th>
                                <th class="px-3.5 py-3">Dashboard</th>
                                <th class="px-3.5 py-3 text-right">Aksi Tata Kelola</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-slate-100">
                            <tr
                                v-for="comp in filteredCompanies"
                                :key="comp.id"
                                class="hover:bg-slate-50/80 transition-colors"
                                :class="Number(activeCompany?.id) === Number(comp.id) ? 'bg-sky-50/40' : ''"
                            >
                                <td class="px-3.5 py-3.5 whitespace-nowrap">
                                    <div class="flex flex-col items-start gap-1">
                                        <span class="px-2 py-0.5 rounded-lg font-mono font-bold text-[11px] bg-[#163D64] text-white">
                                            {{ comp.code }}
                                        </span>
                                        <span
                                            class="inline-flex items-center gap-1 px-1.5 py-0.5 rounded-full text-[9px] font-bold"
                                            :class="
                                                comp.is_active
                                                    ? 'bg-emerald-50 text-emerald-700 border border-emerald-200'
                                                    : 'bg-slate-100 text-slate-500'
                                            "
                                        >
                                            <span class="w-1.5 h-1.5 rounded-full" :class="comp.is_active ? 'bg-emerald-500' : 'bg-slate-400'"></span>
                                            {{ comp.is_active ? "ACTIVE" : "INACTIVE" }}
                                        </span>
                                    </div>
                                </td>
                                <td class="px-3.5 py-3.5 max-w-[200px]">
                                    <div class="font-bold text-slate-900 text-xs leading-snug">{{ comp.name }}</div>
                                    <div class="text-[10px] text-slate-500 mt-0.5 truncate">
                                        {{ comp.email || "-" }} · {{ comp.phone || "-" }}
                                    </div>
                                </td>
                                <td class="px-3.5 py-3.5">
                                    <div class="flex flex-col gap-1 items-start">
                                        <select
                                            :value="comp.app_blueprint_code || 'APP_3PL_UNIVERSAL'"
                                            @change="assignBlueprintToCompany(comp, $event.target.value)"
                                            class="max-w-[235px] px-2.5 py-1 rounded-lg text-[11px] font-bold bg-[#E7F2FF] text-[#163D64] border border-sky-200 focus:outline-none cursor-pointer"
                                            title="Ubah klasifikasi aplikasi perusahaan ini"
                                        >
                                            <option
                                                v-for="bp in additional?.app_blueprints || []"
                                                :key="bp.code"
                                                :value="bp.code"
                                            >
                                                {{ bp.name }} ({{ bp.code }})
                                            </option>
                                        </select>
                                    </div>
                                </td>
                                <td class="px-3.5 py-3.5">
                                    <div class="flex flex-wrap items-center gap-1 text-[10px] font-semibold">
                                        <span class="px-1.5 py-0.5 rounded bg-sky-50 text-[#0876CD] whitespace-nowrap">
                                            {{ comp.users_count }} User
                                        </span>
                                        <span class="px-1.5 py-0.5 rounded bg-emerald-50 text-emerald-700 whitespace-nowrap">
                                            {{ comp.deliveries_count ?? 0 }} Pengiriman
                                        </span>
                                        <span class="px-1.5 py-0.5 rounded bg-amber-50 text-amber-700 whitespace-nowrap">
                                            {{ comp.trailers_count ?? 0 }} Armada
                                        </span>
                                        <span class="px-1.5 py-0.5 rounded bg-purple-50 text-purple-700 whitespace-nowrap">
                                            {{ comp.drivers_count ?? 0 }} Driver
                                        </span>
                                    </div>
                                </td>
                                <td class="px-3.5 py-3.5">
                                    <div class="text-[11px] font-bold text-[#163D64]">
                                        {{ (additional?.app_blueprints || []).find((b) => b.code === (comp.app_blueprint_code || "APP_3PL_UNIVERSAL"))?.default_dashboard_component || "Dashboard" }}
                                    </div>
                                    <div class="text-[10px] text-slate-500">
                                        {{ ((additional?.app_blueprints || []).find((b) => b.code === (comp.app_blueprint_code || "APP_3PL_UNIVERSAL"))?.enabled_movement_profile_codes || []).length }} profil aktif
                                    </div>
                                </td>
                                <td class="px-3.5 py-3.5 text-right whitespace-nowrap">
                                    <div class="inline-flex items-center gap-1">
                                        <button
                                            type="button"
                                            @click="switchActiveCompany(comp.id, 'team_access')"
                                            class="px-2.5 py-1 rounded-full text-[10px] font-bold transition"
                                            :class="
                                                Number(activeCompany?.id) === Number(comp.id)
                                                    ? 'bg-emerald-100 text-emerald-800'
                                                    : 'bg-[#163D64] text-white hover:bg-[#0876CD]'
                                            "
                                        >
                                            {{ Number(activeCompany?.id) === Number(comp.id) ? "Aktif" : "Kelola Tim" }}
                                        </button>
                                        <button
                                            type="button"
                                            @click="blueprintTargetCompanyId = comp.id; activeTab = 'blueprints'"
                                            class="px-2.5 py-1 rounded-full text-[10px] font-semibold bg-sky-50 text-[#0876CD] hover:bg-sky-100"
                                        >
                                            Klasifikasi
                                        </button>
                                        <button
                                            type="button"
                                            @click="openEditCompanyModal(comp)"
                                            class="p-1 rounded-full text-slate-500 hover:bg-slate-100 hover:text-slate-800"
                                            title="Edit Entitas Perusahaan"
                                        >
                                            <PencilSquareIcon class="w-4 h-4 inline" />
                                        </button>
                                    </div>
                                </td>
                            </tr>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>

        <!-- ========================================================================= -->
        <!-- TAB 3B (SUPER ADMIN): KLASIFIKASI APLIKASI / BLUEPRINT (8 JENIS COMPANY)   -->
        <!-- ========================================================================= -->
        <div v-if="additional?.is_super_admin && activeTab === 'blueprints'" class="space-y-5">
            <div class="bg-white border border-slate-200 rounded-2xl p-6 shadow-xs flex flex-wrap items-center justify-between gap-4">
                <div>
                    <h2 class="text-lg font-extrabold text-slate-900">
                        Klasifikasi & Kategori Perusahaan (Multi-Application Blueprints)
                    </h2>
                    <p class="text-xs text-slate-500 mt-1 max-w-3xl">
                        Pilih perusahaan target di sebelah kanan, lalu klik <strong>Terapkan Kategori Ini</strong> pada kartu klasifikasi yang sesuai (Logistik Gudang, Cold Chain, Aset Non-Armada, Car Carrier, Manufaktur, Hazmat, Last-Mile, atau 3PL Universal).
                    </p>
                </div>
                <div class="flex flex-wrap items-center gap-2">
                    <span class="text-xs font-semibold text-slate-500">Perusahaan Target:</span>
                    <select
                        v-model="blueprintTargetCompanyId"
                        class="px-3.5 py-2 rounded-xl text-xs font-bold bg-[#E7F2FF] text-[#163D64] border border-sky-200 focus:outline-none"
                    >
                        <option v-for="c in companies" :key="c.id" :value="c.id">
                            {{ c.name }} ({{ c.code }}) — {{ c.app_blueprint_code || "APP_3PL_UNIVERSAL" }}
                        </option>
                    </select>
                </div>
            </div>

            <div class="grid grid-cols-1 md:grid-cols-2 gap-5">
                <div
                    v-for="bp in additional?.app_blueprints || []"
                    :key="bp.code"
                    class="bg-white border rounded-2xl p-6 shadow-2xs flex flex-col justify-between gap-4 transition"
                    :class="
                        (blueprintTargetCompany?.app_blueprint_code || 'APP_3PL_UNIVERSAL') === bp.code
                            ? 'border-[#0876CD] ring-1 ring-[#0876CD]/20 bg-sky-50/20'
                            : 'border-slate-200'
                    "
                >
                    <div class="space-y-3">
                        <div class="flex flex-wrap items-center justify-between gap-2">
                            <span class="px-2.5 py-0.5 rounded-full text-[10px] font-bold bg-[#163D64] text-white">
                                {{ bp.code }}
                            </span>
                            <div class="flex items-center gap-1.5">
                                <span
                                    class="px-2 py-0.5 rounded-full text-[10px] font-bold"
                                    :class="bp.uses_fleet_management ? 'bg-sky-50 text-[#0876CD] border border-sky-200' : 'bg-amber-50 text-amber-800 border border-amber-200'"
                                >
                                    {{ bp.uses_fleet_management ? "Dengan Armada / Fleet" : "Non-Armada (Zero Fleet)" }}
                                </span>
                                <span
                                    v-if="(blueprintTargetCompany?.app_blueprint_code || 'APP_3PL_UNIVERSAL') === bp.code"
                                    class="px-2 py-0.5 rounded-full text-[10px] font-bold bg-emerald-50 text-emerald-700 border border-emerald-200"
                                >
                                    Kategori Aktif {{ blueprintTargetCompany?.code }}
                                </span>
                            </div>
                        </div>

                        <div>
                            <h3 class="text-base font-extrabold text-slate-900">{{ bp.name }}</h3>
                            <p class="text-xs font-semibold text-[#0876CD] mt-0.5">{{ bp.tagline }}</p>
                            <p class="text-xs text-slate-500 mt-1.5 leading-relaxed">{{ bp.description }}</p>
                        </div>

                        <div class="p-3 rounded-xl bg-slate-50 border border-slate-200/80 space-y-1.5 text-[11px]">
                            <div>
                                <span class="font-bold text-slate-600">Dashboard:</span>
                                <span class="font-mono text-[#163D64] ml-1">{{ bp.default_dashboard_component }}</span>
                            </div>
                            <div>
                                <span class="font-bold text-slate-600">Terminologi:</span>
                                <span class="text-slate-700 ml-1">
                                    {{ bp.domain_vocabulary?.movement_label }} · {{ bp.domain_vocabulary?.item_label }} · {{ bp.domain_vocabulary?.handoff_label }}
                                </span>
                            </div>
                            <div class="flex flex-wrap gap-1 pt-1">
                                <span
                                    v-for="profCode in bp.enabled_movement_profile_codes || []"
                                    :key="profCode"
                                    class="px-2 py-0.5 rounded bg-white border border-slate-200 text-[10px] font-semibold text-slate-600"
                                >
                                    {{ profCode }}
                                </span>
                            </div>
                        </div>
                    </div>

                    <div class="pt-3 border-t border-slate-100 flex flex-wrap items-center justify-between gap-2">
                        <div class="text-[11px] text-slate-500">
                            Dipakai oleh
                            <strong class="text-slate-800">
                                {{ companies.filter((c) => (c.app_blueprint_code || 'APP_3PL_UNIVERSAL') === bp.code).length }}
                            </strong>
                            perusahaan
                        </div>
                        <div class="flex items-center gap-2">
                            <button
                                type="button"
                                @click="openCreateWithBlueprint(bp.code)"
                                class="px-3 py-1.5 rounded-full text-[11px] font-semibold border border-slate-200 bg-white text-slate-700 hover:bg-slate-50"
                            >
                                + Buat PT Kategori Ini
                            </button>
                            <button
                                v-if="blueprintTargetCompany && (blueprintTargetCompany.app_blueprint_code || 'APP_3PL_UNIVERSAL') !== bp.code"
                                type="button"
                                @click="assignBlueprintToCompany(blueprintTargetCompany, bp.code)"
                                class="px-3.5 py-1.5 rounded-full text-[11px] font-bold bg-[#163D64] text-white hover:bg-[#0876CD]"
                            >
                                Terapkan ke {{ blueprintTargetCompany.code }}
                            </button>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <!-- TAB 5: User Beyond Company (Platform Super Admin) -->
        <div v-show="activeTab === 'beyond_users' && additional?.is_super_admin" class="space-y-6">
            <div class="bg-white border border-slate-200 rounded-2xl p-6 shadow-xs space-y-5">
                <div class="flex flex-wrap items-center justify-between gap-4">
                    <div>
                        <div class="inline-flex items-center gap-2 px-3 py-1 rounded-full bg-indigo-50 text-indigo-700 border border-indigo-200 text-[11px] font-bold mb-2">
                            <LockClosedIcon class="w-3.5 h-3.5" />
                            Arsitektur 2-Tier: Beyond Company vs In Company
                        </div>
                        <h2 class="text-lg font-extrabold text-slate-900">
                            User Beyond Company (Platform Super Admin)
                        </h2>
                        <p class="text-xs text-slate-500 mt-1 max-w-2xl">
                            User <strong>Beyond Company</strong> berada di luar ikatan satu perusahaan (<em>cross-tenant</em>) dengan otoritas <strong>Super Admin</strong> untuk mengelola perusahaan dan klasifikasi aplikasi.
                            Sementara di dalam masing-masing PT (<strong>In Company</strong>), otoritas tertingginya adalah <strong>Company Admin</strong>.
                        </p>
                    </div>
                    <button
                        type="button"
                        @click="openCreateBeyondUser"
                        class="inline-flex items-center gap-2 px-4 py-2 text-xs font-semibold rounded-full bg-indigo-700 text-white hover:bg-indigo-800 shadow-xs transition"
                    >
                        <UserPlusIcon class="w-4 h-4" />
                        + Tambah Super Admin (Beyond Company)
                    </button>
                </div>

                <div class="overflow-x-auto border border-slate-200 rounded-xl">
                    <table class="w-full text-left border-collapse">
                        <thead>
                            <tr class="bg-slate-50 border-b border-slate-200 text-[11px] font-bold uppercase tracking-wider text-slate-500">
                                <th class="px-4 py-3">Nama & Email</th>
                                <th class="px-4 py-3">Klasifikasi User</th>
                                <th class="px-4 py-3">Role Platform</th>
                                <th class="px-4 py-3">No. Telepon</th>
                                <th class="px-4 py-3 text-right">Aksi</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-slate-100 text-xs">
                            <tr v-for="bu in beyondCompanyUsers" :key="bu.id" class="hover:bg-slate-50/70">
                                <td class="px-4 py-3">
                                    <div class="font-bold text-slate-900">{{ bu.name }}</div>
                                    <div class="text-[11px] text-slate-500">{{ bu.email }}</div>
                                </td>
                                <td class="px-4 py-3">
                                    <span class="px-2.5 py-0.5 rounded-full text-[11px] font-bold bg-indigo-50 text-indigo-700 border border-indigo-200">
                                        Beyond Company (Global)
                                    </span>
                                </td>
                                <td class="px-4 py-3">
                                    <span
                                        v-for="r in bu.roles"
                                        :key="r"
                                        class="inline-block mr-1 px-2.5 py-0.5 rounded-full text-[11px] font-bold uppercase bg-slate-900 text-white"
                                    >
                                        {{ r }}
                                    </span>
                                </td>
                                <td class="px-4 py-3 text-slate-600">{{ bu.phone_number || "-" }}</td>
                                <td class="px-4 py-3 text-right space-x-2">
                                    <button
                                        type="button"
                                        @click="openEditBeyondUser(bu)"
                                        class="px-3 py-1 rounded-full text-[11px] font-semibold border border-slate-200 text-slate-700 hover:bg-slate-100"
                                    >
                                        Edit
                                    </button>
                                    <button
                                        type="button"
                                        @click="deleteBeyondUser(bu)"
                                        class="px-3 py-1 rounded-full text-[11px] font-semibold border border-rose-200 text-rose-700 hover:bg-rose-50"
                                    >
                                        Hapus
                                    </button>
                                </td>
                            </tr>
                            <tr v-if="beyondCompanyUsers.length === 0">
                                <td colspan="5" class="px-4 py-8 text-center text-slate-400">
                                    Belum ada user Beyond Company terdaftar.
                                </td>
                            </tr>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>

    <!-- Modal: Create/Edit Beyond Company User -->
    <VDialog
        size="md"
        :showModal="showBeyondUserModal"
        :title="editingBeyondUser ? 'Edit User Beyond Company (Super Admin)' : 'Tambah User Beyond Company (Super Admin)'"
        @closed="showBeyondUserModal = false"
    >
        <template #close>
            <button type="button" class="text-slate-400 hover:text-slate-600" @click="showBeyondUserModal = false">✕</button>
        </template>
        <template #content>
            <div class="space-y-3">
                <div>
                    <label class="block text-xs font-semibold text-slate-600 mb-1">Nama Lengkap *</label>
                    <input v-model="beyondUserForm.name" type="text" placeholder="Nama Super Admin..." class="w-full px-3 py-2 text-xs border border-slate-200 rounded-lg" />
                </div>
                <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                    <div>
                        <label class="block text-xs font-semibold text-slate-600 mb-1">Email *</label>
                        <input v-model="beyondUserForm.email" type="email" placeholder="superadmin@platform.id" class="w-full px-3 py-2 text-xs border border-slate-200 rounded-lg" />
                    </div>
                    <div>
                        <label class="block text-xs font-semibold text-slate-600 mb-1">No. Telepon</label>
                        <input v-model="beyondUserForm.phone_number" type="text" placeholder="08..." class="w-full px-3 py-2 text-xs border border-slate-200 rounded-lg" />
                    </div>
                </div>
                <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                    <div>
                        <label class="block text-xs font-semibold text-slate-600 mb-1">Role Platform</label>
                        <input type="text" value="super admin (Beyond Company)" disabled class="w-full px-3 py-2 text-xs bg-slate-100 text-slate-600 border border-slate-200 rounded-lg" />
                    </div>
                    <div>
                        <label class="block text-xs font-semibold text-slate-600 mb-1">
                            {{ editingBeyondUser ? "Password Baru (Opsional)" : "Password Awal *" }}
                        </label>
                        <input v-model="beyondUserForm.password" type="password" placeholder="Minimal 6 karakter" class="w-full px-3 py-2 text-xs border border-slate-200 rounded-lg" />
                    </div>
                </div>
            </div>
        </template>
        <template #footer>
            <div class="flex justify-end gap-2 px-5 py-3 border-t border-slate-200">
                <button type="button" @click="showBeyondUserModal = false" class="px-4 py-2 text-xs font-semibold rounded-lg border border-slate-200">Batal</button>
                <button type="button" :disabled="isSaving" @click="submitBeyondUser" class="px-4 py-2 text-xs font-semibold rounded-lg bg-indigo-700 text-white">
                    {{ isSaving ? "Menyimpan..." : "Simpan Super Admin" }}
                </button>
            </div>
        </template>
    </VDialog>

    <!-- Modal: Invite User -->
    <VDialog
        size="md"
        :showModal="showInviteModal"
        :title="`Buat User In Company — ${companyById(inviteForm.company_id)?.name || activeCompany?.name || 'Perusahaan'}`"
        @closed="showInviteModal = false"
    >
        <template #close>
            <button type="button" class="text-slate-400 hover:text-slate-600" @click="showInviteModal = false">✕</button>
        </template>
        <template #content>
            <div class="space-y-3">
                <div v-if="additional?.is_super_admin && companies.length > 0" class="p-3 rounded-xl bg-slate-50 border border-slate-200 space-y-1.5">
                    <label class="block text-xs font-semibold text-slate-700">Perusahaan (Company) *</label>
                    <select v-model="inviteForm.company_id" class="w-full px-3 py-2 text-xs bg-white border border-slate-200 rounded-lg font-semibold">
                        <option v-for="c in companies" :key="c.id" :value="c.id">
                            {{ c.name }} ({{ c.code }}) — {{ c.app_blueprint_code }}
                        </option>
                    </select>
                    <div class="text-[11px] text-[#0876CD] font-medium">
                        Klasifikasi Aplikasi: {{ (additional?.app_blueprints || []).find((b) => b.code === companyById(inviteForm.company_id)?.app_blueprint_code)?.name || companyById(inviteForm.company_id)?.app_blueprint_code }}
                    </div>
                </div>
                <div>
                    <label class="block text-xs font-semibold text-slate-600 mb-1">Nama Lengkap *</label>
                    <input v-model="inviteForm.name" type="text" placeholder="Nama lengkap..." class="w-full px-3 py-2 text-xs border border-slate-200 rounded-lg" />
                </div>
                <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                    <div>
                        <label class="block text-xs font-semibold text-slate-600 mb-1">Email *</label>
                        <input v-model="inviteForm.email" type="email" placeholder="nama@perusahaan.com" class="w-full px-3 py-2 text-xs border border-slate-200 rounded-lg" />
                    </div>
                    <div>
                        <label class="block text-xs font-semibold text-slate-600 mb-1">Password Awal *</label>
                        <input v-model="inviteForm.password" type="text" class="w-full px-3 py-2 text-xs border border-slate-200 rounded-lg" />
                    </div>
                </div>
                <div>
                    <label class="block text-xs font-semibold text-slate-600 mb-1">Role Operasional (In Company)</label>
                    <select v-model="inviteForm.role" :disabled="inviteForm.is_company_admin" class="w-full px-3 py-2 text-xs border border-slate-200 rounded-lg disabled:bg-slate-100">
                        <option v-for="r in rolesForCompany(inviteForm.company_id)" :key="r" :value="r">
                            {{ roleLabels[r] ? `${r} — ${roleLabels[r]}` : r }}
                        </option>
                    </select>
                </div>
                <label class="inline-flex items-center gap-2 pt-1 cursor-pointer">
                    <input type="checkbox" v-model="inviteForm.is_company_admin" @change="inviteForm.is_company_admin && (inviteForm.role = 'company admin')" class="rounded border-slate-300 text-[#163D64]" />
                    <span class="text-xs font-semibold text-slate-700">Jadikan sebagai Company Administrator (Admin Utama PT)</span>
                </label>
            </div>
        </template>
        <template #footer>
            <div class="flex justify-end gap-2 px-5 py-3 border-t border-slate-200">
                <button type="button" @click="showInviteModal = false" class="px-4 py-2 text-xs font-semibold rounded-lg border border-slate-200">Batal</button>
                <button type="button" @click="submitInvite" class="px-4 py-2 text-xs font-semibold rounded-lg bg-[#163D64] text-white">Simpan & Undang</button>
            </div>
        </template>
    </VDialog>

    <!-- Modal: Buat Departemen / Divisi -->
    <VDialog
        size="sm"
        :showModal="showOrgUnitModal"
        :title="orgUnitType === 'department' ? 'Buat Departemen / Cost Center' : 'Buat Divisi Operasional'"
        @closed="showOrgUnitModal = false"
    >
        <template #close>
            <button type="button" class="text-slate-400 hover:text-slate-600" @click="showOrgUnitModal = false">✕</button>
        </template>
        <template #content>
            <div>
                <label class="block text-xs font-semibold text-slate-600 mb-1">
                    {{ orgUnitType === "department" ? "Nama Departemen / Cost Center" : "Nama Divisi" }}
                </label>
                <input
                    v-model="orgUnitName"
                    type="text"
                    placeholder="Masukkan nama unit..."
                    class="w-full px-3 py-2 text-xs border border-slate-200 rounded-lg"
                />
            </div>
        </template>
        <template #footer>
            <div class="flex justify-end gap-2 px-5 py-3 border-t border-slate-200">
                <button type="button" @click="showOrgUnitModal = false" class="px-4 py-2 text-xs font-semibold rounded-lg border border-slate-200">Batal</button>
                <button type="button" @click="submitOrgUnit" class="px-4 py-2 text-xs font-semibold rounded-lg bg-[#163D64] text-white">Tambahkan</button>
            </div>
        </template>
    </VDialog>

    <!-- Modal: Super Admin Create Company + Company Admin -->
    <VDialog
        size="lg"
        :showModal="showCreateCompanyModal"
        title="Tambah Perusahaan Baru & Admin Company"
        @closed="showCreateCompanyModal = false"
    >
        <template #close>
            <button type="button" class="text-slate-400 hover:text-slate-600" @click="showCreateCompanyModal = false">✕</button>
        </template>
        <template #content>
            <div class="space-y-4">
                <div class="grid grid-cols-1 sm:grid-cols-3 gap-3">
                    <div class="sm:col-span-2">
                        <label class="block text-xs font-semibold text-slate-600 mb-1">Nama Perusahaan *</label>
                        <input v-model="newCompanyForm.name" type="text" placeholder="PT Contoh Logistik Nusantara" class="w-full px-3 py-2 text-xs border border-slate-200 rounded-lg" />
                    </div>
                    <div>
                        <label class="block text-xs font-semibold text-slate-600 mb-1">Kode Perusahaan *</label>
                        <input v-model="newCompanyForm.code" type="text" placeholder="CLN" class="w-full px-3 py-2 text-xs border border-slate-200 rounded-lg uppercase" />
                    </div>
                </div>
                <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                    <div>
                        <label class="block text-xs font-semibold text-slate-600 mb-1">Klasifikasi Aplikasi (Blueprint) *</label>
                        <select v-model="newCompanyForm.app_blueprint_code" class="w-full px-3 py-2 text-xs border border-slate-200 rounded-lg font-semibold text-[#163D64]">
                            <option v-for="bp in additional?.app_blueprints || []" :key="bp.code" :value="bp.code">
                                {{ bp.name }} ({{ bp.code }})
                            </option>
                        </select>
                    </div>
                    <div>
                        <label class="block text-xs font-semibold text-slate-600 mb-1">Profil Industri Default</label>
                        <select v-model="newCompanyForm.industry_profile" class="w-full px-3 py-2 text-xs border border-slate-200 rounded-lg">
                            <option v-for="(label, code) in additional?.operation_profiles || {}" :key="code" :value="code">
                                {{ label }} ({{ code }})
                            </option>
                        </select>
                    </div>
                </div>
                <div>
                    <label class="block text-xs font-semibold text-slate-600 mb-1">Email Perusahaan</label>
                    <input v-model="newCompanyForm.email" type="email" placeholder="info@perusahaan.co.id" class="w-full px-3 py-2 text-xs border border-slate-200 rounded-lg" />
                </div>
                <div class="p-3.5 rounded-xl bg-slate-50 border border-slate-200 space-y-3">
                    <div class="text-xs font-bold text-[#163D64]">Akun Admin Company Pertama (Opsional)</div>
                    <div class="grid grid-cols-1 sm:grid-cols-3 gap-3">
                        <input v-model="newCompanyForm.admin_name" type="text" placeholder="Nama Admin Company" class="px-3 py-2 text-xs bg-white border border-slate-200 rounded-lg" />
                        <input v-model="newCompanyForm.admin_email" type="email" placeholder="admin@perusahaan.co.id" class="px-3 py-2 text-xs bg-white border border-slate-200 rounded-lg" />
                        <input v-model="newCompanyForm.admin_password" type="text" placeholder="Password" class="px-3 py-2 text-xs bg-white border border-slate-200 rounded-lg" />
                    </div>
                </div>
            </div>
        </template>
        <template #footer>
            <div class="flex justify-end gap-2 px-5 py-3 border-t border-slate-200">
                <button type="button" @click="showCreateCompanyModal = false" class="px-4 py-2 text-xs font-semibold rounded-lg border border-slate-200">Batal</button>
                <button type="button" @click="submitCreateCompany" class="px-4 py-2 text-xs font-semibold rounded-lg bg-[#0876CD] text-white">Buat Perusahaan</button>
            </div>
        </template>
    </VDialog>

    <!-- Modal: Super Admin Edit Company -->
    <VDialog
        size="md"
        :showModal="showEditCompanyModal"
        title="Edit Entitas Perusahaan"
        @closed="showEditCompanyModal = false"
    >
        <template #close>
            <button type="button" class="text-slate-400 hover:text-slate-600" @click="showEditCompanyModal = false">✕</button>
        </template>
        <template #content>
            <div class="space-y-3">
                <div class="grid grid-cols-1 sm:grid-cols-3 gap-3">
                    <div class="sm:col-span-2">
                        <label class="block text-xs font-semibold text-slate-600 mb-1">Nama Legal Perusahaan *</label>
                        <input v-model="editCompanyForm.name" type="text" class="w-full px-3 py-2 text-xs border border-slate-200 rounded-lg" />
                    </div>
                    <div>
                        <label class="block text-xs font-semibold text-slate-600 mb-1">Kode *</label>
                        <input v-model="editCompanyForm.code" type="text" class="w-full px-3 py-2 text-xs border border-slate-200 rounded-lg uppercase" />
                    </div>
                </div>
                <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                    <div>
                        <label class="block text-xs font-semibold text-slate-600 mb-1">Klasifikasi Aplikasi (Blueprint)</label>
                        <select v-model="editCompanyForm.app_blueprint_code" class="w-full px-3 py-2 text-xs border border-slate-200 rounded-lg font-semibold text-[#163D64]">
                            <option v-for="bp in additional?.app_blueprints || []" :key="bp.code" :value="bp.code">
                                {{ bp.name }} ({{ bp.code }})
                            </option>
                        </select>
                    </div>
                    <div>
                        <label class="block text-xs font-semibold text-slate-600 mb-1">Profil Operasi</label>
                        <select v-model="editCompanyForm.industry_profile" class="w-full px-3 py-2 text-xs border border-slate-200 rounded-lg">
                            <option v-for="(label, code) in additional?.operation_profiles || {}" :key="code" :value="code">
                                {{ label }} ({{ code }})
                            </option>
                        </select>
                    </div>
                </div>
                <div>
                    <label class="block text-xs font-semibold text-slate-600 mb-1">Email</label>
                    <input v-model="editCompanyForm.email" type="email" class="w-full px-3 py-2 text-xs border border-slate-200 rounded-lg" />
                </div>
                <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                    <div>
                        <label class="block text-xs font-semibold text-slate-600 mb-1">Telepon</label>
                        <input v-model="editCompanyForm.phone" type="text" class="w-full px-3 py-2 text-xs border border-slate-200 rounded-lg" />
                    </div>
                    <div>
                        <label class="block text-xs font-semibold text-slate-600 mb-1">Status Operasional</label>
                        <select v-model="editCompanyForm.is_active" class="w-full px-3 py-2 text-xs border border-slate-200 rounded-lg">
                            <option :value="true">ACTIVE</option>
                            <option :value="false">INACTIVE</option>
                        </select>
                    </div>
                </div>
                <div>
                    <label class="block text-xs font-semibold text-slate-600 mb-1">Alamat</label>
                    <input v-model="editCompanyForm.address" type="text" class="w-full px-3 py-2 text-xs border border-slate-200 rounded-lg" />
                </div>
            </div>
        </template>
        <template #footer>
            <div class="flex justify-end gap-2 px-5 py-3 border-t border-slate-200">
                <button type="button" @click="showEditCompanyModal = false" class="px-4 py-2 text-xs font-semibold rounded-lg border border-slate-200">Batal</button>
                <button type="button" @click="submitEditCompany" class="px-4 py-2 text-xs font-semibold rounded-lg bg-[#163D64] text-white">Simpan Perubahan</button>
            </div>
        </template>
    </VDialog>
</template>
