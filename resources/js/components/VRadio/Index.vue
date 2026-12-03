<script setup>
import { string, bool, array, object, oneOf, any } from "vue-types";

const props = defineProps({
    label: string(),
    modelValue: object(),
    disabled: bool().def(false),
    errorMessage: string(),
    required: bool().def(false),
    name: string(),
    options: array().isRequired,
    labelWeight: string().def("font-medium"),
    behavior: oneOf(["horizontal", "vertical"]).def("vertical"),
    selected: any(),
    paramSelected: string().def("modelValue"),
});

const emit = defineEmits(["update:modelValue"]);
const updateValue = (event) => {
    emit("update:modelValue", JSON.parse(event.target.value));
};

const checkedValue = (value) => {
    if (props.paramSelected === "selected") {
        return JSON.stringify(value) === JSON.stringify(props.selected);
    } else {
        return JSON.stringify(value) === JSON.stringify(props.modelValue);
    }
};
</script>

<template>
    <div>
        <label
            class="block mb-1 text-sm text-slate-600"
            :class="labelWeight"
            :for="name"
            v-if="label"
            >{{ label }}
            <span class="text-rose-500" v-if="required">*</span></label
        >
        <!-- Start -->
        <div
            :class="{
                'flex items-center gap-5 my-auto': behavior === 'horizontal',
            }"
        >
            <label
                class="flex items-center mb-2"
                v-for="(option, index) in options"
                :key="JSON.stringify(option.value) + index"
                :for="JSON.stringify(option.value) + index + name"
            >
                <input
                    type="radio"
                    :name="name"
                    class="cursor-pointer form-radio"
                    @change="updateValue"
                    :value="JSON.stringify(option.value)"
                    :id="JSON.stringify(option.value) + index + name"
                    :disabled="disabled"
                    :checked="checkedValue(option.value)"
                />
                <span class="ml-2 text-sm">{{ option.label }}</span>
            </label>
        </div>
        <!-- End -->
        <div
            class="mt-1 text-xs"
            :class="[
                {
                    'text-rose-500': errorMessage,
                },
            ]"
            v-if="errorMessage"
        >
            {{ errorMessage }}
        </div>
    </div>
</template>
