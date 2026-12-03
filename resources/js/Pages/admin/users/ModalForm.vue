<script setup>
import axios from "axios";
import { ref, computed } from "vue";
import { bool, object } from "vue-types";
import { notify } from "notiwind";
import VDialog from '@/components/VDialog/index.vue';
import VButton from '@/components/VButton/Index.vue';
import VSelect from '@/components/VSelect/index.vue';
import VInput from '@/components/VInput/Index.vue';

const props = defineProps({
    openDialog: bool(),
    updateAction: bool().def(false),
    data: object().def({}),
    additional: object().def({})
})

const emit = defineEmits(['close', 'successSubmit'])

const isLoading = ref(false);
const formError = ref({})
const form = ref({})

const roleOptions = computed(() => {
    const raw = form.value?.user_scope === 'beyond_company'
        ? (props.additional?.beyond_role_list || {})
        : (props.additional?.role_list || {});
    const labels = props.additional?.role_labels || {};
    const mapped = {};
    Object.entries(raw).forEach(([id, name]) => {
        mapped[id] = labels[name] || name;
    });
    return mapped;
});

const applyDefaultModulesForSelectedRoles = (selectedRoleIds) => {
    if (form.value?.user_scope === 'beyond_company') {
        form.value.allowed_modules = [];
        return;
    }
    const raw = props.additional?.role_list || {};
    const defaultsMap = props.additional?.role_default_modules || {};
    const ids = Array.isArray(selectedRoleIds) ? selectedRoleIds : (selectedRoleIds ? [selectedRoleIds] : []);
    const merged = new Set();
    ids.forEach((id) => {
        const roleName = raw[id];
        if (roleName && Array.isArray(defaultsMap[roleName])) {
            defaultsMap[roleName].forEach((m) => merged.add(m));
        }
    });
    if (merged.size > 0) {
        form.value.allowed_modules = Array.from(merged);
    }
};

const openForm = () => {
    if (props.updateAction) {
        form.value = Object.assign({}, props.data, {
            user_scope: props.data?.user_scope || 'in_company',
            company_id: props.data?.company_id || props.additional?.active_company_id || '',
            allowed_modules: Array.isArray(props.data?.allowed_modules) ? [...props.data.allowed_modules] : [],
        })
    } else {
        form.value = {
            user_scope: 'in_company',
            company_id: props.additional?.active_company_id || (props.additional?.companies?.[0]?.id ?? ''),
            role_id: [],
            allowed_modules: [],
        }
    }
}

const closeForm = () => {
    form.value = ref({})
    formError.value = ref({})
}

const submit = async () => {
    props.updateAction ? update() : create()
}

const update = async () => {
    isLoading.value = true
    axios.post(route('users.update', { 'id': props.data.id }), form.value)
        .then((res) => {
            emit('close')
            emit('successSubmit')
            form.value = ref({})
            notify({
                type: "success",
                group: "top",
                text: res.data.meta.message
            }, 2500)
        }).catch((res) => {
            // Handle validation errors
            const result = res.response.data
            const metaError = res.response.data.meta?.error
            if (result.hasOwnProperty('errors')) {
                formError.value = ref({});
                Object.keys(result.errors).map((key) => {
                    formError.value[key] = result.errors[key].toString();
                });
            }

            if (metaError) {
                notify({
                    type: "error",
                    group: "top",
                    text: metaError
                }, 2500)
            } else {
                notify({
                    type: "error",
                    group: "top",
                    text: result.message
                }, 2500)
            }
        }).finally(() => isLoading.value = false)
}

const create = async () => {

    isLoading.value = true
    axios.post(route('users.create'), form.value)
        .then((res) => {
            emit('close')
            emit('successSubmit')
            form.value = ref({})
            notify({
                type: "success",
                group: "top",
                text: res.data.meta.message
            }, 2500)
        }).catch((res) => {
            // Handle validation errors
            const result = res.response.data
            const metaError = res.response.data.meta?.error
            if (result.hasOwnProperty('errors')) {
                formError.value = ref({});
                Object.keys(result.errors).map((key) => {
                    formError.value[key] = result.errors[key].toString();
                });
            }

            if (metaError) {
                notify({
                    type: "error",
                    group: "top",
                    text: metaError
                }, 2500)
            } else {
                notify({
                    type: "error",
                    group: "top",
                    text: result.message
                }, 2500)
            }
        }).finally(() => isLoading.value = false)
}
</script>

