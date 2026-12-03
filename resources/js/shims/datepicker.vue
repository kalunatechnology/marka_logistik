<script setup>
import { computed } from "vue";
import flatPickr from "vue-flatpickr-component";
import "flatpickr/dist/flatpickr.css";

const props = defineProps({
    modelValue: [String, Array, Date, Object],
    range: { type: Boolean, default: false },
    enableTimePicker: { type: Boolean, default: false },
    timePicker: { type: Boolean, default: false },
    placeholder: { type: String, default: "Pilih tanggal..." },
    autoApply: { type: Boolean, default: true },
    format: [String, Function],
});

const emit = defineEmits(["update:modelValue", "update:model-value"]);

const normalizedValue = computed(() => {
    if (props.timePicker && props.modelValue && typeof props.modelValue === "object" && !Array.isArray(props.modelValue) && !(props.modelValue instanceof Date)) {
        const h = String(props.modelValue.hours ?? 0).padStart(2, "0");
        const m = String(props.modelValue.minutes ?? 0).padStart(2, "0");
        return `${h}:${m}`;
    }
    return props.modelValue;
});

const config = computed(() => ({
    mode: props.range ? "range" : "single",
    enableTime: props.enableTimePicker || props.timePicker,
    noCalendar: props.timePicker,
    time_24hr: true,
    dateFormat: props.timePicker ? "H:i" : (props.enableTimePicker ? "Y-m-d H:i" : "Y-m-d"),
    allowInput: true,
    disableMobile: true,
}));

const onChange = (val) => {
    emit("update:modelValue", val);
    emit("update:model-value", val);
};
</script>

<template>
    <flatPickr
        :model-value="normalizedValue"
        @update:modelValue="onChange"
        :config="config"
        :placeholder="placeholder"
        class="w-full px-3 py-2 text-sm bg-white border border-slate-200 rounded-lg focus:outline-none focus:ring-2 focus:ring-[#0876CD]/30 focus:border-[#0876CD]"
    />
</template>

