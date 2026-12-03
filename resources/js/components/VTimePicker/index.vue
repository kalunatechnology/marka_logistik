<template>
    <div>
        <div class="mb-1" :class="{ 'flex items-center my-auto': tooltip, 'block': !tooltip }" v-if="label">
            <label class="block text-sm font-medium text-slate-600" :for="placeholder" v-if="label">{{ label }} <span
                    class="text-rose-500" v-if="required">*</span> </label>
            <VTooltip size="md" :bg="tooltipBg" v-if="tooltip" class="-mt-2 ml-1">
                <slot name="tooltip" />
            </VTooltip>
        </div>
        <div class="relative">
            <slot name="icon" />
            <flat-pickr :id="inputId" :class="[
                'leading-5 shadow-sm placeholder-slate-400 rounded text-sm text-slate-800 bg-white border w-full focus:ring-0',
                {
                    'border-danger hover:border-danger-hover focus:border-danger': errorMessage,
                    'border-slate-200 hover:border-slate-300 focus:border-primary': !errorMessage && !successMessage,
                    'border-success hover:border-success-hover focus:border-success': successMessage,
                    'disabled:border-slate-200 disabled:bg-slate-100 disabled:text-slate-400 disabled:cursor-not-allowed': disabled,
                    'pl-7': isPrefix,
                }
            ]" :config="config" v-model="time" :placeholder="placeholder" :disabled="disabled" />
        </div>
        <div class="text-xs mt-1" :class="{
            'text-rose-500': errorMessage,
            'text-emerald-500': successMessage
        }" v-if="errorMessage || successMessage">
            {{ errorMessage || successMessage }}
        </div>
    </div>
</template>

<script setup>
import { ref, computed } from 'vue';
import { string, oneOf, bool, any } from 'vue-types';
import flatPickr from 'vue-flatpickr-component';
import 'flatpickr/dist/flatpickr.css';
import VTooltip from '@/components/VTooltip/index.vue';

const props = defineProps({
    label: string(),
    modelValue: any(),
    placeholder: string().isRequired.def('Select time...'),
    disabled: bool().def(false),
    errorMessage: string(),
    successMessage: string(),
    isPrefix: bool().def(false),
    required: bool().def(false),
    tooltip: bool().def(false),
    tooltipBg: oneOf(['dark', 'white']).def('dark'),
    align: oneOf(['right', 'left']).def('right'),
});

const emit = defineEmits(['update:modelValue']);
const updateValue = (value) => {
    emit('update:modelValue', value);
};

const time = ref(props.modelValue || new Date());
const config = ref({
    enableTime: true,
    noCalendar: true,
    dateFormat: 'H:i',
    time_24hr: true,
    defaultDate: props.modelValue || new Date(),
    onReady: (selectedDates, dateStr, instance) => {
        const customClass = props.align ? props.align : '';
        instance.calendarContainer.classList.add(`flatpickr-${customClass}`);
    },
    onChange: (selectedDates, dateStr, instance) => {
        updateValue(selectedDates[0]);
    },
});

const inputId = computed(() => `time-picker-${Math.random().toString(36).substr(2, 9)}`);
</script>

<style>
.form-time-picker {
    /* Custom styling for the time picker input if needed */
}
</style>