<template>
    <VDialog :showModal="openDialog" :title="updateAction ? 'Update User' : 'Create User'" @opened="openForm"
        @closed="closeForm" size="xl">
        <template v-slot:close>
            <button class="text-slate-400 hover:text-slate-500" @click="$emit('close')">
                <div class="sr-only">Close</div>
                <svg class="w-4 h-4 fill-current">
                    <path
                        d="M7.95 6.536l4.242-4.243a1 1 0 111.415 1.414L9.364 7.95l4.243 4.242a1 1 0 11-1.415 1.415L7.95 9.364l-4.243 4.243a1 1 0 01-1.414-1.415L6.536 7.95 2.293 3.707a1 1 0 011.414-1.414L7.95 6.536z" />
                </svg>
            </button>
        </template>
        <template v-slot:content>
            <div class="grid grid-cols-2 gap-3">
                <div v-if="additional?.is_super_admin" class="col-span-2 grid grid-cols-1 sm:grid-cols-2 gap-3 p-3 rounded-lg bg-slate-50 border border-slate-200">
                    <div>
                        <label class="block text-xs font-semibold text-slate-700 mb-1">Klasifikasi User (Scope) *</label>
                        <select v-model="form.user_scope" @change="form.role_id = []" class="w-full px-3 py-2 text-xs bg-white border border-slate-200 rounded-lg">
                            <option value="in_company">In Company (User Perusahaan / Tenant)</option>
                            <option value="beyond_company">Beyond Company (Super Admin Platform)</option>
                        </select>
                    </div>
                    <div v-if="form.user_scope !== 'beyond_company'">
                        <label class="block text-xs font-semibold text-slate-700 mb-1">Perusahaan (Company) *</label>
                        <select v-model="form.company_id" class="w-full px-3 py-2 text-xs bg-white border border-slate-200 rounded-lg">
                            <option v-for="c in additional?.companies || []" :key="c.id" :value="c.id">
                                {{ c.name }} ({{ c.code }})
                            </option>
                        </select>
                    </div>
                </div>
                <VInput placeholder="Insert Name" label="Name" :required="true" v-model="form.name"
                    :errorMessage="formError.name" @update:modelValue="formError.name = ''" />
                <VInput placeholder="Insert Email" label="Email" :required="true" v-model="form.email"
                    :errorMessage="formError.email" @update:modelValue="formError.email = ''" type="email" />
                <div class="col-span-2">
                    <VSelect name="multiselect" placeholder="Choose Role" :required="true" v-model="form.role_id"
                        :options="roleOptions"
                        :label="form.user_scope === 'beyond_company' ? 'Role Beyond Company' : 'Role In Company (Company Admin / Operasional)'"
                        :errorMessage="formError.role_id"
                        @update:modelValue="(val) => { formError.role_id = ''; applyDefaultModulesForSelectedRoles(val); }" type="tags" />
                </div>
                <div v-if="form.user_scope !== 'beyond_company' && (additional?.module_options || []).length > 0" class="col-span-2 p-3 rounded-lg bg-slate-50 border border-slate-200">
                    <div class="text-xs font-semibold text-slate-700 mb-2">
                        Hak Akses Modul Sidebar (Otomatis Terisi Sesuai Role)
                    </div>
                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-2">
                        <label
                            v-for="mod in additional.module_options"
                            :key="mod.key"
                            class="flex items-center gap-2 text-xs text-slate-700 cursor-pointer"
                        >
                            <input
                                type="checkbox"
                                :value="mod.key"
                                v-model="form.allowed_modules"
                                class="rounded border-slate-300 text-[#0876CD] focus:ring-[#0876CD]"
                            />
                            <span>{{ mod.label }}</span>
                        </label>
                    </div>
                </div>
                <VInput placeholder="Insert Password" label="Password" :required="!updateAction" v-model="form.password"
                    :errorMessage="formError.password" @update:modelValue="formError.password = ''" type="password" />
                <VInput placeholder="Confirm Password" label="Confirm Password" :required="!updateAction"
                    v-model="form.password_confirmation" :errorMessage="formError.password_confirmation"
                    @update:modelValue="formError.password_confirmation = '', formError.password = ''"
                    type="password" />
            </div>
        </template>
        <template v-slot:footer>
            <div class="flex flex-wrap justify-end space-x-2">
                <VButton label="Cancel" type="default" @click="$emit('close')" />
                <VButton :is-loading="isLoading" :label="updateAction ? 'Update' : 'Create'" type="primary"
                    @click="submit" />
            </div>
        </template>
    </VDialog>
</template>
