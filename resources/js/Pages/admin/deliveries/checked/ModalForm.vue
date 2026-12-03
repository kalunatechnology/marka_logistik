<script setup>
import axios from "axios";
import dayjs from "dayjs";
import debounce from "@/composables/debounce"
import { ref } from "vue";
import { bool, object } from "vue-types";
import { notify } from "notiwind";
import VDialog from '@/components/VDialog/index.vue';
import VButton from '@/components/VButton/Index.vue';
import VInput from '@/components/VInput/Index.vue';
import VSelect from '@/components/VSelect/index.vue';
import VSwitch from '@/components/VSwitch/index.vue';
import VCheckbox from '@/components/VCheckbox/index.vue';
import VRadio from "@/components/VRadio/Index.vue";
const valueRadio = ref([
    {
        label: "Lolos",
        value: 1
    },
    {
        label: "Tidak Lolos",
        value: 0
    }
])

const props = defineProps({
    openDialog: bool(),
    // updateAction: bool().def(false),
    data: object().def({}),
    additional: object().def({})
})

const options = ref([
    { label: 'Normal', value: 'normal' },
    { label: 'Sakit', value: 'sick' },
    { label: 'Positif', value: 'positive' },
    { label: 'Negatif', value: 'negative' }
]);

const statusOpts = ref([
    { label: 'Diterima', value: 'pass' },
    { label: 'Ditolak', value: 'not_pass' },
    { label: 'Coba Lagi', value: 'retry' },
]);
// assigned ini sudah di buat
// checked ini sudah di check
const statusDeliveries = ref([
    { label: 'Lolos', value: 'on_the_way' },
    // { label: 'Cek Ulang', value: 'checked' },
    { label: 'Ditolak', value: 'checked' },
]);





// status('pass', 'not_pass', 'retry')
const selectedOption = ref(null);
const errorMessage = ref('');
const successMessage = ref('');

// Function to handle the model value update
const onUpdateModelValue = (value) => {
    console.log('Selected Value:', value);
};

const emit = defineEmits(['close', 'successSubmit'])


const previewPicUrl = ref('')
const stepForm = ref(1)
const isLoading = ref(false)
const formError = ref({})
const form = ref({})


const openForm = () => {
    if (props.updateAction) {
        form.value = Object.assign(form.value, props.data)
        previewPicUrl.value = props.data.previewPicUrl
        form.value.action = 'update'

    } else {
        form.value = ref({})
    }
}

const closeForm = () => {
    form.value = ref({})
    formError.value = ref({})
    stepForm.value = 1
    if (document.getElementById("profilePic")) {
        document.getElementById("profilePic").value = null
    }

}

const nextHandle = () => {
    if (stepForm.value === 1) {
        validateCheckHealt()
    } else if (stepForm.value === 2) {
        validateCheckAPD()
    }
}

const previousHandle = () => {
    stepForm.value -= 1
}

const handleClose = () => {
    form.value = {}
    emit('close')
}



