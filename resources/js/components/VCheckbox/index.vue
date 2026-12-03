<script setup>
import { bool, string, any } from "vue-types";

const props = defineProps({
    modelValue: bool(),
    label: string(),
    id: string(),
    selected: bool(),
    paramSelected: string().def("modelValue"),
});

// props.label to value-data
const idField = props.id ?? props.label.toLocaleLowerCase().replace(/\s/g, "-");

const emit = defineEmits(["update:modelValue"]);
const updateValue = (event) => {
    emit("update:modelValue", event.target.checked);
};

const checkedValue = () => {
    return props.paramSelected === "selected"
        ? props.selected
        : props.modelValue;
};
</script>

<template>
    <!-- <div class="flex items-center">
        <input
            :id="label"
            type="checkbox"
            class="form-checkbox"
            @change="updateValue"
            :checked="modelValue"
        />
        <label v-if="label" class="text-sm text-slate-600 ml-2" :for="label">{{
            label
        }}</label>
    </div> -->
    <label class="flex items-center cursor-pointer" :for="idField">
        <input
            :id="idField"
            type="checkbox"
            class="form-checkbox"
            @change="updateValue"
            :checked="checkedValue()"
        />
        <span v-if="label" class="text-sm text-slate-600 ml-2" :for="idField">{{
            label
        }}</span>
    </label>
</template>