const validateCheckHealt = async () => {
    isLoading.value = true
    const fd = new FormData();


    Object.keys(form.value).forEach(key => {
        fd.append(key, form.value[key]);
    })

    axios.post(route('deliveries.checked.vb-check'), fd)
        .then((res) => {
            if (stepForm.value < 2) {
                stepForm.value += 1
            }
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

const validateCheckAPD = async () => {
    isLoading.value = true
    const fd = new FormData();

    Object.keys(form.value).forEach(key => {
        fd.append(key, form.value[key]);
    })

    axios.post(route('deliveries.checked.vb-apd'), fd)
        .then((res) => {
            if (props.updateAction) {
                update()
            } else {
                create()
            }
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
    const fd = new FormData();

    Object.keys(form.value).forEach(key => {
        fd.append(key, form.value[key]);
    })

    axios.post(route('deliveries.checked.create.data'), fd)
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

const update = async () => {
    isLoading.value = true
    const fd = new FormData();
    if (form.value.picture != null) {
        fd.append("picture", form.value.picture, form.value.picture.name);
    }

    Object.keys(form.value).forEach(key => {
        fd.append(key, form.value[key]);
    })

    axios.post(route('employment.employee.update', { 'id': form.value.id }), fd)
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
    <VDialog :showModal="openDialog" :title="updateAction ? 'Update Employee' : 'Buat Pengiriman'" @opened="openForm"
        @closed="closeForm" size="2xl" :isUseProgress="true">
        <template v-slot:close>
            <button class="text-slate-400 hover:text-slate-500" @click="handleClose">
                <div class="sr-only">Close</div>
                <svg class="w-4 h-4 fill-current">
                    <path
                        d="M7.95 6.536l4.242-4.243a1 1 0 111.415 1.414L9.364 7.95l4.243 4.242a1 1 0 11-1.415 1.415L7.95 9.364l-4.243 4.243a1 1 0 01-1.414-1.415L6.536 7.95 2.293 3.707a1 1 0 011.414-1.414L7.95 6.536z" />
                </svg>
            </button>
        </template>
        <template v-slot:progress>
            <div class="px-4">
                <div class="w-full max-w-md mx-auto">
                    <div class="relative">
                        <div class="absolute left-0 top-1/2 -mt-[11px] w-1/2 h-0.5" :class="{
                            'bg-blue-500': stepForm === 1,
                            'bg-emerald-400': stepForm === 2
                        }" aria-hidden="true"></div>
                        <div class="absolute right-0 top-1/2 -mt-[11px] w-1/2 h-0.5" :class="{
                            'bg-slate-200': stepForm === 1,
                            'bg-emerald-400': stepForm === 2
                        }" aria-hidden="true"></div>
                        <ul class="relative flex justify-between w-full">
                            <li>
                                <div class="flex items-center justify-center w-6 h-6 text-xs font-semibold text-white rounded-full"
                                    :class="{
                                        'bg-blue-500': stepForm === 1,
                                        'bg-emerald-400': stepForm === 2
                                    }">1</div>
                            </li>
                            <li>
                                <div class="flex items-center justify-center w-6 h-6 text-xs font-semibold text-white rounded-full"
                                    :class="{
                                        'bg-slate-300': stepForm === 1,
                                        'bg-emerald-400': stepForm === 2
                                    }">2</div>
                            </li>
                        </ul>
                        <ul class="relative flex justify-between w-full">
                            <li>
                                <div class="text-xs font-semibold -ml-[14px] flex items-center justify-center" :class="{
                                    'text-blue-500': stepForm === 1,
                                    'text-emerald-400': stepForm === 2
                                }">Check Kesehatan</div>
                            </li>
                            <li>
                                <div class="flex items-center justify-center ml-5 text-xs font-semibold" :class="{
                                    'text-slate-300': stepForm === 1,
                                    'text-emerald-400': stepForm === 2
                                }">Check APD</div>
                            </li>
                        </ul>
                    </div>
                </div>
            </div>
        </template>

        <template v-slot:content>
            <!-- Basic Info Section -->
            <section v-if="stepForm === 1">


                <div class="grid grid-cols-2 gap-3">
                    <p class="text-base font-semibold text-slate-800">Pilih Nomor Pengiriman</p>
                    <div class="col-span-2">
                        <VSelect v-model="form.delivery_id" :options="additional.delivery_list"
                            placeholder="Pilih Nomor Pengiriman" label="Nomor Pengiriman"
                            :errorMessage="formError.delivery_id" :required="true" :disabled="false" :clearable="true"
                            @update:modelValue="form.delivery_id" />
                    </div>
                    <p class="col-span-2 text-base font-semibold text-slate-800">Check Kesehatan Driver</p>
                    <VInput placeholder="Periksa Temperature Suhu Driver" label="Temperatur Suhu" :required="true"
                        v-model="form.temperature_driver" :errorMessage="formError.temperature_driver"
                        @update:modelValue="formError.temperature_driver = ''" />
                    <VInput placeholder="Periksa Kadar Alkohol Driver" label="Kadar Alkohol" :required="true"
                        v-model="form.alcohol_driver" :errorMessage="formError.alcohol_driver"
                        @update:modelValue="formError.alcohol_driver = ''" />
                    <VInput placeholder="Periksa Tekanan Darah Driver" label="Tekanan Darah" :required="true"
                        v-model="form.blood_pressure_driver" :errorMessage="formError.blood_pressure_driver"
                        @update:modelValue="formError.blood_pressure_driver = ''" />
                    <VSelect v-model="form.status_driver" :options="options" placeholder="Pilih Status Kesehatan"
                        label="Status" :errorMessage="formError.status_driver" :required="true" :disabled="false"
                        :clearable="true" @update:modelValue="form.status_driver" />

                </div>


                <div class="grid grid-cols-2 gap-3">
                    <p class="col-span-2 mt-2 text-base font-semibold text-slate-800">Check Kesehatan Asisten Driver</p>
                    <VInput placeholder="Periksa Temperature Suhu Asisten Driver" label="Temperatur Suhu"
                        :required="true" v-model="form.temperature_assistant_driver"
                        :errorMessage="formError.temperature_assistant_driver"
                        @update:modelValue="formError.temperature_assistant_driver = ''" />
                    <VInput placeholder="Periksa Kadar Alkohol Asisten Driver" label="Kadar Alkohol" :required="true"
                        v-model="form.alcohol_assistant_driver" :errorMessage="formError.alcohol_assistant_driver"
                        @update:modelValue="formError.alcohol_assistant_driver = ''" />
                    <VInput placeholder="Periksa Tekanan Darah Asisten Driver" label="Tekanan Darah" :required="true"
                        v-model="form.blood_pressure_assistant_driver"
                        :errorMessage="formError.blood_pressure_assistant_driver"
                        @update:modelValue="formError.blood_pressure_driver = ''" />
                    <VSelect v-model="form.status_assistant_driver" :options="options"
                        placeholder="Pilih Status Kesehatan" label="Status"
                        :errorMessage="formError.status_assistant_driver" :required="true" :disabled="false"
                        :clearable="true" @update:modelValue="form.status_assistant_driver" />

                </div>
            </section>

            <!-- Finance Section -->
            <section v-else-if="stepForm === 2">
                <p class="mt-2 mb-2 text-base font-semibold text-slate-800">Check APD Driver</p>
                <div class="grid grid-cols-2 gap-3">
                    <VRadio label="Cek Seragam" v-model="form.uniform_driver" :options="valueRadio" />
                    <VRadio label="Cek Sarung Tangan" v-model="form.glove_driver" :options="valueRadio" />
                    <VRadio label="Cek Helm" v-model="form.helm_driver" :options="valueRadio" />
                    <VRadio label="Cek Sepatu" v-model="form.shoes_driver" :options="valueRadio" />
                    <div class="col-span-2">
                        <VSelect placeholder="Pilih Status" :required="true" v-model="form.driver_status"
                            :options="statusOpts" label="Status Driver" :errorMessage="formError.driver_status"
                            @update:modelValue="formError.driver_status = ''" />
                    </div>

                </div>
                <p class="mt-5 mb-2 text-base font-semibold text-slate-800">Check APD Asisten Driver</p>
                <div class="grid grid-cols-2 gap-3">
                    <VRadio label="Cek Seragam" v-model="form.uniform_assistant_driver" :options="valueRadio" />
                    <VRadio label="Cek Sarung Tangan" v-model="form.glove_assistant_driver" :options="valueRadio" />
                    <VRadio label="Cek Helm" v-model="form.helm_assistant_driver" :options="valueRadio" />
                    <VRadio label="Cek Sepatu" v-model="form.shoes_assistant_driver" :options="valueRadio" />
                    <div class="col-span-2">
                        <VSelect placeholder="Pilih Status" :required="true" v-model="form.assistant_driver_status"
                            :options="statusOpts" label="Status Asisten Driver"
                            :errorMessage="formError.assistant_driver_status"
                            @update:modelValue="formError.assistant_driver_status = ''" />
                    </div>
                    <div class=""></div>
                    <div class="">
                        <VSelect v-model="form.status" :options="statusDeliveries" placeholder="Pilih Status"
                            label="Status Pengiriman" :errorMessage="formError.status" :required="true"
                            :disabled="false" :clearable="true" @update:modelValue="form.status" />
                    </div>
                </div>
            </section>

        </template>
        <template v-slot:footer>
            <div class="flex flex-wrap justify-end space-x-2">
                <VButton :is-loading="isLoading" label="Previous" type="default" @click="previousHandle"
                    :disabled="stepForm === 1" />
                <VButton :is-loading="isLoading" :label="stepForm === 2 ? 'Submit' : 'Next'" type="primary"
                    @click="nextHandle" />
            </div>
        </template>
    </VDialog>
</template>

<style>
.dp__select {
    color: #4F8CF6 !important;
}

.date_error {
    --dp-border-color: #dc3545 !important;
}
</style>
